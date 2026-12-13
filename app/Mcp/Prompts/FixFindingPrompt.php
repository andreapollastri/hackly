<?php

namespace App\Mcp\Prompts;

use App\Mcp\FixBrief;
use App\Mcp\McpScope;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('fix-finding')]
#[Title('Fix a finding')]
#[Description('Fix one finding in the repository you have open: its brief (what it is, where, the evidence) and the steps to follow, ending with the report back to Hackly.')]
class FixFindingPrompt extends Prompt
{
    public function handle(Request $request, McpScope $scope): Response
    {
        $finding = $scope->finding($request->get('finding'));

        return Response::text(
            "Fix this finding in the repository that is open here. Work through the steps at the end of the brief, and show me the change before you report it to Hackly.\n\n".FixBrief::for($finding)
        );
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument('finding', 'The id of the finding to fix, from list-findings.', required: true),
        ];
    }
}
