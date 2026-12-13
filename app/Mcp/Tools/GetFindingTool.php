<?php

namespace App\Mcp\Tools;

use App\Mcp\FindingData;
use App\Mcp\McpScope;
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

#[Name('get-finding')]
#[Title('Get a finding')]
#[Description('Everything Hackly knows about one finding: severity, status, the scanner and its rule, the description, where it is (file and line of the repository, package and versions, or the address of the target), the evidence, whether the code is reachable, the false-positive note if it has one, and what people did to it over time. Reading changes nothing.')]
#[IsReadOnly]
class GetFindingTool extends Tool
{
    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $finding = $scope->finding($request->get('finding'));

        return Response::structured([
            'finding' => FindingData::detail($finding),
            'changes' => FindingData::changes(FindingData::changeLog([$finding->id])->limit(30)->get()),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'finding' => $schema->string()->required()->description('The id of the finding, from list-findings.'),
        ];
    }
}
