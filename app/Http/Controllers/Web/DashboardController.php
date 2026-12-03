<?php

namespace App\Http\Controllers\Web;

use App\Enums\FindingSeverity;
use App\Enums\ScanStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Present;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\GithubCredential;
use App\Models\RepoScan;
use App\Models\Repository;
use App\Models\Scan;
use App\Support\ScannerHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $days = in_array($request->integer('days'), [14, 30, 90], true) ? $request->integer('days') : 30;

        return Inertia::render('dashboard', [
            'days' => $days,
            'steps' => $this->steps(),
            'stats' => fn (): array => $this->stats(),
            'trend' => fn (): array => $this->trend($days),
            'bySource' => fn (): array => $this->bySource(),
            'priority' => fn (): array => Finding::query()
                ->issues()
                ->unresolved()
                ->whereIn('severity', [FindingSeverity::High, FindingSeverity::Medium])
                ->with(['asset', 'repository'])
                ->reorder()
                ->orderByRaw(FindingSeverity::orderByRankSql().' desc')
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (Finding $finding): array => Present::finding($finding))
                ->all(),
            'recentScans' => fn (): array => $this->recentScans(),
            'profiles' => Present::profiles(),
            'subjects' => fn (): array => [
                'targets' => Asset::query()->whereNotNull('verified_at')->orderBy('value')
                    ->withCount('repositories')
                    ->get(['id', 'value'])
                    ->map(fn (Asset $a): array => ['id' => $a->id, 'name' => $a->value, 'linked' => $a->repositories_count > 0])
                    ->all(),
                'repositories' => Repository::query()->where('status', 'active')->orderBy('full_name')
                    ->withCount(['assets as verified_targets_count' => fn ($q) => $q->whereNotNull('verified_at')])
                    ->get(['id', 'full_name'])
                    ->map(fn (Repository $r): array => ['id' => $r->id, 'name' => $r->full_name, 'linked' => $r->verified_targets_count > 0])
                    ->all(),
            ],
        ]);
    }

    /**
     * @return list<array{key: string, title: string, text: string, done: bool, href: string, cta: string}>|null
     */
    private function steps(): ?array
    {
        $steps = [
            ['key' => 'target', 'title' => 'Add a target', 'text' => 'A domain you own and are allowed to test.', 'done' => Asset::query()->exists(), 'href' => route('targets.index', ['new' => 1]), 'cta' => 'Add target'],
            ['key' => 'verify', 'title' => 'Verify ownership', 'text' => 'Publish a DNS TXT token to unlock scanning.', 'done' => Asset::query()->whereNotNull('verified_at')->exists(), 'href' => route('targets.index', ['ownership' => 'pending']), 'cta' => 'Verify'],
            ['key' => 'scan', 'title' => 'Run a first scan', 'text' => 'Quick profile: DNS, mail, TLS, ports — in minutes.', 'done' => Scan::query()->exists(), 'href' => route('targets.index'), 'cta' => 'Start scan'],
            ['key' => 'github', 'title' => 'Connect GitHub', 'text' => 'A read-only token to clone your repositories.', 'done' => GithubCredential::query()->exists(), 'href' => route('github-tokens.index', ['new' => 1]), 'cta' => 'Add token'],
            ['key' => 'repository', 'title' => 'Scan a repository', 'text' => 'SAST, dependencies, secrets and Laravel checks.', 'done' => Repository::query()->exists() && RepoScan::query()->exists(), 'href' => route('repositories.index', ['new' => 1]), 'cta' => 'Add repository'],
        ];

        return collect($steps)->every('done') ? null : $steps;
    }

    /**
     * @return array<string, mixed>
     */
    private function stats(): array
    {
        $open = Finding::query()->issues()->open()->reorder()
            ->selectRaw('severity, count(*) as aggregate')
            ->groupBy('severity')
            ->pluck('aggregate', 'severity');

        $since = now()->subDays(13)->startOfDay();
        $recent = Finding::query()->issues()->reorder()
            ->where('created_at', '>=', $since)
            ->get(['severity', 'created_at']);

        $scanDates = Scan::query()->where('created_at', '>=', $since)->pluck('created_at')
            ->merge(RepoScan::query()->where('created_at', '>=', $since)->pluck('created_at'));

        $targets = Asset::query()->count();

        return [
            'high' => (int) ($open[FindingSeverity::High->value] ?? 0),
            'medium' => (int) ($open[FindingSeverity::Medium->value] ?? 0),
            'low' => (int) ($open[FindingSeverity::Low->value] ?? 0),
            'new_high_week' => $recent->where('severity', FindingSeverity::High)
                ->filter(fn (Finding $f): bool => $f->created_at->gte(now()->subDays(7)))->count(),
            'targets' => $targets,
            'verified_targets' => Asset::query()->whereNotNull('verified_at')->count(),
            'repositories' => Repository::query()->count(),
            'running' => Scan::query()->whereIn('status', ScanStatus::active())->count()
                + RepoScan::query()->whereIn('status', ScanStatus::active())->count(),
            'scans_30' => Scan::query()->where('created_at', '>=', now()->subDays(30))->count()
                + RepoScan::query()->where('created_at', '>=', now()->subDays(30))->count(),
            'spark' => [
                'high' => $this->series($recent->where('severity', FindingSeverity::High)->pluck('created_at'), $since, 14),
                'other' => $this->series($recent->where('severity', '!=', FindingSeverity::High)->pluck('created_at'), $since, 14),
                'scans' => $this->series($scanDates, $since, 14),
            ],
            'missing_scanners' => ScannerHealth::missingCount(),
        ];
    }

    /**
     * @return list<array{date: string, high: int, medium: int, low: int}>
     */
    private function trend(int $days): array
    {
        $since = now()->subDays($days - 1)->startOfDay();

        $rows = Finding::query()->issues()->reorder()
            ->where('created_at', '>=', $since)
            ->get(['severity', 'created_at']);

        $counts = [];

        foreach ([FindingSeverity::High, FindingSeverity::Medium, FindingSeverity::Low] as $severity) {
            $counts[$severity->value] = $rows->where('severity', $severity)
                ->countBy(fn (Finding $f): string => $f->created_at->toDateString());
        }

        return collect(range(0, $days - 1))->map(function (int $i) use ($since, $counts): array {
            $date = $since->copy()->addDays($i)->toDateString();

            return [
                'date' => $date,
                'high' => (int) ($counts['high'][$date] ?? 0),
                'medium' => (int) ($counts['medium'][$date] ?? 0),
                'low' => (int) ($counts['low'][$date] ?? 0),
            ];
        })->all();
    }

    /**
     * @return list<array{source: string, count: int}>
     */
    private function bySource(): array
    {
        $bySource = Finding::query()->issues()->open()->reorder()
            ->selectRaw('source, count(*) as aggregate')
            ->groupBy('source')
            ->orderByDesc('aggregate')
            ->pluck('aggregate', 'source');

        $top = $bySource->take(5);
        $other = $bySource->skip(5)->sum();

        if ($other > 0) {
            $top->put('other', $other);
        }

        return $top->map(fn ($count, $source): array => ['source' => (string) $source, 'count' => (int) $count])->values()->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentScans(): array
    {
        $targets = Scan::query()->with(['asset', 'tasks'])->withCount(Scan::severityCountsForQuery())->latest()->limit(6)->get();
        $repos = RepoScan::query()->with(['repository', 'tasks'])->withCount(RepoScan::severityCountsForQuery())->latest()->limit(6)->get();

        return $targets->concat($repos)
            ->sortByDesc('created_at')
            ->take(6)
            ->map(fn (Scan|RepoScan $scan): array => Present::scan($scan))
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Carbon>  $dates
     * @return list<int>
     */
    private function series(Collection $dates, Carbon $since, int $days): array
    {
        $buckets = $dates->countBy(fn (Carbon $date): string => $date->toDateString());

        return collect(range(0, $days - 1))
            ->map(fn (int $i): int => (int) ($buckets[$since->copy()->addDays($i)->toDateString()] ?? 0))
            ->all();
    }
}
