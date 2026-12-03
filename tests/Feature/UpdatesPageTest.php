<?php

namespace Tests\Feature;

use App\Models\User;
use App\Updates\Updater;
use App\Updates\UpdateState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UpdatesPageTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();

        // a git checkout of its own, so the page sees an installation it can update
        $this->tmp = sys_get_temp_dir().'/updates-page-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->tmp.'/app/.git');
        file_put_contents($this->tmp.'/app/VERSION', "1.0.0\n");
        config(['updates.enabled' => true, 'updates.repository' => $this->tmp.'/missing']);
        $this->app->instance(Updater::class, new Updater(new UpdateState($this->tmp.'/state.json'), $this->tmp.'/app'));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);

        parent::tearDown();
    }

    public function test_the_updates_page_renders_for_a_signed_in_user(): void
    {
        $this->get('/updates')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())
            ->get('/updates')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/updates')
                ->where('version', '1.0.0')
                ->where('managed', true)
                ->where('channel', 'stable')
                ->where('schedulerRunning', false)
                ->where('available', null));
    }

    public function test_an_administrator_asks_for_an_update_the_scheduler_starts(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->from('/updates')->post('/updates/apply', ['force' => true])->assertRedirect('/updates');

        $state = app(Updater::class)->state();
        $this->assertTrue($state['requested']['force']);
        $this->assertSame($admin->email, $state['requested']['by']);

        $this->get('/updates')->assertInertia(fn (Assert $page) => $page->where('busy', true));
        $this->getJson('/updates/status')->assertOk()->assertJsonPath('busy', true);

        // a second request while the first is pending changes nothing
        $this->post('/updates/apply', ['force' => false]);
        $this->assertTrue(app(Updater::class)->state()['requested']['force']);
    }

    public function test_an_administrator_chooses_the_channel_and_the_nightly_update(): void
    {
        $this->actingAs(User::factory()->create());

        $this->put('/updates/channel', ['channel' => 'beta'])->assertSessionHasNoErrors();
        $this->put('/updates/automatic', ['enabled' => false])->assertSessionHasNoErrors();

        $updater = app(Updater::class);
        $this->assertSame('beta', $updater->channel());
        $this->assertFalse($updater->automatic());
        $this->assertSame('unreachable', $updater->state()['waiting_reason']);

        $this->put('/updates/channel', ['channel' => 'nightly'])->assertSessionHasErrors('channel');
        $this->assertSame('beta', $updater->channel());
    }

    public function test_an_installation_the_updater_cannot_update_says_so(): void
    {
        config(['updates.enabled' => false]);
        $this->actingAs(User::factory()->create());

        $this->get('/updates')->assertInertia(fn (Assert $page) => $page->where('managed', false)->where('enabled', false));
        $this->post('/updates/apply', ['force' => true])->assertNotFound();
        $this->post('/updates/check')->assertNotFound();
        $this->put('/updates/channel', ['channel' => 'beta'])->assertNotFound();

        $this->assertFalse(app(Updater::class)->requested());
    }
}
