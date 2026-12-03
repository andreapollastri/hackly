<?php

namespace App\Http\Controllers\Web;

use App\Auth\AppAuthentication;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Present;
use App\Support\ApiTokenAbilities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

class ProfileController extends Controller
{
    public function edit(Request $request, AppAuthentication $app): Response
    {
        $user = $request->user();
        $setup = $request->session()->get('two-factor.setup');

        return Inertia::render('profile', [
            'profile' => ['name' => $user->name, 'email' => $user->email],
            'twoFactor' => [
                'app' => $user->hasAppAuthentication(),
                'email' => $user->hasEmailAuthentication(),
                'recovery_codes_left' => $user->recoveryCodesLeft(),
                'setup' => is_string($setup) && ! $user->hasAppAuthentication() ? [
                    'secret' => $setup,
                    'qr' => $app->qrCodeSvg($app->otpauthUrl($user, $setup)),
                ] : null,
                'mail_configured' => ! in_array(config('mail.default'), ['log', 'array'], true),
            ],
            'tokens' => $user->tokens()->latest()->get()->map(fn (PersonalAccessToken $t): array => Present::token($t))->all(),
            'abilities' => [
                ['value' => ApiTokenAbilities::FULL, 'label' => 'Full access', 'description' => 'Everything, including creating and revoking tokens.'],
                ['value' => ApiTokenAbilities::WRITE, 'label' => 'Read and write', 'description' => 'Change targets, scans, findings and tokens for GitHub.'],
                ['value' => ApiTokenAbilities::READ, 'label' => 'Read only', 'description' => 'GET requests only. Good for dashboards and CI gates.'],
            ],
            'apiDocs' => route('api.docs'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => [Rule::requiredIf(fn (): bool => $request->input('email') !== $user->email), 'nullable', 'current_password'],
        ], [
            'current_password.required' => 'Enter your current password to change your email.',
        ]);

        $user->fill(['name' => $data['name'], 'email' => $data['email']])->save();

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Profile saved']);

        return back();
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Password changed']);

        return back();
    }

    public function storeToken(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'ability' => ['required', Rule::in(ApiTokenAbilities::choices())],
        ]);

        $issued = $request->user()->createToken($data['name'], ApiTokenAbilities::expand($data['ability']));

        Inertia::flash('token', ['name' => $data['name'], 'value' => $issued->plainTextToken]);
        Inertia::flash('toast', ['type' => 'success', 'title' => 'Token created', 'body' => 'Copy it now: Hackly will not show it again.']);

        return back();
    }

    public function destroyToken(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->delete();

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Token revoked']);

        return back();
    }
}
