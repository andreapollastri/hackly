<?php

namespace App\Http\Controllers\Web;

use App\Domain\RepoScanning\Services\RepoScanDispatcher;
use App\Domain\Scanning\Services\ScanDispatcher;
use App\Enums\ScanProfile;
use App\Enums\ScanStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Present;
use App\Http\Queries\FindingFilters;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\RepoScan;
use App\Models\Repository;
use App\Models\Scan;
use App\Reports\ScanReports;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ScanController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = $request->query('tab') === 'repositories' ? 'repositories' : 'targets';
        $statuses = array_values(array_intersect((array) $request->query('status', []), array_map(fn (ScanStatus $s) => $s->value, ScanStatus::cases())));
        $profile = in_array($request->query('profile'), ['quick', 'standard', 'deep', 'pentest'], true) ? $request->query('profile') : null;
        $q = trim((string) $request->query('q', ''));

        $filter = function (Builder $query, string $relation, string $column) use ($statuses, $profile, $q): Builder {
            return $query
                ->when($statuses !== [], fn (Builder $w) => $w->whereIn('status', $statuses))
                ->when($profile, fn (Builder $w) => $w->where('profile', $profile))
                ->when($q !== '', fn (Builder $w) => $w->where(fn (Builder $x) => $x
                    ->whereHas($relation, fn (Builder $r) => $r->where($column, 'like', '%'.$q.'%'))
                    ->orWhere('id', 'like', $q.'%')));
        };

        $scans = $tab === 'targets'
            ? $filter(Scan::query()->with(['asset', 'tasks'])->withCount(Scan::severityCountsForQuery()), 'asset', 'value')
                ->latest()->paginate(20)->withQueryString()
            : $filter(RepoScan::query()->with(['repository', 'tasks'])->withCount(RepoScan::severityCountsForQuery()), 'repository', 'full_name')
                ->latest()->paginate(20)->withQueryString();

        return Inertia::render('scans/index', [
            'tab' => $tab,
            'scans' => Present::paginate($scans, fn (Scan|RepoScan $scan): array => Present::scan($scan)),
            'counts' => [
                'targets' => Scan::query()->count(),
                'repositories' => RepoScan::query()->count(),
            ],
            'filters' => ['status' => $statuses, 'profile' => $profile, 'q' => $q],
            'profiles' => Present::profiles(),
            'subjects' => [
                'targets' => Asset::query()->whereNotNull('verified_at')->orderBy('value')->withCount('repositories')->get(['id', 'value'])
                    ->map(fn (Asset $a): array => ['id' => $a->id, 'name' => $a->value, 'linked' => $a->repositories_count > 0])->all(),
                'repositories' => Repository::query()->where('status', 'active')->orderBy('full_name')
                    ->withCount(['assets as verified_targets_count' => fn ($q) => $q->whereNotNull('verified_at')])
                    ->get(['id', 'full_name'])
                    ->map(fn (Repository $r): array => ['id' => $r->id, 'name' => $r->full_name, 'linked' => $r->verified_targets_count > 0])->all(),
            ],
        ]);
    }

    public function show(Request $request, Scan $scan): Response
    {
        return $this->render($request, $scan->load(['asset', 'tasks', 'requester', 'penetrationTest']));
    }

    public function showRepo(Request $request, RepoScan $repoScan): Response
    {
        return $this->render($request, $repoScan->load(['repository', 'tasks', 'requester']));
    }

    public function cancel(Scan $scan): RedirectResponse
    {
        return $this->doCancel($scan);
    }

    public function cancelRepo(RepoScan $repoScan): RedirectResponse
    {
        return $this->doCancel($repoScan);
    }

    public function rerun(Request $request, Scan $scan, ScanDispatcher $dispatcher): RedirectResponse
    {
        if (! $scan->asset || $scan->profile === ScanProfile::Pentest) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'This scan cannot run again from here.']);

            return back();
        }

        try {
            $new = $dispatcher->createScan($scan->asset, $scan->profile, $request->user())['scan'];
        } catch (Throwable $e) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'Cannot start scan', 'body' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => 'New scan started']);

        return redirect()->route('scans.show', $new);
    }

    public function rerunRepo(Request $request, RepoScan $repoScan, RepoScanDispatcher $dispatcher): RedirectResponse
    {
        if (! $repoScan->repository) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'The repository of this scan no longer exists.']);

            return back();
        }

        try {
            $new = $dispatcher->createScan($repoScan->repository, $repoScan->profile, $request->user())['scan'];
        } catch (Throwable $e) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'Cannot start scan', 'body' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => 'New scan started']);

        return redirect()->route('repo-scans.show', $new);
    }

    public function destroy(Scan $scan): RedirectResponse
    {
        $scan->delete();
        Inertia::flash('toast', ['type' => 'success', 'title' => 'Scan deleted']);

        return redirect()->route('scans.index');
    }

    public function destroyRepo(RepoScan $repoScan): RedirectResponse
    {
        $repoScan->delete();
        Inertia::flash('toast', ['type' => 'success', 'title' => 'Scan deleted']);

        return redirect()->route('scans.index', ['tab' => 'repositories']);
    }

    public function report(Scan $scan, string $format): StreamedResponse
    {
        return ScanReports::download($scan, $format);
    }

    public function reportRepo(RepoScan $repoScan, string $format): StreamedResponse
    {
        return ScanReports::download($repoScan, $format);
    }

    private function render(Request $request, Scan|RepoScan $scan): Response
    {
        $filters = FindingFilters::fromRequest($request);
        $column = $scan instanceof Scan ? 'scan_id' : 'repo_scan_id';
        $base = Finding::query()->where($column, $scan->id);

        $findings = $filters->apply((clone $base)->with(['asset', 'repository']))
            ->paginate(20, pageName: 'findings_page')
            ->withQueryString();

        return Inertia::render('scans/show', [
            'scan' => Present::scan($scan, withTasks: true),
            'findings' => Present::paginate($findings, fn (Finding $f): array => Present::finding($f)),
            'findingCounts' => $filters->statusCounts($base),
            'filters' => $filters->values,
            'sources' => (clone $base)->reorder()->distinct()->orderBy('source')->pluck('source')->filter()->values()->all(),
            'penetrationTest' => $scan instanceof Scan && $scan->penetrationTest
                ? ['id' => $scan->penetrationTest->id, 'label' => $scan->penetrationTest->label]
                : null,
        ]);
    }

    private function doCancel(Scan|RepoScan $scan): RedirectResponse
    {
        if ($scan->canBeCancelled()) {
            $scan->cancel();
            Inertia::flash('toast', ['type' => 'success', 'title' => 'Scan cancelled', 'body' => 'A task that is already running finishes its current tool run.']);
        }

        return back();
    }
}
