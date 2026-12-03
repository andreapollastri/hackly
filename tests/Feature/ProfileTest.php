<?php

namespace Tests\Feature;

use App\Auth\AppAuthentication;
use App\Auth\EmailAuthentication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_and_password_can_be_changed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->patch('/profile', ['name' => 'Ada', 'email' => 'ada@example.test'])->assertSessionHasErrors('current_password');
        $this->patch('/profile', ['name' => 'Ada', 'email' => 'ada@example.test', 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame('ada@example.test', $user->fresh()->email);

        $this->put('/profile/password', ['current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->put('/profile/password', ['current_password' => 'password', 'password' => 'a much longer passphrase', 'password_confirmation' => 'a much longer passphrase'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('a much longer passphrase', $user->fresh()->password));
    }

    public function test_the_authenticator_app_is_set_up_with_a_confirmed_code(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $app = app(AppAuthentication::class);

        $this->post('/profile/two-factor/app');
        $secret = session('two-factor.setup');
        $this->assertIsString($secret);

        $this->get('/profile')->assertInertia(fn (Assert $page) => $page
            ->where('twoFactor.app', false)
            ->where('twoFactor.setup.secret', $secret)
            ->where('twoFactor.setup.qr', fn (string $svg): bool => str_starts_with($svg, '<svg')));

        $this->post('/profile/two-factor/app/confirm', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasAppAuthentication());

        $this->post('/profile/two-factor/app/confirm', ['code' => $app->currentCode($secret)])->assertSessionHasNoErrors();
        $this->assertTrue($user->fresh()->hasAppAuthentication());
        $this->assertSame(8, $user->fresh()->recoveryCodesLeft());

        $this->delete('/profile/two-factor/app', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->delete('/profile/two-factor/app', ['password' => 'password'])->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->hasAppAuthentication());
        $this->assertSame(0, $user->fresh()->recoveryCodesLeft());
    }

    public function test_email_codes_are_turned_on_with_a_code(): void
    {
        Notification::fake();
        app(EmailAuthentication::class)->generateCodesUsing(fn (): string => '424242');
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/profile/two-factor/email/send')->assertSessionHasNoErrors();
        $this->post('/profile/two-factor/email', ['code' => '111111'])->assertSessionHasErrors('code');
        $this->post('/profile/two-factor/email', ['code' => '424242'])->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->hasEmailAuthentication());
    }

    public function test_api_tokens_are_issued_once_and_revoked(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/profile/tokens', ['name' => 'CI', 'ability' => 'read'])->assertSessionHasNoErrors();
        $this->assertSame(1, $user->tokens()->count());
        $this->assertSame(['read'], $user->tokens()->first()->abilities);

        $this->post('/profile/tokens', ['name' => 'Bad', 'ability' => 'root'])->assertSessionHasErrors('ability');

        $this->delete('/profile/tokens/'.$user->tokens()->first()->id);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_users_can_be_added_and_removed_but_not_yourself(): void
    {
        $me = User::factory()->create();
        $this->actingAs($me);

        $this->post('/users', ['name' => 'Grace', 'email' => 'grace@example.test', 'password' => 'short'])->assertSessionHasErrors('password');
        $this->post('/users', ['name' => 'Grace', 'email' => 'grace@example.test', 'password' => 'twelve chars ok'])->assertSessionHasNoErrors();

        $grace = User::query()->where('email', 'grace@example.test')->firstOrFail();
        $grace->createToken('x', ['*']);

        $this->delete("/users/{$me->id}");
        $this->assertNotNull($me->fresh());

        $this->delete("/users/{$grace->id}");
        $this->assertNull($grace->fresh());
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_the_cli_creates_users_and_resets_two_factor(): void
    {
        $this->artisan('hackly:user', ['email' => 'ops@example.test', '--password' => 'a long enough one'])->assertSuccessful();
        $user = User::query()->where('email', 'ops@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('a long enough one', $user->password));

        $user->forceFill(['has_email_authentication' => true])->save();
        $this->artisan('hackly:user', ['email' => 'ops@example.test', '--generate' => true, '--reset-2fa' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->hasTwoFactor());

        $this->artisan('hackly:user', ['email' => 'ops@example.test', '--password' => 'short'])->assertFailed();
    }
}
