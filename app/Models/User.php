<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Hackly has no roles: every user who can sign in is an administrator of the workspace.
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
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens;

    use HasFactory;
    use HasUuids;
    use Notifiable;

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

    public function hasTwoFactor(): bool
    {
        return $this->hasAppAuthentication() || $this->hasEmailAuthentication();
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
