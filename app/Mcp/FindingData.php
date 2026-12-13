<?php

namespace App\Mcp;

use App\Http\Presenters\Present;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Finding;
use App\Models\RepoScan;
use App\Models\Repository;
use App\Models\Scan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Findings, targets, repositories and scans as an AI client receives them: the same facts as the
 * interface, in a shape a model reads well, with long values cut so one finding cannot fill its
 * context. Secrets found by the scanners are already redacted when they are stored.
 */
final class FindingData
{
    private const MAX_STRING = 2000;

    private const MAX_ITEMS = 60;

    /**
     * A row of a list.
     *
     * @return array<string, mixed>
     */
    public static function row(Finding $finding): array
    {
        $evidence = is_array($finding->evidence) ? $finding->evidence : [];

        return array_filter([
            'id' => $finding->id,
            'severity' => $finding->severity?->value,
            'status' => $finding->status?->value,
            'title' => $finding->title,
            'category' => $finding->category,
            'source' => $finding->source,
            'cve' => $finding->cve,
            'reachability' => $finding->reachability?->value,
            'likely_noise' => $finding->noise_filtered ? true : null,
            'subject' => self::subject($finding),
            'file' => is_scalar($evidence['file'] ?? null) ? (string) $evidence['file'] : null,
            'line' => is_numeric($evidence['line'] ?? null) ? (int) $evidence['line'] : null,
            'package' => is_scalar($evidence['package'] ?? null) ? (string) $evidence['package'] : null,
            'url' => is_scalar($evidence['url'] ?? null) ? (string) $evidence['url'] : null,
            'first_seen' => Present::date($finding->created_at),
            'last_updated' => Present::date($finding->updated_at),
        ], fn ($value) => $value !== null);
    }

    /**
     * Everything about one finding.
     *
     * @return array<string, mixed>
     */
    public static function detail(Finding $finding): array
    {
        $evidence = is_array($finding->evidence) ? $finding->evidence : [];

        return self::row($finding) + array_filter([
            'category_label' => Finding::categoryLabel($finding->category),
            'confidence' => $finding->confidence,
            'description' => self::cut($finding->description),
            'where' => self::where($finding),
            'evidence_lines' => self::cut($finding->evidenceDetailLines()),
            'evidence' => self::cut(array_diff_key($evidence, array_flip(['curl_command']))),
            'false_positive_note' => $finding->false_positive_note,
            'false_positive_noted_at' => Present::date($finding->false_positive_noted_at),
            'false_positive_noted_by' => $finding->false_positive_note ? $finding->falsePositiveAuthor?->name : null,
            'last_seen_in_scan' => match (true) {
                $finding->repo_scan_id !== null => ['kind' => 'repository', 'id' => $finding->repo_scan_id],
                $finding->scan_id !== null => ['kind' => 'target', 'id' => $finding->scan_id],
                default => null,
            },
            'panel_url' => route('findings.show', $finding->id),
        ], fn ($value) => $value !== null && $value !== [] && $value !== '');
    }

    /**
     * Where the fix goes: a file of the repository, a package to upgrade, or the configuration of
     * the server behind a target.
     *
     * @return array<string, mixed>
     */
    public static function where(Finding $finding): array
    {
        $evidence = is_array($finding->evidence) ? $finding->evidence : [];
        $scalar = fn (string $key): ?string => is_scalar($evidence[$key] ?? null) && filled($evidence[$key]) ? (string) $evidence[$key] : null;

        if ($finding->isRepositoryFinding()) {
            return array_filter([
                'kind' => 'code',
                'repository' => $finding->repository?->full_name,
                'file' => $scalar('file'),
                'line' => is_numeric($evidence['line'] ?? null) ? (int) $evidence['line'] : null,
                'rule' => $scalar('rule_id'),
                'package' => $scalar('package'),
                'installed_version' => $scalar('package_version'),
                'fixed_in' => $scalar('fixed_version'),
                'latest' => $scalar('latest'),
                'replacement' => $scalar('replacement'),
                'scanned_commit' => $scalar('commit_sha'),
            ], fn ($value) => $value !== null);
        }

        return array_filter([
            'kind' => 'live',
            'target' => $finding->asset?->value,
            'host' => $scalar('host'),
            'url' => $scalar('url') ?? $scalar('matched_at'),
            'port' => $scalar('port'),
            'service' => $scalar('service'),
            'product' => $scalar('product'),
            'version' => $scalar('version'),
            'suggested_solution' => self::cut($scalar('solution')),
        ], fn ($value) => $value !== null);
    }

