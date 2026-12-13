<?php

namespace App\Http\Controllers\Web;

use App\Actions\RegisterRepository;
use App\Actions\SaveGithubCredential;
use App\Domain\RepoScanning\Services\RepoScanDispatcher;
use App\Enums\ScanProfile;
use App\Enums\ScanTaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Present;
use App\Http\Queries\FindingFilters;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\GithubCredential;
use App\Models\RepoScan;
use App\Models\Repository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class RepositoryController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $visibility = in_array($request->query('visibility'), ['private', 'public'], true) ? $request->query('visibility') : null;
        $token = is_string($request->query('token')) ? $request->query('token') : null;
        $sort = in_array($request->query('sort'), ['full_name', '-full_name', 'last_scanned_at', '-last_scanned_at'], true) ? $request->query('sort') : 'full_name';

        $repositories = Repository::query()
            ->with(['latestScan', 'credential'])
            ->withCount(['assets', ...TargetController::openCounts()])
            ->when($q !== '', fn (Builder $query) => $query->where(fn (Builder $w) => $w
                ->where('full_name', 'like', '%'.$q.'%')))
            ->when($visibility, fn (Builder $query) => $query->where('is_private', $visibility === 'private'))
            ->when($token, fn (Builder $query) => $query->where('github_credential_id', $token))
            ->orderBy(ltrim($sort, '-'), str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('repositories/index', [
            'repositories' => Present::paginate($repositories, fn (Repository $r): array => Present::repository($r)),
            'filters' => ['q' => $q, 'visibility' => $visibility, 'token' => $token, 'sort' => $sort],
            'total' => Repository::query()->count(),
            'credentials' => $this->credentials(),
            'targets' => $this->targets(),
            'profiles' => Present::profiles(),
        ]);
    }

    public function store(Request $request, RegisterRepository $register, SaveGithubCredential $credentials): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'github_credential_id' => ['nullable', 'required_without:token', 'uuid', 'exists:github_credentials,id'],
            'token_name' => ['nullable', 'required_with:token', 'string', 'max:120'],
            'token' => ['nullable', 'required_without:github_credential_id', 'string', 'min:8', 'max:500'],
            'default_branch' => ['nullable', 'string', 'max:100'],
            'target_ids' => ['sometimes', 'array', 'max:50'],
            'target_ids.*' => ['uuid', 'exists:assets,id'],
        ], [
            'github_credential_id.required_without' => 'Choose a GitHub token, or paste a new one.',
            'token.required_without' => 'Choose a GitHub token, or paste a new one.',
        ]);

        $credential = filled($data['token'] ?? null)
            ? $credentials->create($data['token_name'], $data['token'], $request->user()->id)
            : GithubCredential::query()->findOrFail($data['github_credential_id']);

        try {
            $repository = $register->handle(
                $data['full_name'],
                $credential,
                $data['default_branch'] ?? null,
                $data['target_ids'] ?? [],
                $request->user()->id,
            );
        } catch (Throwable $e) {
            throw ValidationException::withMessages(['full_name' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => "{$repository->full_name} added", 'body' => 'Metadata fetched from GitHub. Start a scan when you are ready.']);

        return redirect()->route('repositories.show', $repository);
    }

    public function show(Request $request, Repository $repository): Response
    {
        $repository->load(['latestScan', 'credential', 'assets' => fn ($q) => $q->orderBy('value')])
            ->loadCount(['assets', ...TargetController::openCounts()]);

        $filters = FindingFilters::fromRequest($request);
        $findingsBase = Finding::query()->where('repository_id', $repository->id);

        $findings = $filters->apply((clone $findingsBase)->with(['asset', 'repository']))
            ->paginate(15, pageName: 'findings_page')
            ->withQueryString();

        $scans = RepoScan::query()
            ->where('repository_id', $repository->id)
            ->with(['repository', 'tasks'])
            ->withCount(RepoScan::severityCountsForQuery())
            ->latest()
            ->paginate(10, pageName: 'scans_page')
            ->withQueryString();

        return Inertia::render('repositories/show', [
            'repository' => Present::repository($repository),
            'findings' => Present::paginate($findings, fn (Finding $f): array => Present::finding($f)),
            'findingCounts' => $filters->statusCounts($findingsBase),
            'filters' => $filters->values,
            'sources' => (clone $findingsBase)->reorder()->distinct()->orderBy('source')->pluck('source')->filter()->values()->all(),
            'scans' => Present::paginate($scans, fn (RepoScan $scan): array => Present::scan($scan)),
            'targets' => $repository->assets->map(fn (Asset $a): array => [
                'id' => $a->id,
                'value' => $a->value,
                'verified' => $a->isVerified(),
                'status' => $a->status?->value,
            ])->all(),
            'allTargets' => $this->targets(),
            'credentials' => $this->credentials(),
            'profiles' => Present::profiles(),
            'mcp' => Present::mcp($repository, $request->user()),
            'tab' => in_array($request->query('tab'), ['findings', 'scans', 'targets', 'mcp'], true) ? $request->query('tab') : 'findings',
        ]);
    }

    public function update(Request $request, Repository $repository): RedirectResponse
    {
        $data = $request->validate([
            'github_credential_id' => ['required', 'uuid', 'exists:github_credentials,id'],
            'default_branch' => ['required', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['active', 'paused'])],
        ]);

        $repository->update($data);

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Repository saved']);

        return back();
    }

    public function destroy(Repository $repository): RedirectResponse
    {
        $name = $repository->full_name;
        $repository->delete();

        Inertia::flash('toast', ['type' => 'success', 'title' => "{$name} deleted"]);

        return redirect()->route('repositories.index');
    }

    public function syncTargets(Request $request, Repository $repository): RedirectResponse
    {
        $data = $request->validate([
            'target_ids' => ['present', 'array', 'max:50'],
            'target_ids.*' => ['uuid', 'exists:assets,id'],
        ]);

        $repository->assets()->sync($data['target_ids']);

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Linked targets saved']);

        return back();
    }

    public function scan(Request $request, Repository $repository, RepoScanDispatcher $dispatcher): RedirectResponse
    {
        $data = $request->validate([
            'profile' => ['required', Rule::enum(ScanProfile::class)->except([ScanProfile::Pentest])],
            'include_targets' => ['sometimes', 'boolean'],
        ]);

        try {
            $result = $dispatcher->createScan(
                $repository,
                ScanProfile::from($data['profile']),
                $request->user(),
                includeLinkedTargets: $request->boolean('include_targets'),
                linkedTargetProfile: ScanProfile::Deep,
            );
        } catch (Throwable $e) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'Cannot start repository scan', 'body' => $e->getMessage()]);

            return back();
        }

        $scan = $result['scan'];
        $queued = $scan->tasks->whereIn('status', [ScanTaskStatus::Pending, ScanTaskStatus::Queued])->count();
        $targets = count($result['linked_target_scans']);

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => "Scan of {$repository->full_name} started",
            'body' => $targets > 0 ? "Clone queued, then {$queued} tasks — plus {$targets} linked target scan(s)." : "Clone queued, then {$queued} scanner tasks.",
        ]);

        return redirect()->route('repo-scans.show', $scan);
    }

    /**
     * @return list<array{id: string, name: string, hint: ?string, status: string}>
     */
    private function credentials(): array
    {
        return GithubCredential::query()->orderBy('name')->get()
            ->map(fn (GithubCredential $c): array => ['id' => $c->id, 'name' => $c->name, 'hint' => $c->token_hint, 'status' => $c->validation_status ?: 'unknown'])
            ->all();
    }

    /**
     * @return list<array{id: string, name: string, verified: bool}>
     */
    private function targets(): array
    {
        return Asset::query()->orderBy('value')->get(['id', 'value', 'verified_at'])
            ->map(fn (Asset $a): array => ['id' => $a->id, 'name' => $a->value, 'verified' => $a->isVerified()])
            ->all();
    }
}
