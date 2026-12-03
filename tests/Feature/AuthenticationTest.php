<?php

namespace Tests\Feature;

use App\Auth\AppAuthentication;
use App\Auth\EmailAuthentication;
use App\Models\User;
use App\Notifications\EmailAuthenticationCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_signs_in_and_out(): void
    {
        $user = User::factory()->create(['password' => 'correct horse battery']);

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'correct horse battery'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_sign_in_attempts_are_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'nope-'.$attempt]);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Too many attempts.', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_an_authenticator_app_code_is_required_after_the_password(): void
    {
        $app = app(AppAuthentication::class);
        $secret = $app->generateSecret();
        $user = User::factory()->create(['password' => 'password']);
        $app->enable($user, $secret);
        $codes = $app->generateRecoveryCodes($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/login/challenge');
        $this->assertGuest();

        $this->get('/login/challenge')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('auth/challenge')
            ->where('methods.app', true)
            ->where('methods.email', false)
            ->where('methods.recovery', true));

        $this->post('/login/challenge', ['method' => 'app', 'code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/login/challenge', ['method' => 'app', 'code' => $app->currentCode($secret)])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        // the same code does not work twice
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/login/challenge', ['method' => 'app', 'code' => $app->currentCode($secret)])->assertSessionHasErrors('code');

        // a recovery code works once
        $this->post('/login/challenge', ['method' => 'recovery', 'code' => $codes[0]])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(7, $user->fresh()->recoveryCodesLeft());
    }

    public function test_secrets_and_recovery_codes_stored_by_hackly_1_keep_working(): void
    {
        $app = app(AppAuthentication::class);
        $secret = $app->generateSecret();
        $legacyCode = 'AbCdEfGhIj-KlMnOpQrSt';

        // the columns and casts Filament used: an encrypted secret, encrypted hashed codes
        $user = User::factory()->create();
        $user->forceFill([
            'app_authentication_secret' => $secret,
            'app_authentication_recovery_codes' => [Hash::make($legacyCode)],
        ])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/login/challenge', ['method' => 'recovery', 'code' => $legacyCode])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_email_code_is_sent_and_accepted_once(): void
    {
        Notification::fake();
        config(['cache.default' => 'database']);
        app(EmailAuthentication::class)->generateCodesUsing(fn (): string => '123456');
        $user = User::factory()->create(['has_email_authentication' => true]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/login/challenge');
        Notification::assertSentTo($user, EmailAuthenticationCode::class, fn (EmailAuthenticationCode $n): bool => $n->code === '123456');

        $this->post('/login/challenge', ['method' => 'email', 'code' => '654321'])->assertSessionHasErrors('code');
        $this->post('/login/challenge', ['method' => 'email', 'code' => '123456'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_challenge_expires(): void
    {
        $user = User::factory()->create(['has_email_authentication' => true]);
        Notification::fake();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->travel(11)->minutes();

        $this->get('/login/challenge')->assertRedirect('/login');
    }
}
