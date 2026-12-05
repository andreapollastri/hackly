<?php

namespace Tests\Feature;

use App\Audit\Audit;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Passkeys and security keys as the second factor, and the audit log that records sign-ins and changes.
 */
class SignInSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function withPasskey(User $user, string $credentialId = 'Y3JlZGVudGlhbC1qYW5l'): User
    {
        $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => $credentialId, 'credential' => ['publicKey' => 'x']]);

        return $user;
    }

    public function test_a_password_is_followed_by_a_passkey_of_the_same_account(): void
    {
        $jane = $this->withPasskey(User::factory()->create());
        $this->withPasskey(User::factory()->create(), 'Y3JlZGVudGlhbC1qb2hu');

        $this->post('/login', ['email' => $jane->email, 'password' => 'password'])->assertRedirect('/login/challenge');
        $this->assertGuest();

        $this->get('/login/challenge')->assertInertia(fn (Assert $page) => $page
            ->component('auth/challenge')
            ->where('methods.passkey', true)
            ->where('methods.app', false)
            ->where('methods.email', false));

        $options = $this->getJson('/login/challenge/passkey/options')->assertOk()->json('options');
        $this->assertSame(['Y3JlZGVudGlhbC1qYW5l'], array_column($options['allowCredentials'], 'id'));

        $this->postJson('/login/challenge/passkey', ['credential' => ['id' => 'bm9wZQ', 'rawId' => 'bm9wZQ', 'type' => 'public-key', 'response' => ['clientDataJSON' => 'e30', 'authenticatorData' => 'AA', 'signature' => 'AA']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('credential');
        $this->assertGuest();
    }

    public function test_without_the_first_step_there_is_no_passkey_challenge(): void
    {
        $this->getJson('/login/challenge/passkey/options')->assertStatus(409);
    }

    public function test_the_audit_log_records_sign_ins_failures_and_changes(): void
    {
        $jane = User::factory()->create(['email' => 'jane@example.org']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->post('/login', ['email' => 'jane@example.org', 'password' => 'wrong']);
        $this->post('/login', ['email' => 'jane@example.org', 'password' => 'password']);

        $failed = AuditLog::query()->where('event', 'auth.failed')->sole();
        $this->assertSame('jane@example.org', $failed->subject_label);
        $this->assertSame('203.0.113.9', $failed->ip_address);
        $this->assertSame((string) $jane->id, AuditLog::query()->where('event', 'auth.login')->sole()->actor_id);

        $this->post('/github-tokens', ['name' => 'CI', 'token' => 'ghp_secretsecretsecret'])->assertSessionHasNoErrors();
        $entry = AuditLog::query()->where('event', 'github_credentials.created')->sole();
        $this->assertSame('jane@example.org', $entry->actor_label);
        $this->assertArrayNotHasKey('token', $entry->properties['attributes']);

        $this->get('/audit-log?event=auth.failed')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('audit/index')
            ->has('entries.data', 1)
            ->where('retentionDays', 365));
        $this->assertStringContainsString('auth.failed', $this->get('/audit-log/export')->assertOk()->streamedContent());
    }

    public function test_a_deleted_account_keeps_its_history_but_not_who_it_was(): void
    {
        $admin = User::factory()->create();
        $jane = User::factory()->create(['email' => 'jane@example.org']);
        Audit::access('auth.login', $jane);

        $this->actingAs($admin)->delete("/users/{$jane->id}")->assertRedirect();

        $this->assertSame(0, AuditLog::query()->where('actor_label', 'jane@example.org')->orWhere('subject_label', 'jane@example.org')->count());
        $this->assertStringStartsWith('Deleted account #', AuditLog::query()->where('event', 'auth.login')->sole()->actor_label);
    }
}
