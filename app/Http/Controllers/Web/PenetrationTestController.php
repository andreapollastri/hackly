<?php

namespace App\Http\Controllers\Web;

use App\Domain\Pentest\PentestAuthorizer;
use App\Domain\Pentest\PentestDispatcher;
use App\Domain\Pentest\PentestScope;
use App\Domain\Scanning\Services\ScannerEgress;
use App\Enums\AssetStatus;
use App\Enums\PentestTechnology;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Present;
use App\Models\Asset;
use App\Models\PenetrationTest;
use App\Models\Repository;
use App\Models\Scan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PenetrationTestController extends Controller
{
    public function index(): Response
    {
        $tests = PenetrationTest::query()->with('asset')->latest('updated_at')->paginate(20);

        return Inertia::render('pentests/index', [
            'tests' => Present::paginate($tests, fn (PenetrationTest $test): array => Present::pentest($test)),
            'hasVerifiedTargets' => Asset::query()->whereNotNull('verified_at')->where('status', AssetStatus::Active)->exists(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('pentests/form', [
            'test' => null,
            'defaults' => ['asset_id' => is_string($request->query('target')) ? $request->query('target') : null],
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $repositoryIds = $data['repository_ids'] ?? [];
        unset($data['repository_ids']);

        $test = PenetrationTest::query()->create([...$data, 'created_by' => $request->user()->id]);
        $test->asset?->repositories()->sync($repositoryIds);

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Penetration test saved', 'body' => 'Review the scope, then start it when you are ready.']);

        return redirect()->route('pentests.show', $test);
    }

    public function show(PenetrationTest $pentest, ScannerEgress $egress): Response
    {
        $pentest->load('asset');

        $scans = Scan::query()
            ->where('penetration_test_id', $pentest->id)
            ->with(['asset', 'tasks'])
            ->withCount(Scan::severityCountsForQuery())
            ->latest()
            ->limit(10)
            ->get();

        return Inertia::render('pentests/show', [
            'test' => Present::pentest($pentest, detail: true),
            'scannerIp' => $egress->address(),
            'authorizationMinutes' => (int) config('hackly.pentest.authorization_minutes', 30),
            'cooldownHours' => (int) config('hackly.pentest.cooldown_hours', 6),
            'scans' => $scans->map(fn (Scan $scan): array => Present::scan($scan))->all(),
        ]);
    }

    public function edit(PenetrationTest $pentest): Response
    {
        $pentest->load('asset');

        return Inertia::render('pentests/form', [
            'test' => Present::pentest($pentest, detail: true),
            'defaults' => null,
            ...$this->formOptions($pentest),
        ]);
    }

    public function update(Request $request, PenetrationTest $pentest): RedirectResponse
    {
        $data = $this->validated($request, $pentest);
        $repositoryIds = $data['repository_ids'] ?? [];
        unset($data['repository_ids']);

        $pentest->update($data);
        $pentest->fresh()->asset?->repositories()->sync($repositoryIds);

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Penetration test saved']);

        return redirect()->route('pentests.show', $pentest);
    }

    public function destroy(PenetrationTest $pentest): RedirectResponse
    {
        $pentest->delete();

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Penetration test deleted']);

        return redirect()->route('pentests.index');
    }

    public function issue(PenetrationTest $pentest, PentestAuthorizer $authorizer): RedirectResponse
    {
        try {
            $authorizer->issue($pentest);
        } catch (Throwable $e) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'Cannot request an authorization', 'body' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Publish the new TXT record', 'body' => 'Then confirm it here. Starting the test consumes it.']);

        return back();
    }

    public function check(PenetrationTest $pentest, PentestAuthorizer $authorizer): RedirectResponse
    {
        try {
            $authorizer->check($pentest);
        } catch (Throwable $e) {
            Inertia::flash('toast', ['type' => 'warning', 'title' => 'TXT record not found yet', 'body' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Authorization confirmed', 'body' => 'Start the test within the window: the check is consumed when it starts.']);

        return back();
    }

    public function run(Request $request, PenetrationTest $pentest, PentestDispatcher $dispatcher): RedirectResponse
    {
        try {
            $scan = $dispatcher->start($pentest, $request->user());
        } catch (Throwable $e) {
            Inertia::flash('toast', ['type' => 'error', 'title' => 'Cannot start', 'body' => $e->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Penetration test queued']);

        return redirect()->route('scans.show', $scan);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?PenetrationTest $pentest = null): array
    {
        return [
            'targets' => Asset::query()
                ->whereNotNull('verified_at')
                ->where('status', AssetStatus::Active)
                ->when($pentest, fn ($q) => $q->orWhere('id', $pentest->asset_id))
                ->orderBy('value')
                ->with('repositories:id')
                ->get()
                ->map(fn (Asset $a): array => [
                    'id' => $a->id,
                    'name' => $a->value,
                    'repository_ids' => $a->repositories->pluck('id')->all(),
                ])->all(),
            'repositories' => Repository::query()->orderBy('full_name')->get(['id', 'full_name'])
                ->map(fn (Repository $r): array => ['id' => $r->id, 'name' => $r->full_name])->all(),
            'technologies' => collect(PentestTechnology::cases())
                ->map(fn (PentestTechnology $t): array => ['value' => $t->value, 'label' => $t->getLabel()])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?PenetrationTest $existing = null): array
    {
        $request->merge([
            'login_urls' => array_values(array_filter((array) $request->input('login_urls', []), 'filled')),
            'extra_urls' => array_values(array_filter((array) $request->input('extra_urls', []), 'filled')),
            'ports' => array_values(array_filter((array) $request->input('ports', []), fn ($p) => filled($p))),
        ]);

        $data = $request->validate([
            'asset_id' => ['required', 'uuid', 'exists:assets,id'],
            'label' => ['required', 'string', 'max:120'],
            'technology' => ['required', Rule::enum(PentestTechnology::class)],
            'technology_notes' => ['nullable', 'string', 'max:2000'],
            'swagger_url' => ['nullable', 'string', 'max:500'],
            'login_urls' => ['array', 'max:15'],
            'login_urls.*' => ['string', 'max:500'],
            'extra_urls' => ['array', 'max:15'],
            'extra_urls.*' => ['string', 'max:500'],
            'ports' => ['array', 'max:40'],
            'ports.*' => ['integer', 'between:1,65535'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'authentication_notes' => ['nullable', 'string', 'max:2000'],
            'out_of_scope' => ['nullable', 'string', 'max:2000'],
            'test_username' => ['nullable', 'string', 'max:200'],
            'test_password' => ['nullable', 'string', 'max:200'],
            'repository_ids' => ['array', 'max:20'],
            'repository_ids.*' => ['uuid', 'exists:repositories,id'],
        ], [
            'ports.*.between' => 'Ports go from 1 to 65535.',
            'ports.*.integer' => 'A port is a number.',
        ]);

        $asset = Asset::query()->find($data['asset_id']);
        $unchanged = $existing && $existing->asset_id === $data['asset_id'];

        if (! $asset || (! $unchanged && (! $asset->isVerified() || $asset->status !== AssetStatus::Active))) {
            throw ValidationException::withMessages([
                'asset_id' => 'Choose an active target that has already passed DNS ownership verification.',
            ]);
        }

        if (filled($data['swagger_url'] ?? null) && PentestScope::normalizeUrl((string) $data['swagger_url'], $asset->value) === null) {
            throw ValidationException::withMessages(['swagger_url' => "The URL must stay on {$asset->value}."]);
        }

        foreach (['login_urls', 'extra_urls'] as $field) {
            foreach ($data[$field] ?? [] as $i => $url) {
                if (PentestScope::normalizeUrl((string) $url, $asset->value) === null) {
                    throw ValidationException::withMessages(["{$field}.{$i}" => "{$url} is outside {$asset->value}."]);
                }
            }
        }

        $data['ports'] = array_map('intval', $data['ports'] ?? []);

        if (blank($data['test_password'] ?? null)) {
            unset($data['test_password']);
        }

        return $data;
    }
}
