<?php

namespace App\Mcp\Tools;

use App\Domain\RepoScanning\Services\RepoScanDispatcher;
use App\Domain\Scanning\Services\ScanDispatcher;
use App\Enums\ScanProfile;
use App\Mcp\FindingData;
use App\Mcp\McpScope;
use App\Models\Repository;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RuntimeException;

#[Name('start-scan')]
#[Title('Start a scan')]
#[Description('Start a scan of a repository (Hackly reads the default branch on GitHub: what was pushed, not what is on this machine) or of a target (requests to the live site, within the rate limits, quiet hours and cooldowns of Hackly; the target must be verified). Use it after a fix was pushed or deployed, to have it checked; follow it with list-scans. Ask the person before scanning a target.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld]
class StartScanTool extends Tool
{
    public function handle(Request $request, McpScope $scope): Response|ResponseFactory
    {
        if (! $scope->canScan()) {
            return Response::error('This token cannot start scans: that takes a token that can write (Full access, or Read and write), and scans from MCP switched on.');
        }

        $data = $request->validate([
            'profile' => ['nullable', Rule::in(array_keys(ScanProfile::selectable()))],
        ]);

        $subject = $scope->resolve($request->get('subject'));
        $profile = ScanProfile::from($data['profile'] ?? ScanProfile::Standard->value);

        try {
            $scan = $subject instanceof Repository
                ? app(RepoScanDispatcher::class)->createScan($subject, $profile, $scope->user())['scan']
                : app(ScanDispatcher::class)->createScan($subject, $profile, $scope->user())['scan'];
        } catch (InvalidArgumentException|RuntimeException $e) {
            return Response::error($e->getMessage());
        }

        return Response::structured([
            'message' => 'Scan started. Call list-scans to follow it.',
            'scan' => FindingData::scan($scan->load($subject instanceof Repository ? 'repository:id,full_name' : 'asset:id,value')),
        ]);
    }

    public function shouldRegister(McpScope $scope): bool
    {
        return $scope->canScan();
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        $bound = app(McpScope::class)->subject();

        return [
            'subject' => $schema->string()->description(
                'The target or repository to scan: its id from list-subjects, its domain, or its owner/name.'
                .($bound ? ' Leave it out to scan '.($bound instanceof Repository ? $bound->full_name : $bound->value).'.' : '')
            ),
            'profile' => $schema->string()->enum(array_keys(ScanProfile::selectable()))->default(ScanProfile::Standard->value)->description('quick, standard (the default) or deep.'),
        ];
    }
}
