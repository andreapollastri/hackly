<?php

namespace App\Http\Controllers\Web;

use App\Enums\FindingStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Present;
use App\Http\Queries\FindingFilters;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FindingController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = FindingFilters::fromRequest($request);
        $perPage = in_array($request->integer('per_page'), [10, 25, 50, 100], true) ? $request->integer('per_page') : 25;

        $findings = $filters->apply(Finding::query()->with(['asset', 'repository']))
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('findings/index', [
            'findings' => Present::paginate($findings, fn (Finding $f): array => Present::finding($f)),
            'counts' => $filters->statusCounts(Finding::query()),
            'filters' => $filters->values + ['per_page' => $perPage],
            'options' => [
                'sources' => Finding::query()->reorder()->distinct()->orderBy('source')->pluck('source')->filter()->values()->all(),
                'targets' => Asset::query()->orderBy('value')->get(['id', 'value'])->map(fn (Asset $a): array => ['id' => $a->id, 'name' => $a->value])->all(),
                'repositories' => Repository::query()->orderBy('full_name')->get(['id', 'full_name'])->map(fn (Repository $r): array => ['id' => $r->id, 'name' => $r->full_name])->all(),
            ],
        ]);
    }

    /**
     * The finding page; with Accept: application/json, its detail for the side panel of a list.
     */
    public function show(Request $request, Finding $finding): Response|JsonResponse
    {
        $finding->load(['asset', 'repository', 'falsePositiveAuthor']);

        if ($request->wantsJson()) {
            return response()->json(['data' => Present::finding($finding, detail: true)]);
        }

        return Inertia::render('findings/show', [
            'finding' => Present::finding($finding, detail: true),
        ]);
    }

    public function triage(Request $request, Finding $finding): RedirectResponse
    {
        $data = $this->validateTriage($request);

        try {
            $finding->applyTriage(FindingStatus::from($data['status']), $data['note'] ?? null, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['note' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Finding '.$this->done($data['status'])]);

        return back();
    }

    public function bulkTriage(Request $request): RedirectResponse
    {
        $data = $this->validateTriage($request) + $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['uuid'],
        ]);

        $status = FindingStatus::from($data['status']);
        $findings = Finding::query()->whereKey($request->input('ids'))->get();

        try {
            $findings->each(fn (Finding $finding) => $finding->applyTriage($status, $data['note'] ?? null, $request->user()->id));
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['note' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'title' => $findings->count().' '.str('finding')->plural($findings->count()).' '.$this->done($data['status'])]);

        return back();
    }

    public function share(Request $request, Finding $finding): RedirectResponse
    {
        $finding->publish($request->user()->id);

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Public link created', 'body' => 'Anyone with the address can read this finding.']);
        Inertia::flash('copy', (string) $finding->publicUrl());

        return back();
    }

    public function unshare(Finding $finding): RedirectResponse
    {
        $finding->unpublish();

        Inertia::flash('toast', ['type' => 'success', 'title' => 'Public link removed', 'body' => 'The previous address no longer opens this finding.']);

        return back();
    }

    /**
     * The findings of the current view as CSV, for a spreadsheet or a ticket import.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = FindingFilters::fromRequest($request);
        $query = $filters->apply(Finding::query()->with(['asset', 'repository']));

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'severity', 'status', 'title', 'subject', 'source', 'category', 'cve', 'reachability', 'first_seen', 'updated', 'false_positive_note'], escape: '\\');

            $query->chunk(500, function ($findings) use ($out): void {
                foreach ($findings as $finding) {
                    fputcsv($out, array_map([$this, 'csvSafe'], [
                        $finding->id,
                        $finding->severity->value,
                        $finding->status->value,
                        $finding->title,
                        $finding->subjectName(),
                        $finding->source,
                        $finding->category,
                        $finding->cve,
                        $finding->reachability?->value,
                        $finding->created_at?->toIso8601String(),
                        $finding->updated_at?->toIso8601String(),
                        $finding->false_positive_note,
                    ]), escape: '\\');
                }
            });

            fclose($out);
        }, 'hackly-findings-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Scanner output ends up in spreadsheets: neutralise cells a spreadsheet would run as a formula.
     */
    public function csvSafe(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /**
     * @return array{status: string, note?: ?string}
     */
    private function validateTriage(Request $request): array
    {
        return $request->validate([
            'status' => ['required', Rule::enum(FindingStatus::class)],
            'note' => [
                Rule::requiredIf(fn (): bool => $request->input('status') === FindingStatus::FalsePositive->value),
                'nullable', 'string', 'min:'.Finding::FALSE_POSITIVE_NOTE_MIN, 'max:'.Finding::FALSE_POSITIVE_NOTE_MAX,
            ],
        ], [
            'note.required' => 'Explain why this is not a real issue.',
            'note.min' => 'Write at least '.Finding::FALSE_POSITIVE_NOTE_MIN.' characters.',
        ]);
    }

    private function done(string $status): string
    {
        return match ($status) {
            'ack' => 'acknowledged',
            'fixed' => 'marked as fixed',
            'false_positive' => 'marked as false positive',
            default => 'reopened',
        };
    }
}
