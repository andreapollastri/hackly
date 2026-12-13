<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Personal access tokens are per user. Abilities are expanded so a write token
 * can also read, while only a full token (literal "*") may mint or revoke tokens.
 *
 * An MCP token opens the MCP server and nothing of the REST API: it reads and triages findings
 * for an AI client, and can be limited to one repository or one target (and what is linked to it).
 */
class ApiTokenAbilities
{
    public const FULL = '*';

    public const READ = 'read';

    public const WRITE = 'write';

    public const MCP = 'mcp';

    public const REPOSITORY = 'repository';

    public const TARGET = 'target';

    /**
     * The choices of the REST API.
     *
     * @return list<string>
     */
    public static function choices(): array
    {
        return [self::FULL, self::READ, self::WRITE];
    }

    /**
     * The choices of the interface: the ones of the REST API, and the MCP server alone.
     *
     * @return list<string>
     */
    public static function panelChoices(): array
    {
        return [...self::choices(), self::MCP];
    }

    /**
     * @param  array{kind: string, id: string}|null  $subject  what an MCP token is limited to
     * @return list<string>
     */
    public static function expand(string $choice, ?array $subject = null): array
    {
        return match ($choice) {
            self::READ => [self::READ],
            self::WRITE => [self::READ, self::WRITE],
            self::FULL => [self::FULL],
            self::MCP => $subject === null ? [self::MCP] : [self::MCP, $subject['kind'].':'.$subject['id']],
            default => throw new InvalidArgumentException('Ability must be *, read, write, or mcp.'),
        };
    }

    /**
     * The repository or target a token is limited to, or null when it reaches the whole workspace.
     *
     * @param  list<string>|null  $abilities
     * @return array{kind: string, id: string}|null
     */
    public static function subject(?array $abilities): ?array
    {
        foreach ($abilities ?? [] as $ability) {
            if (is_string($ability) && preg_match('/^('.self::REPOSITORY.'|'.self::TARGET.'):([0-9a-fA-F-]{36})$/', $ability, $match) === 1) {
                return ['kind' => $match[1], 'id' => $match[2]];
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $abilities
     */
    public static function label(array $abilities): string
    {
        if (in_array(self::FULL, $abilities, true)) {
            return 'Full access';
        }

        if (in_array(self::WRITE, $abilities, true)) {
            return 'Read and write';
        }

        if (in_array(self::MCP, $abilities, true)) {
            return self::subject($abilities) === null ? 'MCP only' : 'MCP only, one '.self::subject($abilities)['kind'];
        }

        return 'Read only';
    }
}
