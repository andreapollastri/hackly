<?php

namespace App\Models;

use App\Audit\Audit;
use App\Audit\Audited;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Hackly has no roles: every user who can sign in is an administrator of the workspace.
 * Besides an authenticator app and codes by email, a passkey or security key is a second factor too.
 *
 * Two-factor authentication keeps the columns of Hackly 1.x, so existing authenticator
 * apps, recovery codes and email codes keep working after the upgrade:
 *
 * @property ?string $app_authentication_secret encrypted TOTP secret
 * @property ?array<int, string> $app_authentication_recovery_codes hashed one-time codes
 * @property bool $has_email_authentication a code by email at every sign-in
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements PasskeyUser
{
    use Audited;

    /** @use HasFactory<UserFactory> */
    use HasApiTokens;

    use HasFactory;
    use HasUuids;
    use Notifiable;
    use PasskeyAuthenticatable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
            'has_email_authentication' => 'boolean',
        ];
    }

    public function hasAppAuthentication(): bool
    {
        return filled($this->app_authentication_secret);
    }

    public function hasEmailAuthentication(): bool
    {
        return (bool) $this->has_email_authentication;
    }

    /**
     * Any second factor: an authenticator app, codes by email, or a passkey or security key.
     */
    public function hasTwoFactor(): bool
    {
        return $this->hasAppAuthentication() || $this->hasEmailAuthentication() || $this->passkeys()->exists();
    }

    /**
     * The people a provider of single sign-on knows as this account.
     *
     * @return HasMany<SsoIdentity, $this>
     */
    public function ssoIdentities(): HasMany
    {
        return $this->hasMany(SsoIdentity::class);
    }

    /**
     * @return list<string>
     */
    public function auditExcept(): array
    {
        return ['has_email_authentication'];
    }

    protected static function booted(): void
    {
        // What the account did stays in the audit log; who it was does not (GDPR, art. 17).
        static::deleted(fn (User $user) => Audit::forget($user));
    }

    public function recoveryCodesLeft(): int
    {
        return count($this->app_authentication_recovery_codes ?? []);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = collect($parts)->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');

        return $initials !== '' ? $initials : mb_strtoupper(mb_substr((string) $this->email, 0, 1));
    }
}
