<?php

namespace App\Http\Controllers\Web;

use App\Domain\Scanning\Services\ScannerDatabaseUpdater;
use App\Domain\Scanning\Services\ScannerEgress;
use App\Http\Controllers\Controller;
use App\Support\ScannerHealth as Health;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class ScannerHealthController extends Controller
{
    public function index(ScannerEgress $egress): Response
    {
        $binaries = collect(Health::binaries())
            ->map(fn (array $row, string $name): array => [
                'name' => $name,
                'path' => $row['path'] ?? $name,
                'available' => (bool) ($row['available'] ?? false),
                'resolved' => $row['resolved'] ?? null,
                'hint' => $row['hint'] ?? null,
                'used_by' => Health::USED_BY[$name] ?? [],
                'group' => in_array($name, Health::TARGET_BINARIES, true) ? 'target' : 'repository',
            ])
            ->values();

        $hasJobs = Schema::hasTable('jobs');

        return Inertia::render('settings/scanner-health', [
            'binaries' => $binaries->all(),
            'queue' => [
                'connection' => (string) config('queue.default'),
                'pending' => $hasJobs ? DB::table('jobs')->count() : null,
                'failed' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null,
                'stalled' => $hasJobs ? DB::table('jobs')->where('available_at', '<', now()->subMinutes(5)->getTimestamp())->whereNull('reserved_at')->count() : 0,
            ],
            'databases' => ScannerDatabaseUpdater::lastRun(),
            'scannerIp' => $egress->address(),
            'safety' => [
                ['label' => 'Ownership verification', 'value' => 'Required (DNS TXT)', 'ok' => true],
                ['label' => 'Allowlist only', 'value' => config('hackly.allowlist_only') ? 'On · '.count(config('hackly.allowlist', [])).' entries' : 'Off', 'ok' => (bool) config('hackly.allowlist_only')],
                ['label' => 'Private / internal targets', 'value' => config('hackly.allow_private_targets') ? 'Allowed' : 'Blocked', 'ok' => ! config('hackly.allow_private_targets')],
                ['label' => 'Requests per target', 'value' => config('hackly.rate_limits.per_target_per_minute').' / minute', 'ok' => true],
                ['label' => 'Concurrent tasks', 'value' => (string) config('hackly.rate_limits.global_concurrent'), 'ok' => true],
                ['label' => 'Task spacing + jitter', 'value' => config('hackly.rate_limits.task_spacing_seconds').'s + up to '.config('hackly.rate_limits.jitter_seconds').'s', 'ok' => true],
                ['label' => 'Deep scan cooldown', 'value' => config('hackly.rate_limits.deep_cooldown_hours').'h per target', 'ok' => true],
                ['label' => 'Quiet hours', 'value' => config('hackly.quiet_hours.enabled')
                    ? sprintf('%02d:00–%02d:00 %s', config('hackly.quiet_hours.start'), config('hackly.quiet_hours.end'), config('hackly.quiet_hours.timezone'))
                    : 'Off', 'ok' => true],
            ],
        ]);
    }

    public function recheck(): RedirectResponse
    {
        Health::binaries(fresh: true);

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Scanner binaries re-checked']);

        return back();
    }
}
