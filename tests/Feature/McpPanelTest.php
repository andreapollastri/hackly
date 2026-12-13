<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Repository;
use App\Models\User;
use App\Support\ApiTokenAbilities;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class McpPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Repository $storefront;

    private Asset $shop;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->seed(DemoSeeder::class);

        $this->user = User::query()->where('email', 'admin@hackly.test')->firstOrFail();
        $this->storefront = Repository::query()->where('full_name', 'acme/storefront')->firstOrFail();
        $this->shop = Asset::query()->where('value', 'shop.acme.dev')->firstOrFail();
        $this->actingAs($this->user);
    }

    public function test_a_repository_and_a_target_have_their_mcp_tab(): void
    {
        $this->get('/repositories/'.$this->storefront->id.'?tab=mcp')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('repositories/show')
                ->where('tab', 'mcp')
                ->where('mcp.kind', 'repository')
                ->where('mcp.name', 'acme/storefront')
                ->where('mcp.endpoint', url('/mcp/repositories/'.$this->storefront->id))
                ->where('mcp.workspace_endpoint', url('/mcp'))
                ->where('mcp.linked', ['shop.acme.dev'])
                ->where('mcp.tokens', []));

        $this->get('/targets/'.$this->shop->id.'?tab=mcp')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'mcp')
                ->where('mcp.kind', 'target')
                ->where('mcp.endpoint', url('/mcp/targets/'.$this->shop->id))
                ->where('mcp.linked', ['acme/storefront']));
    }

    public function test_a_token_for_one_repository_is_made_from_its_tab_and_shown_once(): void
    {
        $this->from('/repositories/'.$this->storefront->id.'?tab=mcp')
            ->post('/profile/tokens', ['name' => 'MCP · acme/storefront', 'ability' => 'mcp', 'subject_kind' => 'repository', 'subject_id' => $this->storefront->id])
            ->assertRedirect('/repositories/'.$this->storefront->id.'?tab=mcp')
            ->assertSessionHasNoErrors();

        $token = $this->user->tokens()->sole();
        $this->assertSame(['mcp', 'repository:'.$this->storefront->id], $token->abilities);
        $this->assertSame(['kind' => 'repository', 'id' => $this->storefront->id], ApiTokenAbilities::subject($token->abilities));
        $this->assertSame('MCP only, one repository', ApiTokenAbilities::label($token->abilities));

        $this->get('/repositories/'.$this->storefront->id.'?tab=mcp')
            ->assertInertia(fn (Assert $page) => $page->where('mcp.tokens.0.name', 'MCP · acme/storefront'));

        // Not among the tokens of another application, and named for what it opens in the profile.
        $this->get('/targets/'.$this->shop->id)->assertInertia(fn (Assert $page) => $page->where('mcp.tokens', []));
        $this->get('/profile')->assertInertia(fn (Assert $page) => $page
            ->where('tokens.0.abilities', 'MCP only, one repository')
            ->where('tokens.0.subject', 'acme/storefront')
            ->where('mcp', url('/mcp'))
            ->where('abilities.3.value', 'mcp'));
    }

    public function test_a_token_is_limited_only_to_what_exists_and_only_when_it_is_for_mcp(): void
    {
        $this->post('/profile/tokens', ['name' => 'x', 'ability' => 'mcp', 'subject_kind' => 'repository', 'subject_id' => $this->shop->id])->assertSessionHasErrors('subject_id');
        $this->post('/profile/tokens', ['name' => 'x', 'ability' => 'mcp', 'subject_kind' => 'server', 'subject_id' => $this->shop->id])->assertSessionHasErrors('subject_kind');
        $this->post('/profile/tokens', ['name' => 'x', 'ability' => 'mcp', 'subject_kind' => 'target'])->assertSessionHasErrors('subject_id');
        $this->post('/profile/tokens', ['name' => 'x', 'ability' => 'read', 'subject_kind' => 'target', 'subject_id' => $this->shop->id])->assertSessionHasErrors('subject_kind');
        $this->assertSame(0, $this->user->tokens()->count());

        $this->post('/profile/tokens', ['name' => 'Agent', 'ability' => 'mcp'])->assertSessionHasNoErrors();
        $this->post('/profile/tokens', ['name' => 'Shop', 'ability' => 'mcp', 'subject_kind' => 'target', 'subject_id' => $this->shop->id])->assertSessionHasNoErrors();
        $this->assertSame(['mcp'], $this->user->tokens()->where('name', 'Agent')->sole()->abilities);
        $this->assertSame(['mcp', 'target:'.$this->shop->id], $this->user->tokens()->where('name', 'Shop')->sole()->abilities);

        // The REST API still mints only its own kinds of token.
        $full = $this->user->createToken('full', ['*'])->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($full)->postJson('/api/v1/tokens', ['name' => 'x', 'ability' => 'mcp'])->assertUnprocessable();
    }

    public function test_switched_off_the_tab_is_gone(): void
    {
        config(['hackly.mcp.enabled' => false]);

        $this->get('/repositories/'.$this->storefront->id)->assertInertia(fn (Assert $page) => $page->where('mcp', null));
        $this->get('/profile')->assertInertia(fn (Assert $page) => $page->where('mcp', null)->has('abilities', 3));
    }
}
