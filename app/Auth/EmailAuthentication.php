<?php

namespace App\Auth;

use App\Models\User;
use App\Notifications\EmailAuthenticationCode;
use Closure;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use SensitiveParameter;

/**
 * Six-digit codes sent by email. The code is kept hashed in the session, with its expiry,
 * so it only works in the browser that asked for it, and only once.
 */
class EmailAuthentication
{
    public const EXPIRES_MINUTES = 10;

    /** At most this many codes per user in ten minutes. */
    public const MAX_SENDS = 5;

    private ?Closure $generator = null;

    /**
     * Tests pin the code; production draws a random one.
     */
    public function generateCodesUsing(?Closure $generator): static
    {
        $this->generator = $generator;

        return $this;
    }

    public function send(User $user): bool
    {
        $limiter = 'hackly.email-code.'.$user->getKey();

        if (RateLimiter::tooManyAttempts($limiter, self::MAX_SENDS)) {
            return false;
        }

        RateLimiter::hit($limiter, 600);

        $code = $this->generator
            ? (string) ($this->generator)()
            : str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        session()->put($this->key($user), [
            'hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES)->getTimestamp(),
        ]);

        $user->notify(new EmailAuthenticationCode($code, self::EXPIRES_MINUTES));

        return true;
    }

    public function verify(User $user, #[SensitiveParameter] string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        $stored = session($this->key($user));

        if (! is_array($stored) || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        if (($stored['expires_at'] ?? 0) < now()->getTimestamp() || ! Hash::check($code, (string) ($stored['hash'] ?? ''))) {
            return false;
        }

        session()->forget($this->key($user));

        return true;
    }

    public function enable(User $user): void
    {
        $user->forceFill(['has_email_authentication' => true])->save();
    }

    public function disable(User $user): void
    {
        $user->forceFill(['has_email_authentication' => false])->save();
    }

    private function key(User $user): string
    {
        return 'hackly.email-code.'.$user->getKey();
    }
}
