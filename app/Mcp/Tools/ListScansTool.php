<?php

namespace App\Mcp\Tools;

use App\Enums\ScanStatus;
use App\Mcp\FindingData;
use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnSubject;
use App\Models\RepoScan;
use App\Models\Scan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-scans')]
#[Title('List scans')]
#[Description('The scans of targets and repositories, newest first: profile, status and progress, what each one found by severity, the commit a repository scan read, and the error when one failed. Use it to see whether a scan is running, when the last one finished, and whether the scan after a fix has completed.')]
#[IsReadOnly]
class ListScansTool extends Tool
{
    use WorksOnSubject;

    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::enum(ScanStatus::class)],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $only = $scope->narrow($request->get('subject'));
        $limit = (int) ($data['limit'] ?? 15);
        $status = $data['status'] ?? null;

        $scans = $scope->scans($only)->with(['asset:id,value', 'tasks'])->when($status, fn ($q) => $q->where('status', $status))->latest('created_at')->limit($limit)->get()
            ->concat($scope->repoScans($only)->with(['repository:id,full_name', 'tasks'])->when($status, fn ($q) => $q->where('status', $status))->latest('created_at')->limit($limit)->get())
            ->sortByDesc('created_at')
            ->take($limit)
            ->values();

        return Response::structured([
            'subject' => $scope->describe($only),
            'running' => $scope->scans($only)->whereIn('status', ScanStatus::active())->count() + $scope->repoScans($only)->whereIn('status', ScanStatus::active())->count(),
            'scans' => $scans->map(fn (Scan|RepoScan $scan): array => FindingData::scan($scan))->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->subjectProperty($schema, 'Only the scans of this target or repository: its id from list-subjects, its domain, or its owner/name.') + [
            'status' => $schema->string()->enum(array_column(ScanStatus::cases(), 'value'))->description('Only the scans in this status: pending, running, completed, failed or cancelled.'),
            'limit' => $schema->integer()->min(1)->max(50)->default(15)->description('How many scans, 50 at most.'),
        ];
    }
}