    /**
     * @return array{kind: string, id: ?string, name: string}
     */
    public static function subject(Finding $finding): array
    {
        $isRepository = $finding->isRepositoryFinding();

        return [
            'kind' => $isRepository ? 'repository' : 'target',
            'id' => $isRepository ? $finding->repository_id : $finding->asset_id,
            'name' => $finding->subjectName(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function target(Asset $target): array
    {
        return [
            'kind' => 'target',
            'id' => $target->id,
            'domain' => $target->value,
            'verified' => $target->isVerified(),
            'status' => $target->status?->value,
            'open_findings' => isset($target->high_findings_count) ? Present::openCounts($target) : null,
            'last_scan' => self::lastScan($target->relationLoaded('latestScan') ? $target->latestScan : null),
            'repositories' => $target->relationLoaded('repositories') ? $target->repositories->map(fn (Repository $r): array => ['id' => $r->id, 'full_name' => $r->full_name])->all() : null,
            'mcp_url' => route('mcp.target', $target->id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function repository(Repository $repository): array
    {
        return [
            'kind' => 'repository',
            'id' => $repository->id,
            'full_name' => $repository->full_name,
            'default_branch' => $repository->default_branch,
            'language' => $repository->language(),
            'private' => (bool) $repository->is_private,
            'status' => $repository->status,
            'open_findings' => isset($repository->high_findings_count) ? Present::openCounts($repository) : null,
            'last_scan' => self::lastScan($repository->relationLoaded('latestScan') ? $repository->latestScan : null),
            'last_scanned_commit' => $repository->last_commit_sha,
            'targets' => $repository->relationLoaded('assets') ? $repository->assets->map(fn (Asset $a): array => ['id' => $a->id, 'domain' => $a->value])->all() : null,
            'mcp_url' => route('mcp.repository', $repository->id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function scan(Scan|RepoScan $scan): array
    {
        $isRepository = $scan instanceof RepoScan;

        return array_filter([
            'id' => $scan->id,
            'kind' => $isRepository ? 'repository' : 'target',
            'subject' => $isRepository ? $scan->repository?->full_name : $scan->asset?->value,
            'profile' => $scan->profile?->value,
            'status' => $scan->status?->value,
            'progress_percent' => $scan->progressPercent(),
            'findings' => $scan->findingsSeveritySummary(),
            'commit' => $isRepository ? $scan->commit_sha : null,
            'error' => $scan->error_message,
            'started_at' => Present::date($scan->started_at),
            'finished_at' => Present::date($scan->finished_at),
            'created_at' => Present::date($scan->created_at),
        ], fn ($value) => $value !== null);
    }

    /**
     * What people did to findings, from the audit log: who, when, from which status to which,
     * and the note (always there for a false positive and for a change made from an AI client).
     *
     * @param  Collection<int, AuditLog>  $entries
     * @return list<array<string, mixed>>
     */
    public static function changes(Collection $entries): array
    {
        return $entries->map(fn (AuditLog $entry): array => array_filter([
            'finding_id' => $entry->subject_id,
            'finding' => $entry->subject_label,
            'from' => $entry->properties['old']['status'] ?? null,
            'to' => $entry->properties['attributes']['status'] ?? null,
            'note' => self::cut($entry->properties['note'] ?? $entry->properties['attributes']['false_positive_note'] ?? null),
            'by' => $entry->actor_label,
            'via' => $entry->properties['via'] ?? null,
            'at' => Present::date($entry->created_at),
        ], fn ($value) => $value !== null))->values()->all();
    }

    /**
     * The entries of the audit log that are changes of status of these findings, newest first.
     *
     * @param  list<string>|null  $findingIds  null for every finding
     * @return Builder<AuditLog>
     */
    public static function changeLog(?array $findingIds): Builder
    {
        return AuditLog::query()
            ->where('log', AuditLog::ACTIONS)
            ->where('event', 'findings.updated')
            ->where('subject_type', Finding::class)
            ->whereNotNull('properties->attributes->status')
            ->when($findingIds !== null, fn (Builder $query) => $query->whereIn('subject_id', $findingIds))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Long strings cut and long lists shortened, at any depth.
     */
    public static function cut(mixed $value, int $depth = 0): mixed
    {
        if (is_string($value)) {
            return mb_strlen($value) > self::MAX_STRING
                ? mb_substr($value, 0, self::MAX_STRING).'… ['.(mb_strlen($value) - self::MAX_STRING).' more characters]'
                : $value;
        }

        if (! is_array($value)) {
            return $value;
        }

        if ($depth >= 6) {
            return '[nested data left out]';
        }

        $cut = [];
        foreach (array_slice($value, 0, self::MAX_ITEMS, true) as $key => $item) {
            $cut[$key] = self::cut($item, $depth + 1);
        }

        if (count($value) > self::MAX_ITEMS) {
            $cut['…'] = (count($value) - self::MAX_ITEMS).' more left out';
        }

        return $cut;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function lastScan(Scan|RepoScan|null $scan): ?array
    {
        return $scan ? [
            'id' => $scan->id,
            'status' => $scan->status?->value,
            'at' => Present::date($scan->finished_at ?? $scan->created_at),
        ] : null;
    }
}
