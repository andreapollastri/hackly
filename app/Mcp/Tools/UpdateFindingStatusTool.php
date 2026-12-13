<?php

namespace App\Mcp\Tools;

use App\Audit\Audit;
use App\Enums\FindingStatus;
use App\Mcp\FindingData;
use App\Mcp\McpScope;
use App\Models\Finding;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

#[Name('update-finding-status')]
#[Title('Update the status of a finding')]
#[Description('Triage a finding, with a note: fixed (the fix was made; it reopens by itself if a scan finds it again), ack (real, accepted for now), false_positive (not a problem here; the note is required and must say why) or open (reopen). After fixing a finding in the code, set fixed and say in the note what changed (files, commit or pull request). ack and false_positive survive the next scan and lower the weight of the finding in the posture: set them only when the person you work with agrees. The change goes into the audit log under the name of the token owner, marked as made from MCP.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdateFindingStatusTool extends Tool
{
    public function handle(Request $request, McpScope $scope): ResponseFactory
    {
        $scope->authorizeTriage();

        $data = $request->validate([
            'status' => ['required', Rule::enum(FindingStatus::class)],
            'note' => ['nullable', 'string', 'max:'.Finding::FALSE_POSITIVE_NOTE_MAX],
        ]);

        $finding = $scope->finding($request->get('finding'));
        $status = FindingStatus::from($data['status']);
        $note = trim((string) ($data['note'] ?? ''));

        if ($status === FindingStatus::FalsePositive && mb_strlen($note) < Finding::FALSE_POSITIVE_NOTE_MIN) {
            throw ValidationException::withMessages([
                'note' => 'A note of at least '.Finding::FALSE_POSITIVE_NOTE_MIN.' characters that says why is required to mark a finding as a false positive.',
            ]);
        }

        $from = $finding->status;
        $changed = $from !== $status;

        if ($changed || $status === FindingStatus::FalsePositive) {
            $user = $scope->user();

            // One entry in the audit log, with the note and where the change came from.
            Finding::withoutEvents(fn () => $finding->applyTriage($status, $note !== '' ? $note : null, $user->id));

            Audit::action('findings.updated', $finding, array_filter([
                'old' => ['status' => $from?->value],
                'attributes' => ['status' => $status->value],
                'note' => $note !== '' ? $note : null,
                'via' => 'mcp',
            ]), $user);
        }

        return Response::structured([
            'changed' => $changed,
            'message' => $changed
                ? "Finding set to {$status->value} (it was ".($from?->value ?? 'unknown').').'
                : "The finding was already {$status->value}.",
            'finding' => FindingData::row($finding->fresh(['asset:id,value', 'repository:id,full_name'])),
        ]);
    }

    public function shouldRegister(McpScope $scope): bool
    {
        return $scope->canTriage();
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'finding' => $schema->string()->required()->description('The id of the finding, from list-findings.'),
            'status' => $schema->string()->required()->enum(array_column(FindingStatus::cases(), 'value'))->description('fixed, ack, false_positive or open.'),
            'note' => $schema->string()->description('What was done and where (files, commit, pull request), or why it is accepted or dismissed. Required for false_positive.'),
        ];
    }
}
