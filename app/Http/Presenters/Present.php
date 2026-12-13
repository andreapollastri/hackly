<?php

namespace App\Http\Presenters;

use App\Domain\Findings\FindingBrief;
use App\Enums\FindingSeverity;
use App\Enums\Reachability;
use App\Enums\ScanProfile;
use App\Enums\ScanTaskStatus;
use App\Models\Asset;
use App\Models\Finding;
use App\Models\GithubCredential;
use App\Models\PenetrationTest;
use App\Models\RepoScan;
use App\Models\RepoScanTask;
use App\Models\Repository;
use App\Models\Scan;
use App\Models\ScanTask;
use App\Models\User;
use App\Support\ApiTokenAbilities;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Plain arrays for the Inertia pages. Dates are ISO 8601; the browser formats them.
 */
class Present
{
    public static function date(?CarbonInterface $date): ?string
    {
        return $date?->toIso8601String();
    }

    /**
     * @template T
     *
     * @param  LengthAwarePaginator<int, T>  $paginator
     * @param  callable(T): array<string, mixed>  $map
     * @return array{data: list<array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public static function paginate(LengthAwarePaginator $paginator, callable $map): array
    {
        return [
            'data' => array_values(array_map($map, $paginator->items())),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }

    /**
     * @return array{high: int, medium: int, low: int}
     */
    public static function openCounts(object $model): array
    {
        return [
            'high' => (int) ($model->high_findings_count ?? 0),
            'medium' => (int) ($model->medium_findings_count ?? 0),
            'low' => (int) ($model->low_findings_count ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function target(Asset $asset): array
    {
        $latest = $asset->relationLoaded('latestScan') ? $asset->latestScan : null;

        return [
            'id' => $asset->id,
            'value' => $asset->value,
            'verified' => $asset->isVerified(),
            'verified_at' => self::date($asset->verified_at),
            'status' => $asset->status?->value,
            'authorization_note' => $asset->authorization_note,
            'repositories_count' => (int) ($asset->repositories_count ?? 0),
            'open' => isset($asset->high_findings_count) ? self::openCounts($asset) : null,
            'scanned' => $latest !== null,
            'last_scan' => $latest ? [
                'id' => $latest->id,
                'status' => $latest->status?->value,
                'created_at' => self::date($latest->created_at),
            ] : null,
            'created_at' => self::date($asset->created_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function repository(Repository $repository): array
    {
        $latest = $repository->relationLoaded('latestScan') ? $repository->latestScan : null;

        return [
            'id' => $repository->id,
            'full_name' => $repository->full_name,
            'description' => $repository->description(),
            'language' => $repository->language(),
            'is_private' => (bool) $repository->is_private,
            'default_branch' => $repository->default_branch,
            'html_url' => $repository->html_url ?: 'https://github.com/'.$repository->full_name,
            'status' => $repository->status,
            'credential' => $repository->relationLoaded('credential') && $repository->credential ? [
                'id' => $repository->credential->id,
                'name' => $repository->credential->name,
                'hint' => $repository->credential->token_hint,
            ] : null,
            'last_scanned_at' => self::date($repository->last_scanned_at),
            'last_commit_sha' => $repository->last_commit_sha,
            'targets_count' => (int) ($repository->assets_count ?? 0),
            'open' => isset($repository->high_findings_count) ? self::openCounts($repository) : null,
            'scanned' => $latest !== null || $repository->last_scanned_at !== null,
            'last_scan' => $latest ? [
                'id' => $latest->id,
                'status' => $latest->status?->value,
                'created_at' => self::date($latest->created_at),
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function scan(Scan|RepoScan $scan, bool $withTasks = false): array
    {
        $isRepo = $scan instanceof RepoScan;
        $profile = $scan->profile ?? ScanProfile::Standard;
        $subject = $isRepo ? $scan->repository : $scan->asset;

        $data = [
            'id' => $scan->id,
            'kind' => $isRepo ? 'repository' : 'target',
            'subject' => [
                'id' => $subject?->id,
                'name' => $scan->subjectName(),
            ],
            'status' => $scan->status->value,
            'profile' => $profile->value,
            'profile_label' => $profile->getLabel(),
            'progress' => $scan->progressPercent(),
            'finished_tasks' => $scan->finishedTasksCount(),
            'total_tasks' => $scan->totalTasksCount(),
            'summary' => $scan->findingsSeveritySummary(),
            'active' => $scan->isActive(),
            'can_cancel' => $scan->canBeCancelled(),
            'can_rerun' => ! $scan->isActive() && $profile !== ScanProfile::Pentest && $subject !== null,
            'duration' => $scan->durationForHumans(),
            'error_message' => $scan->error_message,
            'commit_sha' => $isRepo ? $scan->commit_sha : null,
            'requester' => $scan->relationLoaded('requester') ? $scan->requester?->name : null,
            'penetration_test_id' => $isRepo ? null : $scan->penetration_test_id,
            'created_at' => self::date($scan->created_at),
            'started_at' => self::date($scan->started_at),
            'finished_at' => self::date($scan->finished_at),
        ];

        if ($withTasks) {
            $tasks = $scan->tasks->sortBy('sort_order')->values();
            $data['tasks'] = $tasks->map(fn (ScanTask|RepoScanTask $task): array => self::task($task))->all();
            $data['waiting_for_worker'] = $scan->isActive()
                && $tasks->isNotEmpty()
                && $tasks->every(fn ($task): bool => in_array($task->status, [ScanTaskStatus::Pending, ScanTaskStatus::Queued], true))
                && ($scan->created_at?->lt(now()->subMinutes(2)) ?? false);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public static function task(ScanTask|RepoScanTask $task): array
    {
        return [
            'id' => $task->id,
            'type' => $task->type->value,
            'label' => $task->type->getLabel(),
            'tool' => $task->type->toolName(),
            'description' => $task->type->getDescription(),
            'icon' => $task->type->icon(),
            'status' => $task->status->value,
            'error_message' => $task->status === ScanTaskStatus::Completed ? null : $task->error_message,
            'findings_count' => isset($task->meta['findings_count']) ? (int) $task->meta['findings_count'] : null,
            'scheduled_at' => self::date($task->scheduled_at),
            'started_at' => self::date($task->started_at),
            'finished_at' => self::date($task->finished_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function finding(Finding $finding, bool $detail = false): array
    {
        $isRepo = $finding->isRepositoryFinding();

        $data = [
            'id' => $finding->id,
            'severity' => $finding->severity->value,
            'title' => $finding->title,
            'description' => $detail ? $finding->description : Str::limit((string) $finding->description, 160),
            'status' => $finding->status->value,
            'source' => $finding->source,
            'category' => $finding->category,
            'category_label' => Finding::categoryLabel($finding->category),
            'cve' => $finding->cve,
            'reachability' => $finding->reachability instanceof Reachability ? $finding->reachability->value : null,
            'is_issue' => $finding->isIssue(),
            'subject' => [
                'kind' => $isRepo ? 'repository' : 'target',
                'id' => $isRepo ? $finding->repository_id : $finding->asset_id,
                'name' => $finding->subjectName(),
            ],
            'false_positive_note' => $finding->false_positive_note,
            'published' => $finding->isPublished(),
            'created_at' => self::date($finding->created_at),
            'updated_at' => self::date($finding->updated_at),
        ];

        if (! $detail) {
            return $data;
        }

        $lines = $finding->evidenceDetailLines();
        $evidence = is_array($finding->evidence) ? $finding->evidence : [];

        return $data + [
            'confidence' => $finding->confidence,
            'noise_filtered' => (bool) $finding->noise_filtered,
            'evidence' => $lines !== [] ? implode("\n", $lines) : ($evidence !== [] ? json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null),
            'curl_command' => is_string($evidence['curl_command'] ?? null) ? $evidence['curl_command'] : null,
            'scan' => match (true) {
                $finding->scan_id !== null => ['kind' => 'target', 'id' => $finding->scan_id],
                $finding->repo_scan_id !== null => ['kind' => 'repository', 'id' => $finding->repo_scan_id],
                default => null,
            },
            'public_url' => $finding->publicUrl(),
            'false_positive_noted_at' => self::date($finding->false_positive_noted_at),
            'false_positive_noted_by' => $finding->falsePositiveAuthor?->name,
            'markdown' => FindingBrief::markdown($finding),
            'prompt' => FindingBrief::prompt($finding),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function credential(GithubCredential $credential): array
    {
        return [
            'id' => $credential->id,
            'name' => $credential->name,
            'hint' => $credential->token_hint,
            'status' => $credential->validation_status ?: 'unknown',
            'login' => $credential->meta['login'] ?? null,
            'scopes' => $credential->meta['scopes'] ?? [],
            'last_validated_at' => self::date($credential->last_validated_at),
            'repositories_count' => (int) ($credential->repositories_count ?? 0),
            'created_at' => self::date($credential->created_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function pentest(PenetrationTest $pentest, bool $detail = false): array
    {
        $data = [
            'id' => $pentest->id,
            'label' => $pentest->label,
            'target' => $pentest->asset ? ['id' => $pentest->asset->id, 'value' => $pentest->asset->value] : null,
            'technology' => $pentest->technology?->value,
            'technology_label' => $pentest->technology?->getLabel(),
            'authorization' => $pentest->authorizationLabel(),
            'standing' => $pentest->usesStandingAuthorization(),
            'ready' => $pentest->isAuthorizationReady(),
            'last_scan' => ($last = $pentest->scans()->first()) ? self::scan($last) : null,
            'updated_at' => self::date($pentest->updated_at),
            'created_at' => self::date($pentest->created_at),
        ];

        if (! $detail) {
            return $data;
        }

        return $data + [
            'technology_notes' => $pentest->technology_notes,
            'swagger_url' => $pentest->swagger_url,
            'login_urls' => array_values($pentest->login_urls ?? []),
            'extra_urls' => array_values($pentest->extra_urls ?? []),
            'ports' => array_values($pentest->ports ?? []),
            'notes' => $pentest->notes,
            'authentication_notes' => $pentest->authentication_notes,
            'out_of_scope' => $pentest->out_of_scope,
            'test_username' => $pentest->test_username,
            'has_test_password' => filled($pentest->getRawOriginal('test_password')),
            'authorization_token' => $pentest->usesStandingAuthorization() ? null : $pentest->authorization_token,
            'authorization_checkable' => ! $pentest->usesStandingAuthorization() && filled($pentest->authorization_token) && $pentest->authorization_consumed_at === null,
            'repositories' => $pentest->asset?->repositories()->orderBy('full_name')->get(['repositories.id', 'full_name'])
                ->map(fn (Repository $r): array => ['id' => $r->id, 'full_name' => $r->full_name])->all() ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function user(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'initials' => $user->initials(),
            'two_factor' => $user->hasTwoFactor(),
            'created_at' => self::date($user->created_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function token(PersonalAccessToken $token): array
    {
        $subject = ApiTokenAbilities::subject($token->abilities ?? []);

        return [
            'id' => $token->id,
            'name' => $token->name,
            'abilities' => ApiTokenAbilities::label($token->abilities ?? []),
            'subject' => match ($subject['kind'] ?? null) {
                ApiTokenAbilities::REPOSITORY => Repository::query()->whereKey($subject['id'])->value('full_name') ?? 'a deleted repository',
                ApiTokenAbilities::TARGET => Asset::query()->whereKey($subject['id'])->value('value') ?? 'a deleted target',
                default => null,
            },
            'last_used_at' => self::date($token->last_used_at),
            'created_at' => self::date($token->created_at),
        ];
    }

    /**
     * The MCP server of one application, for the MCP tab of its repository or target: the
     * address bound to it, the address of the workspace, and the person's tokens limited to it.
     *
     * @return array<string, mixed>|null null when the MCP server is switched off
     */
    public static function mcp(Repository|Asset $subject, User $user): ?array
    {
        if (! config('hackly.mcp.enabled', true)) {
            return null;
        }

        $kind = $subject instanceof Repository ? ApiTokenAbilities::REPOSITORY : ApiTokenAbilities::TARGET;

        return [
            'kind' => $kind,
            'id' => $subject->id,
            'name' => $subject instanceof Repository ? $subject->full_name : $subject->value,
            'endpoint' => $subject instanceof Repository ? route('mcp.repository', $subject->id) : route('mcp.target', $subject->id),
            'workspace_endpoint' => route('mcp'),
            'linked' => $subject instanceof Repository
                ? $subject->assets()->orderBy('value')->pluck('value')->all()
                : $subject->repositories()->orderBy('full_name')->pluck('full_name')->all(),
            'scans' => (bool) config('hackly.mcp.scans', true),
            'tokens' => $user->tokens()->latest()->get()
                ->filter(fn (PersonalAccessToken $token): bool => ApiTokenAbilities::subject($token->abilities ?? []) === ['kind' => $kind, 'id' => $subject->id])
                ->map(fn (PersonalAccessToken $token): array => [
                    'id' => $token->id,
                    'name' => $token->name,
                    'last_used_at' => self::date($token->last_used_at),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Hackly's own notifications, and the ones Hackly 1.x stored for its Filament panel.
     *
     * @return array<string, mixed>
     */
    public static function notification(DatabaseNotification $notification): array
    {
        $data = (array) $notification->data;
        $action = collect($data['actions'] ?? [])->first(fn ($a): bool => is_array($a) && filled($a['url'] ?? null));
        $tone = $data['tone'] ?? match ($data['iconColor'] ?? $data['status'] ?? null) {
            'danger' => 'danger',
            'success' => 'success',
            'warning' => 'warning',
            default => 'info',
        };

        return [
            'id' => $notification->id,
            'title' => (string) ($data['title'] ?? 'Notification'),
            'body' => isset($data['body']) ? strip_tags((string) $data['body']) : null,
            'tone' => $tone,
            'url' => $data['url'] ?? ($action['url'] ?? null),
            'action' => $data['action'] ?? ($action['label'] ?? null),
            'read' => $notification->read_at !== null,
            'created_at' => self::date($notification->created_at),
        ];
    }

    /**
     * @return array{value: string, label: string, description: string, repository_description: string}
     */
    public static function profile(ScanProfile $profile): array
    {
        return [
            'value' => $profile->value,
            'label' => $profile->getLabel(),
            'description' => $profile->getDescription(),
            'repository_description' => $profile->repositoryDescription(),
        ];
    }

    /**
     * @return list<array{value: string, label: string, description: string, repository_description: string}>
     */
    public static function profiles(): array
    {
        return collect(ScanProfile::cases())
            ->reject(fn (ScanProfile $profile): bool => $profile === ScanProfile::Pentest)
            ->map(fn (ScanProfile $profile): array => self::profile($profile))
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function severities(): array
    {
        return array_map(fn (FindingSeverity $s): string => $s->value, FindingSeverity::cases());
    }
}
