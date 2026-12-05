<?php

namespace App\Http\Controllers\Auth;

use App\Auth\SecondFactor;
use App\Http\Controllers\Controller;
use App\Models\SsoProvider;
use App\Models\User;
use App\Sso\SsoSession;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class LoginController extends Controller
{
    public const MAX_ATTEMPTS = 5;

    public function create(Request $request): Response
    {
        $ssoOnly = SsoProvider::isTheOnlyWayIn();

        return Inertia::render('auth/login', [
            'providers' => SsoProvider::usable()->map(fn (SsoProvider $provider): array => [
                'slug' => $provider->slug,
                'name' => $provider->name,
                'preset' => $provider->preset,
            ])->values(),
            'ssoOnly' => $ssoOnly,
            // Everyone administers Hackly: with single sign-on only the password stays behind ?local=1.
            'passwordSignIn' => ! $ssoOnly || $request->boolean('local'),
        ]);
    }

    public function store(Request $request): HttpResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:500'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $key = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            event(new Lockout($request));

            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        /** @var User|null $user */
        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            event(new Failed('web', $user, ['email' => $credentials['email']]));

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($key);

        if (($challenge = SecondFactor::handOver($request, $user, $request->boolean('remember'))) !== null) {
            return $challenge;
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): HttpResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // People who came through a provider set up for it are signed out there too.
        $providerUrl = $request->attributes->get(SsoSession::END_SESSION_URL);

        return is_string($providerUrl) && $providerUrl !== ''
            ? Inertia::location($providerUrl)
            : redirect()->route('login');
    }

    private function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip());
    }
}
