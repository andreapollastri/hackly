<?php

namespace App\Mcp\Tools;

use App\Mcp\FixBrief;
use App\Mcp\McpScope;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('prepare-fix')]
#[Title('Prepare a fix')]
#[Description('The brief to fix a finding in the local repository: what it is, the file and line to open or the package to upgrade (or, for a target, what the scanner saw from outside and where that is usually decided), the evidence, the steps to follow and how to report back. Call it when you are about to work on a finding. It changes nothing in Hackly.')]
#[IsReadOnly]
class PrepareFixTool extends Tool
{
    public function handle(Request $request, McpScope $scope): Response
    {
        return Response::text(FixBrief::for($scope->finding($request->get('finding'))));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'finding' => $schema->string()->required()->description('The id of the finding to fix, from list-findings.'),
        ];
    }
}
