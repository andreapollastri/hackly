<?php

namespace App\Http\Controllers\Web;

use App\Domain\Scanning\Services\DnsOwnershipVerifier;
use App\Domain\Scanning\Services\ScanDispatcher;
use App\Domain\Scanning\Services\ScannerEgress;
use App\Enums\AssetStatus;
use App\Enums\AssetType;
use App\Enums\FindingSeverity;
use App\Enums\ScanProfile;
use App\Enums\ScanTaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Present;
use App\Http\Queries\FindingFilters;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\Repository;
use App\Models\Scan;
use App\Support\Domains;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TargetController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $ownership = in_array($request->query('ownership'), ['verified', 'pending'], true) ? $request->query('ownership') : null;
        $status = in_array($request->query('status'), ['active', 'paused', 'archived'], true) ? $request->query('status') : null;
        $sort = in_array($request->query('sort'), ['value', '-value', 'created_at', '-created_at'], true) ? $request->query('sort') : 'value';

        $targets = Asset::query()
            ->with('latestScan')
            ->withCount(['repositories', ...self::openCounts()])
            ->when($q !== '', fn (Builder $query) => $query->where('value', 'like', '%'.$q.'%'))
            ->when($ownership === 'verified', fn (Builder $query) => $query->whereNotNull('verified_at'))
            ->when($ownership === 'pending', fn (Builder $query) => $query->whereNull('verified_at'))
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->orderBy(ltrim($sort, '-'), str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('targets/index', [
            'targets' => Present::paginate($targets, fn (Asset $asset): array => Present::target($asset)),
            'filters' => ['q' => $q, 'ownership' => $ownership, 'status' => $status, 'sort' => $sort],
            'total' => Asset::query()->count(),
            'profiles' => Present::profiles(),
        ]);
    }

    public function store(Request $request, DnsOwnershipVerifier $dns): RedirectResponse
    {
        $data = $this->validateTarget($request);

        $target = Asset::query()->create([
            'type' => AssetType::Domain,
            'value' => $data['value'],
            'status' => AssetStatus::Active,
            'authorization_note' => $data['authorization_note'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $dns->issueToken($target);

        Inertia::flash('toast', ['type' => 'success', 'title' => "{$target->value} added", 'body' => 'Publish the TXT record below to verify ownership.']);

        return redirect()->route('targets.show', $target);
    }

    public function show(Request $request, Asset $target, DnsOwnershipVerifier $dns, ScannerEgress $egress): Response
    {
        $target->load(['latestScan', 'repositories' => fn ($q) => $q->orderBy('full_name')])
            ->loadCount(['repositories', ...self::openCounts()]);

        $filters = FindingFilters::fromRequest($request);
        $findingsBase = Finding::query()->where('asset_id', $target->id);

        $findings = $filters->apply((clone $findingsBase)->with(['asset', 'repository']))
            ->paginate(15, pageName: 'findings_page')
            ->withQueryString();

        $scans = Scan::query()
            ->where('asset_id', $target->id)
            ->with(['asset', 'tasks'])
            ->withCount(Scan::severityCountsForQuery())
            ->latest()
            ->paginate(10, pageName: 'scans_page')
            ->withQueryString();

        return Inertia::render('targets/show', [
            'target' => Present::target($target),
            'verification' => $target->isVerified() ? null : [
                'host' => $target->verificationHost(),
                'token' => $dns->ensureToken($target),
            ],
            'scannerIp' => $egress->address(),
            'findings' => Present::paginate($findings, fn (Finding $f): array => Present::finding($f)),
            'findingCounts' => $filters->statusCounts($findingsBase),
            'filters' => $filters->values,
            'sources' => $this->sources($findingsBase),
            'scans' => Present::paginate($scans, fn (Scan $scan): array => Present::scan($scan)),
            'repositories' => $target->repositories->map(fn (Repository $r): array => [
                'id' => $r->id,
                'full_name' => $r->full_name,
                'default_branch' => $r->default_branch,
                'is_private' => (bool) $r->is_private,
                'last_scanned_at' => Present::date($r->last_scanned_at),
            ])->all(),
            'allRepositories' => Repository::query()->orderBy('full_name')->get(['id', 'full_name'])
                ->map(fn (Repository $r): array => ['id' => $r->id, 'name' => $r->full_name])->all(),
            'profiles' => Present::profiles(),
            'mcp' => Present::mcp($target, $request->user()),
            'tab' => in_array($request->query('tab'), ['findings', 'scans', 'repositories', 'mcp'], true) ? $request->query('tab') : 'findings',
        ]);
    }

    public function update(Request $request, Asset $target, DnsOwnershipVerifier $dns): RedirectResponse
    {
        $data = $this->validateTarget($request, $target);

        if (array_key_exists('value', $data) && $data['value'] !== $target->value) {
            if ($target->isVerified()) {
                throw ValidationException::withMessages(['value' => 'The domain is locked after DNS verification. Add a new target to scan another domain.']);
            }

            $target->value = $data['value'];
        }

        $target->authorization_note = $data['authorization_note'] ?? null;
        $target->save();

        if ($target->wasChanged('value')) {
            $dns->issueToken($target);
            Inertia::flash('toast', ['type' => 'warning', 'title' => 'Verification reset', 'body' => 'The domain changed: publish the new TXT record and verify again.']);
        } else {
            Inertia::flash('toast', ['type' => 'success', 'title' => 'Target saved']);
        }

        return back();
    }

    public function destroy(Asset $target): RedirectResponse
    {
        $name = $target->value;
        $target->delete();

        Inertia::flash('toast', ['type' => 'success', 'title' => "{$name} deleted"]);

        return redirect()->route('targets.index');
    }

    public function verify(Asset $target, DnsOwnershipVerifier $dns): RedirectResponse
    {
        if ($target->isVerified()) {
            return back();
        }

        try {
            $dns->verify($target);
        } catch (Throwable $e) {
            Inertia::flash('toast', ['type' => 'warning', 'title' => 'TXT record not found yet', 'body' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => "{$target->value} verified", 'body' => 'Ownership confirmed. You can start scanning this target.']);

        return back();
    }

    public function regenerateToken(Asset $target, DnsOwnershipVerifier $dns): RedirectResponse
    {
        if (! $target->isVerified()) {
            $dns->issueToken($target);
            Inertia::flash('toast', ['type' => 'success', 'title' => 'New token issued', 'body' => 'Update your TXT record with the new value.']);
        }

        return back();
    }

    public function toggleStatus(Asset $target): RedirectResponse
    {
        $target->update(['status' => $target->isActive() ? AssetStatus::Paused : AssetStatus::Active]);

        Inertia::flash('toast', ['type' => 'success', 'title' => $target->isActive() ? 'Target resumed' : 'Target paused']);

        return back();
    }

    public function syncRepositories(Request $request, Asset $target): RedirectResponse
    {
        $data = $request->validate([
            'repository_ids' => ['present', 'array', 'max:50'],
            'repository_ids.*' => ['uuid', 'exists:repositories,id'],
        ]);

        $target->repositories()->sync($data['repository_ids']);

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Linked repositories saved']);

        return back();
    }

    public function scan(Request $request, Asset $target, ScanDispatcher $dispatcher): RedirectResponse
    {
        $data = $request->validate([
            'profile' => ['required', Rule::enum(ScanProfile::class)->except([ScanProfile::Pentest])],
            'include_repositories' => ['sometimes', 'boolean'],
        ]);

        try {
            $result = $dispatcher->createScan(
                $target,
                ScanProfile::from($data['profile']),
                $request->user(),
                includeLinkedRepos: $request->boolean('include_repositories'),
            );
        } catch (Throwable $e) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'Cannot start scan', 'body' => $e->getMessage()]);

            return back();
        }

        $scan = $result['scan'];
        $queued = $scan->tasks->whereIn('status', [ScanTaskStatus::Queued, ScanTaskStatus::Pending])->count();
        $repos = count($result['linked_repo_scans']);

        Inertia::flash('toast', [
            'type' => 'success',
            'title' => "Scan of {$target->value} started",
            'body' => $repos > 0 ? "{$queued} tasks queued, plus {$repos} linked repository scan(s)." : "{$queued} tasks queued. Make sure a queue worker is running.",
        ]);

        return redirect()->route('scans.show', $scan);
    }

    /**
     * @return array<string, \Closure>
     */
    public static function openCounts(): array
    {
        return [
            'findings as high_findings_count' => fn ($q) => $q->issues()->open()->where('severity', FindingSeverity::High),
            'findings as medium_findings_count' => fn ($q) => $q->issues()->open()->where('severity', FindingSeverity::Medium),
            'findings as low_findings_count' => fn ($q) => $q->issues()->open()->where('severity', FindingSeverity::Low),
        ];
    }

    /**
     * @param  Builder<Finding>  $base
     * @return list<string>
     */
    private function sources(Builder $base): array
    {
        return (clone $base)->reorder()->distinct()->orderBy('source')->pluck('source')->filter()->values()->all();
    }

    /**
     * @return array{value?: string, authorization_note?: ?string}
     */
    private function validateTarget(Request $request, ?Asset $target = null): array
    {
        $value = Domains::normalize((string) $request->input('value', $target?->value));

        return validator(
            ['value' => $value, 'authorization_note' => $request->input('authorization_note')],
            [
                'value' => ['required', 'string', 'max:253', 'regex:'.Domains::PATTERN, Rule::unique('assets', 'value')->ignore($target?->id)],
                'authorization_note' => ['nullable', 'string', 'max:1000'],
            ],
            ['value.regex' => Domains::MESSAGE, 'value.unique' => 'This domain is already a target.'],
        )->validate();
    }
}
