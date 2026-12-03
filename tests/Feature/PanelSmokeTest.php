<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Finding;
use App\Models\PenetrationTest;
use App\Models\RepoScan;
use App\Models\Repository;
use App\Models\Scan;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Renders every page of the web interface against the demo workspace.
 */
class PanelSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoSeeder::class);
        $this->actingAs(User::query()->where('email', 'admin@hackly.test')->firstOrFail());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        auth()->logout();

        $this->get('/')->assertRedirect('/login');
        $this->get('/findings')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('auth/login'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function staticPages(): array
    {
        return [
            'dashboard' => ['/', 'dashboard'],
            'dashboard 90 days' => ['/?days=90', 'dashboard'],
            'targets' => ['/targets', 'targets/index'],
            'targets pending' => ['/targets?ownership=pending&q=acme', 'targets/index'],
            'repositories' => ['/repositories', 'repositories/index'],
            'scans' => ['/scans', 'scans/index'],
            'repository scans' => ['/scans?tab=repositories&status[]=completed', 'scans/index'],
            'findings' => ['/findings', 'findings/index'],
            'findings filtered' => ['/findings?status=all&severity[]=high&passed=show&q=env&sort=-created_at', 'findings/index'],
            'github tokens' => ['/github-tokens', 'settings/github-tokens'],
            'users' => ['/users', 'settings/users'],
            'scanner health' => ['/scanner-health', 'settings/scanner-health'],
            'penetration tests' => ['/penetration-tests', 'pentests/index'],
            'new penetration test' => ['/penetration-tests/create', 'pentests/form'],
            'compliance' => ['/compliance', 'compliance'],
            'updates' => ['/updates', 'settings/updates'],
            'profile' => ['/profile', 'profile'],
        ];
    }

    #[DataProvider('staticPages')]
    public function test_static_pages_render(string $url, string $component): void
    {
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component($component, shouldExist: true));
    }

    public function test_record_pages_render(): void
    {
        $asset = Asset::query()->where('value', 'acme.dev')->firstOrFail();
        $unverified = Asset::query()->whereNull('verified_at')->firstOrFail();
        $repository = Repository::query()->where('full_name', 'acme/storefront')->firstOrFail();
        $scan = Scan::query()->where('status', 'completed')->firstOrFail();
        $running = Scan::query()->where('status', 'running')->firstOrFail();
        $repoScan = RepoScan::query()->where('status', 'completed')->firstOrFail();
        $finding = Finding::query()->issues()->firstOrFail();

        $this->get("/targets/{$asset->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('targets/show')
            ->where('target.value', 'acme.dev')
            ->where('verification', null)
            ->has('findings.data')
            ->has('scans.data'));

        $this->get("/targets/{$unverified->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('target.verified', false)
            ->where('verification.token', fn (string $token): bool => str_starts_with($token, 'hackly-verify=')));

        $this->get("/repositories/{$repository->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('repositories/show')
            ->where('repository.full_name', 'acme/storefront'));

        $this->get("/scans/{$scan->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('scans/show')
            ->where('scan.kind', 'target')
            ->has('scan.tasks'));

        $this->get("/scans/{$running->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('scan.status', 'running')
            ->where('scan.active', true));

        $this->get("/repo-scans/{$repoScan->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('scan.kind', 'repository'));

        $this->get("/findings/{$finding->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('findings/show')
            ->where('finding.id', $finding->id)
            ->has('finding.markdown'));

        $this->getJson("/findings/{$finding->id}")->assertOk()->assertJsonPath('data.id', $finding->id);
    }

    public function test_penetration_test_pages_render(): void
    {
        $asset = Asset::query()->whereNotNull('verified_at')->firstOrFail();
        $test = PenetrationTest::query()->create([
            'asset_id' => $asset->id,
            'label' => 'October engagement',
            'technology' => 'laravel',
            'login_urls' => ['https://'.$asset->value.'/login'],
            'ports' => [8443],
        ]);

        $this->get("/penetration-tests/{$test->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('pentests/show')
            ->where('test.label', 'October engagement')
            ->where('test.standing', true));

        $this->get("/penetration-tests/{$test->id}/edit")->assertOk()->assertInertia(fn (Assert $page) => $page->component('pentests/form'));
    }

    public function test_findings_list_defaults_to_open_issues_only(): void
    {
        $open = Finding::query()->issues()->open()->count();

        $this->get('/findings?per_page=100')->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', 'open')
            ->where('findings.meta.total', $open)
            ->where('counts.open', $open)
            ->where('findings.data', fn ($rows): bool => collect($rows)->every(fn ($row): bool => $row['status'] === 'open' && $row['category'] !== 'passed')));
    }

    public function test_search_and_notifications_answer_json(): void
    {
        $this->getJson('/search?q=acme')->assertOk()->assertJsonStructure(['targets', 'repositories', 'findings', 'pentests'])
            ->assertJsonPath('targets.0.title', fn (string $title): bool => str_contains($title, 'acme'));

        $this->getJson('/notifications')->assertOk()->assertJsonStructure(['unread', 'data']);
        $this->postJson('/notifications/read')->assertOk()->assertJsonPath('unread', 0);
    }

    public function test_shared_props_carry_the_navigation_counters(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.email', 'admin@hackly.test')
            ->where('nav.unverified_targets', Asset::query()->whereNull('verified_at')->count())
            ->has('nav.open_high'));
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
