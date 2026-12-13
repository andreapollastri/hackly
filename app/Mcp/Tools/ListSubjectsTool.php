<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\Web\TargetController;
use App\Mcp\FindingData;
use App\Mcp\McpScope;
use App\Models\Asset;
use App\Models\Repository;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-subjects')]
#[Title('List targets and repositories')]
#[Description('What this token reaches in Hackly: the targets (domains, with whether ownership is verified) and the repositories (GitHub, with the commit last scanned), each with its open findings by severity, its last scan, what it is linked to, and the MCP endpoint bound to it alone. A target and a repository linked to each other are the same application: live and in code. Start here when you do not know an id.')]
#[IsReadOnly]
class ListSubjectsTool extends Tool
{
    public function handle(McpScope $scope): ResponseFactory
    {
        $targets = $scope->targets()
            ->with(['latestScan', 'repositories:id,full_name'])
            ->withCount(TargetController::openCounts())
            ->orderBy('value')
            ->limit(200)
            ->get();

        $repositories = $scope->repositories()
            ->with(['latestScan', 'assets:id,value'])
            ->withCount(TargetController::openCounts())
            ->orderBy('full_name')
            ->limit(200)
            ->get();

        $bound = $scope->subject();

        return Response::structured([
            'bound_to' => $bound ? ['kind' => $bound instanceof Repository ? 'repository' : 'target', 'id' => $bound->id] : null,
            'targets' => $targets->map(fn (Asset $target): array => FindingData::target($target))->all(),
            'repositories' => $repositories->map(fn (Repository $repository): array => FindingData::repository($repository))->all(),
        ]);
    }
}
