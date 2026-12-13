<?php

namespace App\Mcp\Tools;

use App\Enums\FindingStatus;
use App\Mcp\FindingData;
use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnSubject;
use App\Models\RepoScan;
use App\Models\Scan;
use Carbon\CarbonImmutable;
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

#[Name('finding-history')]
#[Title('Finding history')]
#[Description('What happened over time. Without `finding`: in the period, how many findings appeared, how many were fixed, the scans that ran with what each one found, and the triage decisions people made (who moved which finding from what to what, with the note). With `finding`: the story of that one. Use it to see what was fixed and how, what was accepted or dismissed and why, and whether things are getting better.')]
#[IsReadOnly]
class FindingHistoryTool extends Tool
{
    use WorksOnSubject;

    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $reference = $request->get('finding');

        if (is_string($reference) && trim($reference) !== '') {
            $finding = $scope->finding($reference);

            return Response::structured([
                'finding' => FindingData::row($finding),
                'changes' => FindingData::changes(FindingData::changeLog([$finding->id])->limit(60)->get()),
            ]);
        }

        $only = $scope->narrow($request->get('subject'));
        $days = (int) ($data['days'] ?? 30);
        $from = CarbonImmutable::today()->subDays($days - 1);
        $wholeWorkspace = $only === null && $scope->subject() === null;

        $changes = FindingData::changeLog($wholeWorkspace ? null : $scope->findings($only)->reorder()->limit(5000)->pluck('id')->all())
            ->where('created_at', '>=', $from)
            ->paginate(40, ['*'], 'page', (int) ($data['page'] ?? 1));

        $scans = $scope->scans($only)->with('asset:id,value')->where('created_at', '>=', $from)->latest('created_at')->limit(20)->get()
            ->concat($scope->repoScans($only)->with('repository:id,full_name')->where('created_at', '>=', $from)->latest('created_at')->limit(20)->get())
            ->sortByDesc('created_at')
            ->take(20)
            ->values();

        return Response::structured([
            'subject' => $scope->describe($only),
            'period' => ['days' => $days, 'from' => $from->toDateString(), 'to' => now()->toDateString()],
            'findings' => [
                'appeared' => $scope->findings($only)->where('created_at', '>=', $from)->count(),
                'fixed' => $scope->findings($only)->where('status', FindingStatus::Fixed)->where('updated_at', '>=', $from)->count(),
                'unresolved_now' => $scope->findings($only)->whereIn('status', [FindingStatus::Open, FindingStatus::Ack])->count(),
            ],
            'scans' => $scans->map(fn (Scan|RepoScan $scan): array => FindingData::scan($scan))->all(),
            'changes_total' => $changes->total(),
            'page' => $changes->currentPage(),
            'last_page' => $changes->lastPage(),
            'changes' => FindingData::changes($changes->getCollection()),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->subjectProperty($schema, 'Only this target or repository: its id from list-subjects, its domain, or its owner/name.') + [
            'finding' => $schema->string()->description('The id of a finding: its story instead of the whole picture.'),
            'days' => $schema->integer()->min(1)->max(365)->default(30)->description('How many days back. 30 by default.'),
            'page' => $schema->integer()->min(1)->default(1)->description('The page of triage decisions, 40 a page.'),
        ];
    }
}
