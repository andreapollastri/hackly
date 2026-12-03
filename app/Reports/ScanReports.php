<?php

namespace App\Reports;

use App\Enums\FindingSeverity;
use App\Models\Finding;
use App\Models\RepoScan;
use App\Models\Scan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PDF and Markdown reports of one target scan or one repository scan.
 */
class ScanReports
{
    public static function pdf(Scan|RepoScan $scan): StreamedResponse
    {
        $pdf = Pdf::loadView(static::view($scan), static::payload($scan))->setPaper('a4');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            static::filename($scan, 'pdf'),
            ['Content-Type' => 'application/pdf'],
        );
    }

    public static function markdown(Scan|RepoScan $scan): StreamedResponse
    {
        $markdown = view(static::view($scan).'-md', static::payload($scan))->render();

        return response()->streamDownload(
            function () use ($markdown): void {
                echo $markdown;
            },
            static::filename($scan, 'md'),
            ['Content-Type' => 'text/markdown; charset=UTF-8'],
        );
    }

    public static function download(Scan|RepoScan $scan, string $format): StreamedResponse
    {
        return match ($format) {
            'pdf' => static::pdf($scan),
            'markdown', 'md' => static::markdown($scan),
            default => abort(404, 'Format must be pdf or markdown.'),
        };
    }

    /**
     * @return array{scan: Scan|RepoScan, findings: Collection<int, Finding>, summary: array{high: int, medium: int, low: int}, generatedAt: Carbon}
     */
    public static function payload(Scan|RepoScan $scan): array
    {
        $scan->loadMissing([$scan instanceof Scan ? 'asset' : 'repository', 'tasks', 'findings', 'requester']);

        $findings = $scan->findings
            ->filter(fn (Finding $finding): bool => $scan instanceof Scan
                ? $finding->category !== 'scan_diff'
                : $finding->isIssue())
            ->sortByDesc(fn (Finding $finding) => $finding->severity->rank())
            ->values();

        $issues = $findings->filter(fn (Finding $finding): bool => $finding->isIssue());

        return [
            'scan' => $scan,
            'findings' => $findings,
            'summary' => [
                'high' => $issues->filter(fn (Finding $f) => $f->severity === FindingSeverity::High)->count(),
                'medium' => $issues->filter(fn (Finding $f) => $f->severity === FindingSeverity::Medium)->count(),
                'low' => $issues->filter(fn (Finding $f) => $f->severity === FindingSeverity::Low)->count(),
            ],
            'generatedAt' => now(),
        ];
    }

    private static function view(Scan|RepoScan $scan): string
    {
        return $scan instanceof Scan ? 'reports.scan' : 'reports.repo-scan';
    }

    private static function filename(Scan|RepoScan $scan, string $extension): string
    {
        $prefix = $scan instanceof Scan ? 'hackly-scan-' : 'hackly-repo-scan-';

        return $prefix.substr((string) $scan->getKey(), 0, 8).'.'.$extension;
    }
}
