<?php

namespace App\Http\Controllers\Web;

use App\Audit\Audit;
use App\Auth\AppAuthentication;
use App\Auth\EmailAuthentication;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Profile → Two-factor authentication: an authenticator app (with recovery codes) and/or a
 * code by email. Turning a method off asks for the password.
 */
class TwoFactorController extends Controller
{
    public function startApp(Request $request, AppAuthentication $app): RedirectResponse
    {
        if (! $request->user()->hasAppAuthentication()) {
            $request->session()->put('two-factor.setup', $app->generateSecret());
        }

        return back();
    }

    public function cancelApp(Request $request): RedirectResponse
    {
        $request->session()->forget('two-factor.setup');

        return back();
    }

    public function confirmApp(Request $request, AppAuthentication $app): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);
        $secret = $request->session()->get('two-factor.setup');
        $user = $request->user();

        if (! is_string($secret) || $user->hasAppAuthentication()) {
            return back();
        }

        if (! $app->verify($secret, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => 'That code is not valid. Check the time on your phone and try the next one.']);
        }

        $app->enable($user, $secret);
        $codes = $app->generateRecoveryCodes($user);
        $request->session()->forget('two-factor.setup');
        Audit::access('auth.two-factor-enabled', $user, ['method' => 'app']);

        Inertia::flash('recoveryCodes', $codes);
        Inertia::flash('toast', ['type' => 'success', 'title' => 'Authenticator app turned on', 'body' => 'Save your recovery codes somewhere safe.']);

        return back();
    }

    public function disableApp(Request $request, AppAuthentication $app): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $app->disable($request->user());
        Audit::access('auth.two-factor-disabled', $request->user(), ['method' => 'app']);
        Inertia::flash('toast', ['type' => 'success', 'title' => 'Authenticator app turned off']);

        return back();
    }

    public function regenerateCodes(Request $request, AppAuthentication $app): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        if (! $request->user()->hasAppAuthentication()) {
            return back();
        }

        Inertia::flash('recoveryCodes', $app->generateRecoveryCodes($request->user()));
        Audit::access('auth.recovery-codes-generated', $request->user());
        Inertia::flash('toast', ['type' => 'success', 'title' => 'New recovery codes', 'body' => 'The previous ones no longer work.']);

        return back();
    }

    public function sendEmailCode(Request $request, EmailAuthentication $email): RedirectResponse
    {
        if (! $email->send($request->user())) {
            throw ValidationException::withMessages(['code' => 'Too many codes sent. Wait a few minutes.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Code sent to '.$request->user()->email]);

        return back();
    }

    public function enableEmail(Request $request, EmailAuthentication $email): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);

        if (! $email->verify($request->user(), (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => 'That code is not valid or has expired.']);
        }

        $email->enable($request->user());
        Audit::access('auth.two-factor-enabled', $request->user(), ['method' => 'email']);
        Inertia::flash('toast', ['type' => 'success', 'title' => 'Email codes turned on']);

        return back();
    }

    public function disableEmail(Request $request, EmailAuthentication $email): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $email->disable($request->user());
        Audit::access('auth.two-factor-disabled', $request->user(), ['method' => 'email']);
        Inertia::flash('toast', ['type' => 'success', 'title' => 'Email codes turned off']);

        return back();
    }
}
