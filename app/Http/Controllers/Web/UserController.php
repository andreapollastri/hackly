<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Presenters\Present;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The people who can sign in. Hackly has no roles: everyone here administers the workspace.
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('settings/users', [
            'users' => User::query()->orderBy('name')->get()->map(fn (User $user): array => Present::user($user) + [
                'current' => $user->is($request->user()),
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(12)],
        ]);

        User::query()->create($data);

        Inertia::flash('toast', ['type' => 'success', 'title' => "{$data['name']} can sign in now", 'body' => 'Share the password privately and ask them to change it and turn on two-factor authentication.']);

        return back();
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'You cannot remove yourself.']);

            return back();
        }

        $user->tokens()->delete();
        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'title' => "{$user->name} removed", 'body' => 'Their API tokens were revoked.']);

        return back();
    }
}
