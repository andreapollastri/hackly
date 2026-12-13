<?php

namespace App\Http\Controllers\Web;

use App\Audit\Audit;
use App\Auth\AppAuthentication;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Present;
use App\Models\SsoIdentity;
use App\Models\SsoProvider;
use App\Models\User;
use App\Support\ApiTokenAbilities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passkeys\Passkey;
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
            'passkeys' => $user->passkeys()->latest()->get()->map(fn (Passkey $passkey): array => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'last_used_at' => $passkey->last_used_at?->toIso8601String(),
                'created_at' => $passkey->created_at?->toIso8601String(),
            ])->all(),
            'identities' => $this->identities($user),
            // Adding or removing a passkey asks "is it you?" again after a while (`password.confirm`).
            'confirmed' => time() - (int) $request->session()->get('auth.password_confirmed_at', 0) < (int) config('auth.password_timeout', 10800),
            'tokens' => $user->tokens()->latest()->get()->map(fn (PersonalAccessToken $t): array => Present::token($t))->all(),
            'abilities' => [
                ['value' => ApiTokenAbilities::FULL, 'label' => 'Full access', 'description' => 'Everything, including creating and revoking tokens.'],
                ['value' => ApiTokenAbilities::WRITE, 'label' => 'Read and write', 'description' => 'Change targets, scans, findings and tokens for GitHub.'],
                ['value' => ApiTokenAbilities::READ, 'label' => 'Read only', 'description' => 'GET requests only. Good for dashboards and CI gates.'],
                ...(config('hackly.mcp.enabled', true) ? [['value' => ApiTokenAbilities::MCP, 'label' => 'MCP only', 'description' => 'For AI clients, through the MCP server: reads findings and triages them. Nothing of the REST API. Make one for a single repository or target from its MCP tab.']] : []),
            ],
            'mcp' => config('hackly.mcp.enabled', true) ? route('mcp') : null,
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
        Audit::access('auth.password-changed', $request->user());
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Password changed']);

        return back();
    }

    public function storeToken(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'ability' => ['required', Rule::in(ApiTokenAbilities::panelChoices())],
            // An MCP token can be limited to one repository or one target (and what is linked to it).
            'subject_kind' => ['nullable', 'required_with:subject_id', 'prohibited_unless:ability,'.ApiTokenAbilities::MCP, Rule::in([ApiTokenAbilities::REPOSITORY, ApiTokenAbilities::TARGET])],
            'subject_id' => ['nullable', 'required_with:subject_kind', 'uuid', Rule::exists($request->input('subject_kind') === ApiTokenAbilities::TARGET ? 'assets' : 'repositories', 'id')],
        ], [], ['subject_id' => 'repository or target', 'subject_kind' => 'limit']);

        $subject = filled($data['subject_kind'] ?? null) ? ['kind' => $data['subject_kind'], 'id' => $data['subject_id']] : null;
        $issued = $request->user()->createToken($data['name'], ApiTokenAbilities::expand($data['ability'], $subject));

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

    /**
     * Forgets a provider of single sign-on for this account: signing in with it links the account again.
     */
    public function destroyIdentity(Request $request, SsoIdentity $identity): RedirectResponse
    {
        abort_unless((string) $identity->user_id === (string) $request->user()->getKey(), 404);

        $identity->delete();
        Audit::access('auth.sso-unlinked', $request->user(), ['provider' => $identity->provider]);
        Inertia::flash('toast', ['type' => 'success', 'title' => 'Sign-in removed']);

        return back();
    }

    /**
     * @return list<array{id: int, provider: string, email: ?string, last_login_at: ?string}>
     */
    private function identities(User $user): array
    {
        $names = SsoProvider::query()->pluck('name', 'slug');
        $environment = SsoProvider::fromEnvironment();

        return $user->ssoIdentities()->orderBy('provider')->get()
            ->map(fn (SsoIdentity $identity): array => [
                'id' => $identity->id,
                'provider' => $environment?->slug === $identity->provider ? $environment->name : ($names[$identity->provider] ?? $identity->provider),
                'email' => $identity->email,
                'last_login_at' => $identity->last_login_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }
}
