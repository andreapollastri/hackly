<?php

namespace App\Mcp\Tools;

use App\Enums\FindingStatus;
use App\Http\Queries\FindingFilters;
use App\Mcp\FindingData;
use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnSubject;
use App\Models\Finding;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-findings')]
#[Title('List findings')]
#[Description('The findings of the scans, the most severe first. By default the unresolved ones (open and acknowledged) without the ones the noise filter set aside. Filter by status, severity, scanner, category, reachability or text (title, CVE, scanner, domain, repository). Rows of a repository carry the file and line or the package; rows of a target the address. Every row has the id to pass to get-finding, prepare-fix and update-finding-status.')]
#[IsReadOnly]
class ListFindingsTool extends Tool
{
    use WorksOnSubject;

    private const STATUSES = ['unresolved', 'open', 'ack', 'fixed', 'false_positive', 'all'];

    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $data = $request->validate([
            'status' => ['nullable', 'string', 'in:'.implode(',', self::STATUSES)],
            'severity' => ['nullable', 'string', 'in:high,medium,low'],
            'source' => ['nullable', 'string', 'max:60'],
            'category' => ['nullable', 'string', 'max:60'],
            'reachability' => ['nullable', 'string', 'in:reachable,unreachable,unknown'],
            'search' => ['nullable', 'string', 'max:120'],
            'include_noise' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $only = $scope->narrow($request->get('subject'));
        $status = $data['status'] ?? 'unresolved';

        $filters = new FindingFilters([
            'status' => in_array($status, ['unresolved', 'all'], true) ? 'all' : $status,
            'severity' => array_filter([$data['severity'] ?? null]),
            'source' => array_filter([$data['source'] ?? null]),
            'target' => null,
            'repository' => null,
            'reachability' => $data['reachability'] ?? null,
            'passed' => 'hide',
            'q' => trim((string) ($data['search'] ?? '')),
            'sort' => '-severity',
        ]);

        $base = fn () => $scope->findings($only)
            ->when($data['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->when(! ($data['include_noise'] ?? false), fn ($query) => $query->where('noise_filtered', false));

        $findings = $filters->apply($base())
            ->when($status === 'unresolved', fn ($query) => $query->whereIn('status', [FindingStatus::Open, FindingStatus::Ack]))
            ->with(['asset:id,value', 'repository:id,full_name'])
            ->paginate((int) ($data['per_page'] ?? 25), ['*'], 'page', (int) ($data['page'] ?? 1));

        return Response::structured([
            'subject' => $scope->describe($only),
            'filters' => array_filter(['status' => $status] + collect($data)->except(['status', 'page', 'per_page'])->all(), fn ($value) => $value !== null),
            'total' => $findings->total(),
            'page' => $findings->currentPage(),
            'last_page' => $findings->lastPage(),
            'per_page' => $findings->perPage(),
            'by_status' => $filters->statusCounts($base()),
            'findings' => $findings->getCollection()->map(fn (Finding $finding): array => FindingData::row($finding))->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->subjectProperty($schema, 'Only the findings of this target or repository: its id from list-subjects, its domain, or its owner/name. Leave it out for everything within reach.') + [
            'status' => $schema->string()->enum(self::STATUSES)->default('unresolved')->description('unresolved (open and acknowledged, the default), open, ack, fixed, false_positive or all.'),
            'severity' => $schema->string()->enum(['high', 'medium', 'low'])->description('Only this severity.'),
            'source' => $schema->string()->description('Only this scanner, e.g. semgrep, trivy, gitleaks, nuclei, zap, checkpoint.'),
            'category' => $schema->string()->description('Only this category, e.g. sast, sca, secret, iac, laravel, tls, dns, headers.'),
            'reachability' => $schema->string()->enum(['reachable', 'unreachable', 'unknown'])->description('For findings in code: whether the vulnerable code is reached by the application.'),
            'search' => $schema->string()->description('Text to look for in the title, the CVE, the scanner, the domain and the repository.'),
            'include_noise' => $schema->boolean()->default(false)->description('Also list what the noise filter set aside (test fixtures, placeholders, dev-only packages).'),
            'page' => $schema->integer()->min(1)->default(1)->description('The page of results.'),
            'per_page' => $schema->integer()->min(1)->max(50)->default(25)->description('Rows per page, 50 at most.'),
        ];
    }
}
