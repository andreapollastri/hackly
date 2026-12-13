<?php

namespace App\Mcp\Tools;

use App\Enums\FindingSeverity;
use App\Enums\FindingStatus;
use App\Enums\Reachability;
use App\Enums\ScanStatus;
use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnSubject;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('security-posture')]
#[Title('Security posture')]
#[Description('Where things stand: findings by status and severity, where the open ones come from (scanner and category), how many are reachable from the code, the scans running and the last one completed, and whether the picture is stale. Use it to answer questions about the state of an application or of the workspace, and to decide what to fix first.')]
#[IsReadOnly]
class SecurityPostureTool extends Tool
{
    use WorksOnSubject;

    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $only = $scope->narrow($request->get('subject'));
        $findings = fn () => $scope->findings($only)->reorder();

        $counts = $findings()
            ->toBase()
            ->selectRaw('status, severity, count(*) as aggregate')
            ->groupBy('status', 'severity')
            ->get();

        $byStatus = [];
        foreach (FindingStatus::cases() as $status) {
            foreach ([FindingSeverity::High, FindingSeverity::Medium, FindingSeverity::Low] as $severity) {
                $byStatus[$status->value][$severity->value] = (int) $counts
                    ->where('status', $status->value)
                    ->where('severity', $severity->value)
                    ->sum('aggregate');
            }
        }

        $open = fn () => $findings()->where('status', FindingStatus::Open);
        $group = fn (string $column): array => $open()
            ->toBase()
            ->selectRaw("{$column} as name, count(*) as aggregate")
            ->groupBy($column)
            ->orderByDesc('aggregate')
            ->limit(15)
            ->get()
            ->mapWithKeys(fn ($row): array => [(string) ($row->name ?? 'other') => (int) $row->aggregate])
            ->all();

        $last = collect([
            $scope->scans($only)->where('status', ScanStatus::Completed)->max('finished_at'),
            $scope->repoScans($only)->where('status', ScanStatus::Completed)->max('finished_at'),
        ])->filter()->map(fn ($at) => Carbon::parse($at))->sort()->last();

        return Response::structured([
            'subject' => $scope->describe($only),
            'findings' => $byStatus,
            'open' => [
                'total' => array_sum($byStatus[FindingStatus::Open->value]),
                'by_scanner' => $group('source'),
                'by_category' => $group('category'),
                'reachable_from_code' => $open()->where('reachability', Reachability::Reachable)->count(),
                'likely_noise' => $open()->where('noise_filtered', true)->count(),
            ],
            'scans' => [
                'running' => $scope->scans($only)->whereIn('status', ScanStatus::active())->count()
                    + $scope->repoScans($only)->whereIn('status', ScanStatus::active())->count(),
                'last_completed_at' => $last?->toIso8601String(),
                'stale' => $last === null || $last->lt(now()->subDays(30)),
            ],
            'statuses' => [
                'open' => 'Reported and not dealt with',
                'ack' => 'Acknowledged: known and accepted for now. Survives the next scan',
                'fixed' => 'Fixed. Reopens by itself if a scan finds it again',
                'false_positive' => 'Dismissed with a note. Survives the next scan',
            ],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->subjectProperty($schema);
    }
}
