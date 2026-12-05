<?php

namespace App\Http\Controllers\Auth;

use App\Audit\Audit;
use App\Auth\AppAuthentication;
use App\Auth\EmailAuthentication;
use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The second step of a sign-in: a code from the authenticator app, a code sent by email,
 * or a recovery code. The password step leaves the user id in the session for ten minutes.
 */
class ChallengeController extends Controller
{
    public const EXPIRES_SECONDS = 600;

    public function create(Request $request): Response|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        return Inertia::render('auth/challenge', [
            'methods' => [
                'app' => $user->hasAppAuthentication(),
                'email' => $user->hasEmailAuthentication(),
                'recovery' => $user->hasAppAuthentication() && $user->recoveryCodesLeft() > 0,
                'passkey' => $user->passkeys()->exists(),
            ],
            'email' => $this->maskEmail((string) $user->email),
        ]);
    }

    public function store(Request $request, AppAuthentication $app, EmailAuthentication $email): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'method' => ['required', Rule::in(['app', 'email', 'recovery'])],
            'code' => ['required', 'string', 'max:64'],
        ]);

        $key = 'hackly.challenge.'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $valid = match ($data['method']) {
            'app' => $user->hasAppAuthentication() && $app->verify((string) $user->app_authentication_secret, $data['code']),
            'email' => $user->hasEmailAuthentication() && $email->verify($user, $data['code']),
            'recovery' => $user->hasAppAuthentication() && $app->useRecoveryCode($user, $data['code']),
        };

        if (! $valid) {
            RateLimiter::hit($key, 60);
            Audit::access('auth.two-factor-failed', $user, ['method' => $data['method']]);

            throw ValidationException::withMessages([
                'code' => $data['method'] === 'recovery' ? 'That recovery code is not valid.' : 'That code is not valid or has expired.',
            ]);
        }

        RateLimiter::clear($key);
        SecondFactor::complete($request, $user);

        if ($data['method'] === 'recovery') {
            Audit::access('auth.recovery-code-used', $user, ['left' => $user->recoveryCodesLeft()]);

            Inertia::flash('toast', [
                'type' => 'warning',
                'title' => 'Signed in with a recovery code',
                'body' => $user->recoveryCodesLeft().' recovery codes left. Create new ones from your profile.',
            ]);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function email(Request $request, EmailAuthentication $email): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user || ! $user->hasEmailAuthentication()) {
            return redirect()->route('login');
        }

        if (! $email->send($user)) {
            throw ValidationException::withMessages(['code' => 'Too many codes sent. Wait a few minutes.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Code sent', 'body' => 'Check your inbox.']);

        return back();
    }

    private function pendingUser(Request $request): ?User
    {
        return SecondFactor::challenged($request);
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).str_repeat('•', max(1, min(6, mb_strlen($local) - 1))).'@'.$domain;
    }
}
