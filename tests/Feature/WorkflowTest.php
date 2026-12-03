<?php

namespace Tests\Feature;

use App\Domain\Scanning\DTO\ScannerFinding;
use App\Domain\Scanning\Services\ScanDispatcher;
use App\Enums\FindingSeverity;
use App\Enums\FindingStatus;
use App\Enums\ScanProfile;
use App\Enums\ScanStatus;
use App\Enums\ScanTaskStatus;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\Repository;
use App\Models\Scan;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::query()->where('email', 'admin@hackly.test')->firstOrFail());
    }

    public function test_running_scan_can_be_cancelled(): void
    {
        $scan = Scan::query()->where('status', ScanStatus::Running)->firstOrFail();

        $this->from("/scans/{$scan->id}")->post("/scans/{$scan->id}/cancel")->assertRedirect("/scans/{$scan->id}");

        $scan->refresh();

        $this->assertSame(ScanStatus::Cancelled, $scan->status);
        $this->assertSame(0, $scan->tasks()->whereIn('status', [ScanTaskStatus::Pending, ScanTaskStatus::Queued])->count());
        $this->assertGreaterThan(0, $scan->tasks()->where('error_message', 'Cancelled by user.')->count());

        // A late worker finishing a task must not resurrect a cancelled scan.
        $scan->refreshStatusFromTasks();
        $this->assertSame(ScanStatus::Cancelled, $scan->fresh()->status);
    }

    public function test_findings_can_be_triaged(): void
    {
        $finding = Finding::query()->issues()->open()->firstOrFail();

        $this->from('/findings')->post("/findings/{$finding->id}/triage", ['status' => 'false_positive'])
            ->assertSessionHasErrors('note');

        $this->from('/findings')->post("/findings/{$finding->id}/triage", [
            'status' => 'false_positive',
            'note' => 'Known placeholder in a test fixture, not a live issue.',
        ])->assertRedirect('/findings')->assertSessionHasNoErrors();

        $finding->refresh();

        $this->assertSame(FindingStatus::FalsePositive, $finding->status);
        $this->assertSame('Known placeholder in a test fixture, not a live issue.', $finding->false_positive_note);

        $this->post("/findings/{$finding->id}/triage", ['status' => 'open'])->assertSessionHasNoErrors();

        $this->assertSame(FindingStatus::Open, $finding->fresh()->status);
        $this->assertSame('Known placeholder in a test fixture, not a live issue.', $finding->fresh()->false_positive_note);
    }

    public function test_findings_can_be_triaged_in_bulk(): void
    {
        $ids = Finding::query()->issues()->open()->limit(3)->pluck('id')->all();

        $this->post('/findings/triage', ['ids' => $ids, 'status' => 'ack'])->assertSessionHasNoErrors();

        $this->assertSame(3, Finding::query()->whereKey($ids)->where('status', FindingStatus::Ack)->count());
    }

    public function test_findings_can_be_shared_and_exported(): void
    {
        $finding = Finding::query()->issues()->firstOrFail();

        $this->post("/findings/{$finding->id}/share")->assertSessionHasNoErrors();
        $this->assertTrue($finding->fresh()->isPublished());
        $this->get((string) $finding->fresh()->publicUrl())->assertOk()->assertSee($finding->title);

        $this->delete("/findings/{$finding->id}/share");
        $this->assertFalse($finding->fresh()->isPublished());

        $csv = $this->get('/findings/export?status=all')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();

        $this->assertStringStartsWith('id,severity,status,title', $csv);
        $this->assertSame(Finding::query()->issues()->count() + 1, substr_count(trim($csv), "\n") + 1);
    }

    public function test_csv_export_neutralises_formulas(): void
    {
        $finding = Finding::query()->issues()->firstOrFail();
        $finding->update(['title' => '=HYPERLINK("http://evil.test")']);

        $csv = $this->get('/findings/export?status=all&q=HYPERLINK')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_triage_decisions_survive_a_rescan_but_fixed_findings_reopen(): void
    {
        $scan = Scan::query()->where('status', ScanStatus::Completed)->with('asset', 'tasks')->firstOrFail();
        $task = $scan->tasks->first();

        $falsePositive = new ScannerFinding(title: 'Noisy header check', severity: FindingSeverity::Medium, source: 'http', category: 'headers', fingerprint: 'fp-key');
        $regression = new ScannerFinding(title: 'Exposed .env', severity: FindingSeverity::High, source: 'http', category: 'path_discovery', fingerprint: 'regression-key');

        app(ScanDispatcher::class)->persistFindings($task, [$falsePositive, $regression]);

        Finding::query()->where('title', 'Noisy header check')->update([
            'status' => FindingStatus::FalsePositive,
            'false_positive_note' => 'Header is intentional on this host.',
        ]);
        Finding::query()->where('title', 'Exposed .env')->update(['status' => FindingStatus::Fixed]);

        app(ScanDispatcher::class)->persistFindings($task, [$falsePositive, $regression]);

        $kept = Finding::query()->where('title', 'Noisy header check')->first();

        $this->assertSame(FindingStatus::FalsePositive, $kept->status);
        $this->assertSame('Header is intentional on this host.', $kept->false_positive_note);
        $this->assertSame(FindingStatus::Open, Finding::query()->where('title', 'Exposed .env')->value('status'));
    }

    public function test_scan_reports_can_be_exported(): void
    {
        $scan = Scan::query()->where('status', ScanStatus::Completed)->firstOrFail();

        $this->get("/scans/{$scan->id}/report/pdf")->assertOk()->assertDownload('hackly-scan-'.substr($scan->id, 0, 8).'.pdf');
        $this->get("/scans/{$scan->id}/report/markdown")->assertOk()->assertDownload('hackly-scan-'.substr($scan->id, 0, 8).'.md');
        $this->get("/scans/{$scan->id}/report/docx")->assertNotFound();
    }

    public function test_new_targets_are_normalized_and_validated(): void
    {
        $response = $this->post('/targets', ['value' => 'https://Example.ORG/login?next=/']);

        $asset = Asset::query()->where('value', 'example.org')->firstOrFail();
        $response->assertRedirect("/targets/{$asset->id}");
        $this->assertNull($asset->verified_at);
        $this->assertNotNull($asset->verification_token);

        $this->post('/targets', ['value' => '10.0.0.1'])->assertSessionHasErrors('value');
        $this->post('/targets', ['value' => 'EXAMPLE.org'])->assertSessionHasErrors('value');
    }

    public function test_a_verified_domain_is_locked(): void
    {
        $asset = Asset::query()->whereNotNull('verified_at')->firstOrFail();

        $this->patch("/targets/{$asset->id}", ['value' => 'other-domain.test'])->assertSessionHasErrors('value');
        $this->patch("/targets/{$asset->id}", ['value' => $asset->value, 'authorization_note' => 'Contract #42'])->assertSessionHasNoErrors();

        $this->assertSame('Contract #42', $asset->fresh()->authorization_note);
        $this->assertNotNull($asset->fresh()->verified_at);
    }

    public function test_a_scan_starts_from_the_target_page(): void
    {
        $asset = Asset::query()->whereNotNull('verified_at')->where('status', 'active')
            ->whereDoesntHave('scans', fn ($q) => $q->whereIn('status', ['pending', 'running']))
            ->firstOrFail();

        $this->post("/targets/{$asset->id}/scans", ['profile' => 'pentest'])->assertSessionHasErrors('profile');

        $response = $this->post("/targets/{$asset->id}/scans", ['profile' => 'quick']);

        $scan = Scan::query()->where('asset_id', $asset->id)->latest()->firstOrFail();
        $response->assertRedirect("/scans/{$scan->id}");
        $this->assertSame(ScanProfile::Quick, $scan->profile);
    }

    public function test_unverified_targets_cannot_be_scanned(): void
    {
        $asset = Asset::query()->whereNull('verified_at')->firstOrFail();

        $this->expectException(\InvalidArgumentException::class);

        app(ScanDispatcher::class)->createScan($asset, ScanProfile::Quick);
    }

    public function test_targets_and_repositories_can_be_linked(): void
    {
        $asset = Asset::query()->where('value', 'acme.dev')->firstOrFail();
        $repositories = Repository::query()->limit(2)->pluck('id')->all();

        $this->put("/targets/{$asset->id}/repositories", ['repository_ids' => $repositories])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing($repositories, $asset->repositories()->pluck('repositories.id')->all());

        $this->put("/targets/{$asset->id}/repositories", ['repository_ids' => []])->assertSessionHasNoErrors();
        $this->assertSame(0, $asset->repositories()->count());
    }

    public function test_penetration_test_scope_stays_on_the_target(): void
    {
        $asset = Asset::query()->whereNotNull('verified_at')->where('status', 'active')->firstOrFail();

        $this->post('/penetration-tests', [
            'asset_id' => $asset->id,
            'label' => 'Scoped run',
            'technology' => 'laravel',
            'login_urls' => ['https://evil.test/login'],
        ])->assertSessionHasErrors('login_urls.0');

        $this->post('/penetration-tests', [
            'asset_id' => $asset->id,
            'label' => 'Scoped run',
            'technology' => 'laravel',
            'login_urls' => ['https://'.$asset->value.'/login'],
            'ports' => ['8443', ''],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penetration_tests', ['label' => 'Scoped run', 'asset_id' => $asset->id]);
    }
}
