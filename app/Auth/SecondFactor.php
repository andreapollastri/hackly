<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The second step of a sign-in, the same after a password and after a provider that leaves it to
 * Hackly: an authenticator app (or a recovery code), a passkey or security key, or a code by email —
 * whichever the account has set up. A passkey used to sign in without a password is two factors.
 */
final class SecondFactor
{
    /** Minutes the person has to finish the second step. */
    public const int EXPIRES_SECONDS = 600;

    /**
     * Puts the person on the second step, or returns null when the account has no second factor.
     */
    public static function handOver(Request $request, User $user, bool $remember): ?Response
    {
        if (! $user->hasTwoFactor()) {
            return null;
        }

        $request->session()->regenerate();
        $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => $remember, 'login.at' => now()->getTimestamp()]);

        // Codes by email only: one is sent at once, as the person expects it.
        if (! $user->hasAppAuthentication() && ! $user->passkeys()->exists() && ! app(EmailAuthentication::class)->send($user)) {
            $request->session()->forget(['login.id', 'login.at', 'login.remember']);

            throw ValidationException::withMessages(['email' => 'Too many codes sent. Wait a few minutes.']);
        }

        return redirect()->route('login.challenge');
    }

    /**
     * Who passed the first step in this session, not too long ago, and still owes the second.
     */
    public static function challenged(Request $request): ?User
    {
        $id = $request->session()->get('login.id');
        $at = (int) $request->session()->get('login.at', 0);

        if (! $id || $at < now()->getTimestamp() - self::EXPIRES_SECONDS) {
            $request->session()->forget(['login.id', 'login.at', 'login.remember']);

            return null;
        }

        $user = User::query()->find($id);

        return $user?->hasTwoFactor() ? $user : null;
    }

    /**
     * Both steps are done: the person is signed in.
     */
    public static function complete(Request $request, User $user): void
    {
        $remember = (bool) $request->session()->pull('login.remember', false);
        $request->session()->forget(['login.id', 'login.at']);

        Auth::login($user, $remember);
        $request->session()->regenerate();
    }
}
