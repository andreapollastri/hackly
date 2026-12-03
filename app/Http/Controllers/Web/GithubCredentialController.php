<?php

namespace App\Http\Controllers\Web;

use App\Actions\SaveGithubCredential;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Present;
use App\Models\GithubCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GithubCredentialController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('settings/github-tokens', [
            'credentials' => GithubCredential::query()->withCount('repositories')->orderBy('name')->get()
                ->map(fn (GithubCredential $c): array => Present::credential($c))->all(),
        ]);
    }

    public function store(Request $request, SaveGithubCredential $save): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'token' => ['required', 'string', 'min:8', 'max:500'],
        ]);

        $credential = $save->create($data['name'], $data['token'], $request->user()->id);

        Inertia::flash('toast', $credential->validation_status === 'valid'
            ? ['type' => 'success', 'title' => 'Token saved', 'body' => 'Authenticated as @'.($credential->meta['login'] ?? 'unknown').'.']
            : ['type' => 'warning', 'title' => 'Token saved, but GitHub rejected it', 'body' => 'Check the token and its permissions, then check it again.']);

        return back();
    }

    public function update(Request $request, GithubCredential $credential, SaveGithubCredential $save): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'token' => ['nullable', 'string', 'min:8', 'max:500'],
        ]);

        $save->update($credential, $data['name'], $data['token'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Token saved']);

        return back();
    }

    public function destroy(GithubCredential $credential): RedirectResponse
    {
        $credential->delete();

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Token deleted', 'body' => 'Its repositories, their scans and findings were deleted too.']);

        return back();
    }

    public function validateToken(GithubCredential $credential, SaveGithubCredential $save): RedirectResponse
    {
        $info = $save->validate($credential);

        Inertia::flash('toast', $info
            ? ['type' => 'success', 'title' => 'Token is valid', 'body' => 'Authenticated as @'.$info['login'].($info['scopes'] === [] ? '' : ' · scopes: '.implode(', ', $info['scopes']))]
            : ['type' => 'error', 'title' => 'Token rejected by GitHub', 'body' => 'Check classic scopes or fine-grained permissions.']);

        return back();
    }
}
