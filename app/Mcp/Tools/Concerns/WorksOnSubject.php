<?php

namespace App\Mcp\Tools\Concerns;

use App\Mcp\McpScope;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * The `subject` argument of a tool (a target or a repository): offered on /mcp, absent where
 * the endpoint or the token already says which application it is.
 */
trait WorksOnSubject
{
    /**
     * @return array<string, Type>
     */
    protected function subjectProperty(JsonSchema $schema, string $description = 'A target or a repository: its id from list-subjects, its domain, or its owner/name. Leave it out for the whole workspace.'): array
    {
        if (app(McpScope::class)->subject() !== null) {
            return [];
        }

        return ['subject' => $schema->string()->description($description)];
    }
}
