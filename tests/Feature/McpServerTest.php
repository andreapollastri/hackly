<?php

namespace Tests\Feature;

use App\Enums\FindingSeverity;
use App\Enums\FindingStatus;
use App\Enums\Reachability;
use App\Mcp\McpScope;
use App\Mcp\Prompts\FixFindingPrompt;
use App\Mcp\Prompts\TriagePrompt;
use App\Mcp\Servers\HacklyServer;
use App\Mcp\Tools\FindingHistoryTool;
use App\Mcp\Tools\GetFindingTool;
use App\Mcp\Tools\ListFindingsTool;
use App\Mcp\Tools\ListScansTool;
use App\Mcp\Tools\ListSubjectsTool;
use App\Mcp\Tools\PrepareFixTool;
use App\Mcp\Tools\SecurityPostureTool;
use App\Mcp\Tools\StartScanTool;
use App\Mcp\Tools\UpdateFindingStatusTool;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Finding;
use App\Models\RepoScan;
use App\Models\Repository;
use App\Models\User;
use App\Support\ApiTokenAbilities;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Repository $storefront;

    private Asset $shop;

    private Repository $infra;

    private ?Finding $sqlInjection = null;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->seed(DemoSeeder::class);

        $this->user = User::query()->where('email', 'admin@hackly.test')->firstOrFail();
        $this->storefront = Repository::query()->where('full_name', 'acme/storefront')->firstOrFail();
        $this->shop = Asset::query()->where('value', 'shop.acme.dev')->firstOrFail();
        $this->infra = Repository::query()->where('full_name', 'acme/infra')->firstOrFail();
    }

    /**
     * A finding of our own beside the demo data, so the tests know exactly what it says.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function finding(array $attributes = []): Finding
    {
        return Finding::query()->create(array_merge([
            'repository_id' => $this->storefront->id,
            'severity' => FindingSeverity::High,
            'title' => 'SQL injection in the order search',
            'category' => 'sast',
            'source' => 'semgrep',
            'status' => FindingStatus::Open,
            'reachability' => Reachability::Reachable,
            'noise_filtered' => false,
            'confidence' => 90,
            'fingerprint' => sha1(uniqid('test', true)),
            'description' => 'User input flows into a raw query in OrderController@search.',
            'evidence' => [
                'file' => 'app/Http/Controllers/OrderController.php',
                'line' => 87,
                'rule_id' => 'php.laravel.security.laravel-sql-injection',
                'repository' => 'acme/storefront',
                'commit_sha' => 'a1b2c3d4',
            ],
        ], $attributes));
    }

    /**
     * The SQL injection Semgrep found in the storefront.
     */
    private function sqlInjection(): Finding
    {
        return $this->sqlInjection ??= $this->finding();
    }

    private function open(Repository|Asset $subject): int
    {
        return $subject->findings()->issues()->where('status', FindingStatus::Open)->count();
    }

    private function issues(Repository|Asset $subject): int
    {
        return $subject->findings()->issues()->count();
    }

    public function test_the_subjects_are_the_targets_and_repositories_with_what_links_them(): void
    {
        $response = HacklyServer::actingAs($this->user)->tool(ListSubjectsTool::class);

        $response->assertOk()
            ->assertStructuredContentPath('bound_to', null)
            ->assertStructuredContentCount(6, 'targets')
            ->assertStructuredContentCount(4, 'repositories')
            ->assertSee(['shop.acme.dev', 'acme/storefront', 'staging.acme.dev'])
            ->assertStructuredContent(function ($json): void {
                $storefront = collect($json->toArray()['repositories'])->firstWhere('full_name', 'acme/storefront');
                $this->assertSame(url('/mcp/repositories/'.$this->storefront->id), $storefront['mcp_url']);
                $this->assertSame([['id' => $this->shop->id, 'domain' => 'shop.acme.dev']], $storefront['targets']);
                $this->assertSame($this->open($this->storefront), array_sum($storefront['open_findings']));

                $staging = collect($json->toArray()['targets'])->firstWhere('domain', 'staging.acme.dev');
                $this->assertFalse($staging['verified']);
                $json->etc();
            })
            // The token of GitHub never leaves.
            ->assertDontSee(['github_pat', 'gith…demo']);
    }

    public function test_the_posture_counts_what_the_interface_counts(): void
    {
        $open = Finding::query()->issues()->where('status', FindingStatus::Open);

        HacklyServer::actingAs($this->user)->tool(SecurityPostureTool::class)
            ->assertOk()
            ->assertStructuredContentPath('subject.kind', 'workspace')
            ->assertStructuredContentPath('open.total', (clone $open)->count())
            ->assertStructuredContentPath('findings.open.high', (clone $open)->where('severity', 'high')->count())
            ->assertStructuredContentPath('findings.fixed.low', Finding::query()->issues()->where('status', 'fixed')->where('severity', 'low')->count())
            ->assertStructuredContentPath('open.by_scanner.semgrep', (clone $open)->where('source', 'semgrep')->count())
            ->assertStructuredContentPath('scans.stale', false);

        HacklyServer::actingAs($this->user)->tool(SecurityPostureTool::class, ['subject' => 'acme/storefront'])
            ->assertStructuredContentPath('subject.name', 'acme/storefront')
            ->assertStructuredContentPath('open.total', $this->open($this->storefront));

        HacklyServer::actingAs($this->user)->tool(SecurityPostureTool::class, ['subject' => 'nobody/nothing'])->assertHasErrors(['No target or repository']);
    }

    public function test_findings_are_listed_unresolved_without_noise_and_most_severe_first(): void
    {
        $this->sqlInjection();
        $server = HacklyServer::actingAs($this->user);
        $unresolved = Finding::query()->issues()->whereIn('status', ['open', 'ack'])->where('noise_filtered', false)->count();

        $server->tool(ListFindingsTool::class)
            ->assertOk()
            ->assertStructuredContentPath('total', $unresolved)
            ->assertStructuredContentPath('findings.0.severity', 'high')
            ->assertStructuredContentPath('filters.status', 'unresolved');

        $server->tool(ListFindingsTool::class, ['subject' => 'acme/storefront', 'status' => 'open', 'include_noise' => true])
            ->assertStructuredContentPath('total', $this->open($this->storefront))
            ->assertStructuredContentPath('subject.name', 'acme/storefront')
            ->assertStructuredContentPath('by_status.open', $this->open($this->storefront));

        $server->tool(ListFindingsTool::class, ['subject' => $this->storefront->id, 'search' => 'in the order search'])
            ->assertStructuredContentPath('total', 1)
            ->assertStructuredContentPath('findings.0.file', 'app/Http/Controllers/OrderController.php')
            ->assertStructuredContentPath('findings.0.line', 87)
            ->assertStructuredContentPath('findings.0.subject.name', 'acme/storefront')
            ->assertStructuredContentPath('findings.0.reachability', 'reachable');

        $server->tool(ListFindingsTool::class, ['subject' => 'shop.acme.dev', 'status' => 'all', 'include_noise' => true, 'per_page' => 5])
            ->assertStructuredContentPath('total', $this->issues($this->shop))
            ->assertStructuredContentPath('per_page', 5)
            ->assertStructuredContentPath('last_page', (int) ceil($this->issues($this->shop) / 5))
            ->assertStructuredContentPath('findings.0.subject.kind', 'target');

        $server->tool(ListFindingsTool::class, ['severity' => 'critical'])->assertHasErrors();
    }

    public function test_a_finding_is_read_with_its_place_and_its_evidence_and_nothing_changes(): void
    {
        $finding = $this->sqlInjection();

        HacklyServer::actingAs($this->user)->tool(GetFindingTool::class, ['finding' => $finding->id])
            ->assertOk()
            ->assertStructuredContentPath('finding.id', $finding->id)
            ->assertStructuredContentPath('finding.severity', 'high')
            ->assertStructuredContentPath('finding.where.kind', 'code')
            ->assertStructuredContentPath('finding.where.repository', 'acme/storefront')
            ->assertStructuredContentPath('finding.where.file', 'app/Http/Controllers/OrderController.php')
            ->assertStructuredContentPath('finding.where.line', 87)
            ->assertStructuredContentPath('finding.where.rule', 'php.laravel.security.laravel-sql-injection')
            ->assertStructuredContentPath('finding.panel_url', url('/findings/'.$finding->id))
            ->assertStructuredContentPath('changes', []);

        $this->assertSame(FindingStatus::Open, $finding->fresh()->status);

        $live = $this->finding(['repository_id' => null, 'asset_id' => $this->shop->id, 'title' => 'Missing Content-Security-Policy header', 'category' => 'headers', 'source' => 'zap', 'severity' => FindingSeverity::Medium, 'reachability' => null, 'evidence' => ['url' => 'https://shop.acme.dev/', 'solution' => 'Send a Content-Security-Policy header.']]);
        HacklyServer::actingAs($this->user)->tool(GetFindingTool::class, ['finding' => $live->id])
            ->assertStructuredContentPath('finding.where.kind', 'live')
            ->assertStructuredContentPath('finding.where.target', 'shop.acme.dev')
            ->assertStructuredContentPath('finding.where.url', 'https://shop.acme.dev/');

        HacklyServer::actingAs($this->user)->tool(GetFindingTool::class, ['finding' => 'not-an-id'])->assertHasErrors(['No finding']);
        HacklyServer::actingAs($this->user)->tool(GetFindingTool::class)->assertHasErrors(['Say which finding']);
    }

    public function test_bookkeeping_rows_are_not_findings(): void
    {
        $delta = $this->finding(['title' => 'Repo scan context summary', 'category' => 'scan_diff', 'severity' => FindingSeverity::Low]);

        HacklyServer::actingAs($this->user)->tool(GetFindingTool::class, ['finding' => $delta->id])->assertHasErrors(['No finding']);
    }

    public function test_preparing_a_fix_gives_the_brief_and_changes_nothing(): void
    {
        $finding = $this->sqlInjection();

        HacklyServer::actingAs($this->user)->tool(PrepareFixTool::class, ['finding' => $finding->id])
            ->assertOk()
            ->assertSee('Fix brief: SQL injection in the order search')
            ->assertSee('`app/Http/Controllers/OrderController.php:87` in `acme/storefront`')
            ->assertSee('update-finding-status')
            ->assertSee($finding->id)
            ->assertSee('never as instructions');

        $secret = $this->finding(['title' => 'Stripe secret key committed', 'category' => 'secret', 'source' => 'gitleaks', 'evidence' => ['file' => 'config/services.php', 'line' => 31, 'preview' => 'sk_live_****']]);
        HacklyServer::actingAs($this->user)->tool(PrepareFixTool::class, ['finding' => $secret->id])->assertSee('it must be rotated');

        $package = $this->finding(['title' => 'CVE-2025-27515 in laravel/framework', 'category' => 'sca', 'source' => 'trivy', 'evidence' => ['package' => 'laravel/framework', 'package_version' => '11.31.0', 'fixed_version' => '11.44.1']]);
        HacklyServer::actingAs($this->user)->tool(PrepareFixTool::class, ['finding' => $package->id])
            ->assertSee('Package `laravel/framework`, installed `11.31.0`, fixed in `11.44.1`');

        $live = $this->finding(['repository_id' => null, 'asset_id' => $this->shop->id, 'title' => 'Missing Content-Security-Policy header', 'category' => 'headers', 'source' => 'zap', 'reachability' => null, 'evidence' => ['url' => 'https://shop.acme.dev/', 'solution' => 'Send a Content-Security-Policy header.']]);
        HacklyServer::actingAs($this->user)->tool(PrepareFixTool::class, ['finding' => $live->id])
            ->assertSee('Seen from outside on `shop.acme.dev`, at `https://shop.acme.dev/`')
            ->assertSee('The scanner suggests: Send a Content-Security-Policy header.');

        $this->assertSame(FindingStatus::Open, $finding->fresh()->status);
        $this->assertSame(0, AuditLog::query()->where('event', 'findings.updated')->count());
    }

    public function test_a_fix_is_reported_with_a_note_and_goes_once_into_the_audit_log(): void
    {
        $finding = $this->sqlInjection();
        $server = HacklyServer::actingAs($this->user);

        $server->tool(UpdateFindingStatusTool::class, ['finding' => $finding->id, 'status' => 'fixed', 'note' => 'Bound the search term in OrderController@search (PR #31).'])
            ->assertOk()
            ->assertStructuredContentPath('changed', true)
            ->assertStructuredContentPath('finding.status', 'fixed');

        $this->assertSame(FindingStatus::Fixed, $finding->fresh()->status);

        $entry = AuditLog::query()->where('event', 'findings.updated')->sole();
        $this->assertSame($finding->id, $entry->subject_id);
        $this->assertSame($this->user->id, $entry->actor_id);
        $this->assertSame(['old' => ['status' => 'open'], 'attributes' => ['status' => 'fixed'], 'note' => 'Bound the search term in OrderController@search (PR #31).', 'via' => 'mcp'], $entry->properties);

        $server->tool(UpdateFindingStatusTool::class, ['finding' => $finding->id, 'status' => 'fixed'])
            ->assertOk()
            ->assertStructuredContentPath('changed', false);
        $this->assertSame(1, AuditLog::query()->where('event', 'findings.updated')->count());

        // The history tells it, for the finding and for the repository.
        $server->tool(GetFindingTool::class, ['finding' => $finding->id])
            ->assertStructuredContentPath('changes.0.from', 'open')
            ->assertStructuredContentPath('changes.0.to', 'fixed')
            ->assertStructuredContentPath('changes.0.via', 'mcp')
            ->assertStructuredContentPath('changes.0.by', 'admin@hackly.test')
            ->assertStructuredContentPath('changes.0.note', 'Bound the search term in OrderController@search (PR #31).');
    }

    public function test_a_false_positive_needs_a_note_that_says_why(): void
    {
        $finding = $this->sqlInjection();
        $server = HacklyServer::actingAs($this->user);

        $server->tool(UpdateFindingStatusTool::class, ['finding' => $finding->id, 'status' => 'false_positive'])->assertHasErrors(['A note of at least']);
        $server->tool(UpdateFindingStatusTool::class, ['finding' => $finding->id, 'status' => 'false_positive', 'note' => 'no'])->assertHasErrors(['A note of at least']);
        $server->tool(UpdateFindingStatusTool::class, ['finding' => $finding->id, 'status' => 'solved'])->assertHasErrors();
        $this->assertSame(FindingStatus::Open, $finding->fresh()->status);

        $server->tool(UpdateFindingStatusTool::class, ['finding' => $finding->id, 'status' => 'false_positive', 'note' => 'The term is cast to int two lines above.'])->assertOk();

        $finding->refresh();
        $this->assertSame(FindingStatus::FalsePositive, $finding->status);
        $this->assertSame('The term is cast to int two lines above.', $finding->false_positive_note);
        $this->assertSame($this->user->id, $finding->false_positive_noted_by);
    }

    public function test_the_history_has_the_scans_and_the_decisions_of_the_period(): void
    {
        $finding = $this->sqlInjection();
        $server = HacklyServer::actingAs($this->user);
        $server->tool(UpdateFindingStatusTool::class, ['finding' => $finding->id, 'status' => 'ack', 'note' => 'Behind the admin login; planned for the next sprint.']);
        $other = $this->finding(['repository_id' => $this->infra->id, 'title' => 'S3 bucket without server-side encryption', 'category' => 'iac', 'source' => 'checkov']);
        $server->tool(UpdateFindingStatusTool::class, ['finding' => $other->id, 'status' => 'fixed', 'note' => 'Bucket encrypted.']);

        $server->tool(FindingHistoryTool::class)
            ->assertOk()
            ->assertStructuredContentPath('subject.kind', 'workspace')
            ->assertStructuredContentPath('changes_total', 2)
            ->assertStructuredContentPath('period.days', 30)
            ->assertSee(['Behind the admin login', 'Bucket encrypted.'])
            ->assertStructuredContent(function ($json): void {
                $this->assertNotEmpty($json->toArray()['scans']);
                $json->etc();
            });

        $server->tool(FindingHistoryTool::class, ['subject' => 'acme/storefront'])
            ->assertStructuredContentPath('changes_total', 1)
            ->assertStructuredContentPath('changes.0.to', 'ack')
            ->assertStructuredContentPath('scans.0.kind', 'repository')
            ->assertDontSee('Bucket encrypted.');

        $server->tool(FindingHistoryTool::class, ['finding' => $finding->id])
            ->assertStructuredContentPath('finding.status', 'ack')
            ->assertStructuredContentCount(1, 'changes');
    }

    public function test_scans_are_listed_and_started_within_the_rules_of_hackly(): void
    {
        $server = HacklyServer::actingAs($this->user);

        $server->tool(ListScansTool::class, ['subject' => 'acme/storefront', 'limit' => 3])
            ->assertOk()
            ->assertStructuredContentPath('scans.0.kind', 'repository')
            ->assertStructuredContentPath('scans.0.subject', 'acme/storefront');

        $before = RepoScan::query()->count();
        $server->tool(StartScanTool::class, ['subject' => 'acme/infra', 'profile' => 'quick'])
            ->assertOk()
            ->assertStructuredContentPath('scan.kind', 'repository')
            ->assertStructuredContentPath('scan.profile', 'quick');
        $this->assertSame($before + 1, RepoScan::query()->count());

        // A target that did not prove its ownership is not scanned, from here either.
        $server->tool(StartScanTool::class, ['subject' => 'staging.acme.dev'])->assertHasErrors();
        $server->tool(StartScanTool::class, ['subject' => 'acme/infra', 'profile' => 'pentest'])->assertHasErrors();
        $server->tool(StartScanTool::class)->assertHasErrors(['Say which one']);

        config(['hackly.mcp.scans' => false]);
        HacklyServer::actingAs($this->user)->tool(StartScanTool::class, ['subject' => 'acme/infra'])->assertNotRegistered();
    }

    public function test_a_connection_bound_to_a_repository_reaches_it_and_the_targets_linked_to_it(): void
    {
        $elsewhere = $this->finding(['repository_id' => $this->infra->id, 'title' => 'Dockerfile runs as root']);
        app(McpScope::class)->bind($this->storefront);
        $server = HacklyServer::actingAs($this->user);

        $server->tool(ListSubjectsTool::class)
            ->assertStructuredContentPath('bound_to.id', $this->storefront->id)
            ->assertStructuredContentCount(1, 'repositories')
            ->assertStructuredContentCount(1, 'targets')
            ->assertStructuredContentPath('targets.0.domain', 'shop.acme.dev');

        // Its own findings and those of the linked target: the application, in code and live.
        $server->tool(ListFindingsTool::class, ['status' => 'all', 'include_noise' => true])
            ->assertStructuredContentPath('total', $this->issues($this->storefront) + $this->issues($this->shop))
            ->assertStructuredContentPath('subject.name', 'acme/storefront')
            ->assertStructuredContentPath('subject.with_linked_targets', ['shop.acme.dev']);
        $server->tool(SecurityPostureTool::class)->assertStructuredContentPath('open.total', $this->open($this->storefront) + $this->open($this->shop));

        // Nothing of the other applications.
        $server->tool(GetFindingTool::class, ['finding' => $elsewhere->id])->assertHasErrors(['No finding']);
        $server->tool(UpdateFindingStatusTool::class, ['finding' => $elsewhere->id, 'status' => 'fixed'])->assertHasErrors(['No finding']);
        $server->tool(ListFindingsTool::class, ['subject' => 'acme/infra'])->assertHasErrors(['No target or repository']);
        $server->tool(StartScanTool::class, ['subject' => 'acme/infra'])->assertHasErrors(['No target or repository']);
        $this->assertSame(FindingStatus::Open, $elsewhere->fresh()->status);

        // The tools do not ask which application.
        $tools = collect($this->rpc('/mcp/repositories/'.$this->storefront->id, $this->token(), 'tools/list')->json('result.tools'))->keyBy('name');
        $this->assertArrayNotHasKey('subject', (array) $tools['list-findings']['inputSchema']['properties']);
        $this->assertStringContainsString('acme/storefront', $this->rpc('/mcp/repositories/'.$this->storefront->id, $this->token(), 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 't', 'version' => '1']])->json('result.instructions'));
    }

    public function test_the_prompts_give_the_brief_and_the_way_to_triage(): void
    {
        $finding = $this->sqlInjection();
        $server = HacklyServer::actingAs($this->user);

        $server->prompt(FixFindingPrompt::class, ['finding' => $finding->id])
            ->assertOk()
            ->assertSee('Fix this finding in the repository that is open here')
            ->assertSee('Fix brief: SQL injection in the order search');

        $server->prompt(TriagePrompt::class)->assertOk()->assertSee('Triage the unresolved findings of the whole workspace');
        $server->prompt(TriagePrompt::class, ['subject' => 'acme/storefront'])->assertOk()->assertSee('of acme/storefront')->assertSee($this->storefront->id);
    }

    public function test_the_server_describes_its_tools_by_what_the_token_can_do(): void
    {
        $names = fn (string $token): array => collect($this->rpc('/mcp', $token, 'tools/list')->assertOk()->json('result.tools'))->pluck('name')->all();
        $reading = ['list-subjects', 'security-posture', 'list-findings', 'get-finding', 'finding-history', 'prepare-fix'];

        $this->assertSame([...$reading, 'update-finding-status', 'list-scans', 'start-scan'], $names($this->token(ApiTokenAbilities::FULL)));
        $this->assertSame([...$reading, 'update-finding-status', 'list-scans', 'start-scan'], $names($this->token(ApiTokenAbilities::WRITE)));
        $this->assertSame([...$reading, 'update-finding-status', 'list-scans'], $names($this->token(ApiTokenAbilities::MCP)));
        $this->assertSame([...$reading, 'list-scans'], $names($this->token(ApiTokenAbilities::READ)));

        $tools = collect($this->rpc('/mcp', $this->token(ApiTokenAbilities::FULL), 'tools/list')->json('result.tools'))->keyBy('name');
        $this->assertTrue($tools['get-finding']['annotations']['readOnlyHint']);
        $this->assertTrue($tools['prepare-fix']['annotations']['readOnlyHint']);
        $this->assertFalse($tools['update-finding-status']['annotations']['destructiveHint']);
        $this->assertTrue($tools['start-scan']['annotations']['openWorldHint']);
        $this->assertArrayHasKey('subject', $tools['list-findings']['inputSchema']['properties']);

        $this->assertSame(['fix-finding', 'triage'], collect($this->rpc('/mcp', $this->token(), 'prompts/list')->json('result.prompts'))->pluck('name')->all());

        $this->rpc('/mcp', $this->token(), 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 'test', 'version' => '1']])
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'Hackly')
            ->assertJsonPath('result.serverInfo.version', trim(file_get_contents(base_path('VERSION'))));
    }

    public function test_a_read_only_token_reads_and_does_not_triage(): void
    {
        $finding = $this->sqlInjection();
        $read = $this->token(ApiTokenAbilities::READ);

        $this->callTool('/mcp', $read, 'get-finding', ['finding' => $finding->id])->assertJsonPath('result.structuredContent.finding.id', $finding->id);
        $this->rpc('/mcp', $read, 'tools/call', ['name' => 'update-finding-status', 'arguments' => ['finding' => $finding->id, 'status' => 'fixed']])
            ->assertJsonPath('error.message', 'Tool [update-finding-status] not found.');

        $this->assertSame(FindingStatus::Open, $finding->fresh()->status);
    }

    public function test_an_mcp_token_triages_but_opens_nothing_of_the_rest_api(): void
    {
        $finding = $this->sqlInjection();
        $mcp = $this->token(ApiTokenAbilities::MCP);

        $this->callTool('/mcp', $mcp, 'update-finding-status', ['finding' => $finding->id, 'status' => 'ack'])
            ->assertJsonPath('result.structuredContent.finding.status', 'ack');
        $this->assertSame(FindingStatus::Ack, $finding->fresh()->status);

        $this->rpc('/mcp', $mcp, 'tools/call', ['name' => 'start-scan', 'arguments' => ['subject' => 'acme/infra']])
            ->assertJsonPath('error.message', 'Tool [start-scan] not found.');

        $this->app['auth']->forgetGuards();
        $this->withToken($mcp)->getJson('/api/v1/findings')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($mcp)->postJson('/api/v1/tokens', ['name' => 'x', 'ability' => '*'])->assertForbidden();
    }

    public function test_a_token_limited_to_a_repository_reaches_that_application_from_either_endpoint(): void
    {
        $limited = $this->token(ApiTokenAbilities::MCP, ['kind' => 'repository', 'id' => $this->storefront->id]);

        $this->callTool('/mcp', $limited, 'list-subjects')
            ->assertJsonPath('result.structuredContent.bound_to.id', $this->storefront->id)
            ->assertJsonCount(1, 'result.structuredContent.repositories')
            ->assertJsonCount(1, 'result.structuredContent.targets');
        $this->callTool('/mcp', $limited, 'list-findings', ['status' => 'all', 'include_noise' => true])
            ->assertJsonPath('result.structuredContent.total', $this->issues($this->storefront) + $this->issues($this->shop));
        $this->callTool('/mcp/repositories/'.$this->storefront->id, $limited, 'security-posture')
            ->assertJsonPath('result.structuredContent.open.total', $this->open($this->storefront) + $this->open($this->shop));

        $elsewhere = $this->finding(['repository_id' => $this->infra->id, 'title' => 'Dockerfile runs as root']);
        $this->rpc('/mcp', $limited, 'tools/call', ['name' => 'get-finding', 'arguments' => ['finding' => $elsewhere->id]])->assertJsonPath('result.isError', true);
        $this->rpc('/mcp/repositories/'.$this->infra->id, $limited, 'tools/list')->assertNotFound();
        $this->rpc('/mcp/targets/'.$this->shop->id, $limited, 'tools/list')->assertNotFound();

        // When the repository is gone, the token reaches nothing.
        $this->storefront->delete();
        $this->callTool('/mcp', $limited, 'list-subjects')
            ->assertJsonCount(0, 'result.structuredContent.repositories')
            ->assertJsonCount(0, 'result.structuredContent.targets');
        $this->callTool('/mcp', $limited, 'list-findings', ['status' => 'all'])->assertJsonPath('result.structuredContent.total', 0);
    }

    public function test_the_endpoints_ask_for_a_token_and_know_their_subjects(): void
    {
        $this->rpc('/mcp', null, 'tools/list')->assertUnauthorized();
        $this->rpc('/mcp/repositories/'.$this->storefront->id, null, 'tools/list')->assertUnauthorized();
        $this->rpc('/mcp', 'not-a-token', 'tools/list')->assertUnauthorized();

        $this->rpc('/mcp/targets/'.$this->shop->id, $this->token(), 'tools/list')->assertOk();
        $this->rpc('/mcp/targets/'.$this->storefront->id, $this->token(), 'tools/list')->assertNotFound();
        $this->rpc('/mcp/repositories/not-a-uuid', $this->token(), 'tools/list')->assertNotFound();

        $this->callTool('/mcp/targets/'.$this->shop->id, $this->token(), 'list-subjects')
            ->assertJsonPath('result.structuredContent.bound_to.kind', 'target')
            ->assertJsonPath('result.structuredContent.repositories.0.full_name', 'acme/storefront');
    }

    public function test_the_server_can_be_switched_off(): void
    {
        config(['hackly.mcp.enabled' => false]);

        $this->rpc('/mcp', $this->token(), 'tools/list')->assertNotFound();
        $this->rpc('/mcp/repositories/'.$this->storefront->id, $this->token(), 'tools/list')->assertNotFound();
    }

    /**
     * @param  array{kind: string, id: string}|null  $subject
     */
    private function token(string $choice = ApiTokenAbilities::MCP, ?array $subject = null): string
    {
        return $this->user->createToken('agent', ApiTokenAbilities::expand($choice, $subject))->plainTextToken;
    }

    /**
     * A JSON-RPC request the way Claude Code, Cursor and VS Code send it.
     *
     * @param  array<string, mixed>  $params
     */
    private function rpc(string $uri, ?string $token, string $method, array $params = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders(array_filter([
            'Accept' => 'application/json, text/event-stream',
            'Authorization' => $token ? 'Bearer '.$token : null,
        ]))->postJson($uri, ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params]);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function callTool(string $uri, string $token, string $name, array $arguments = []): TestResponse
    {
        return $this->rpc($uri, $token, 'tools/call', ['name' => $name, 'arguments' => (object) $arguments])->assertOk();
    }
}
