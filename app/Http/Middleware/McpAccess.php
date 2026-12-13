<?php

namespace App\Http\Middleware;

use App\Mcp\McpScope;
use App\Models\Asset;
use App\Models\Repository;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * The door of the MCP server: closed when it is switched off (HACKLY_MCP_ENABLED), and on
 * /mcp/repositories/{repository} and /mcp/targets/{target} open only to a token that reaches
 * that application. What is out of reach answers 404, like what does not exist.
 */
class McpAccess
{
    public function __construct(private readonly McpScope $scope) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('hackly.mcp.enabled', true), 404);

        $this->scope->bind(null);

        foreach (['repository' => Repository::class, 'target' => Asset::class] as $parameter => $model) {
            $id = $request->route($parameter);

            if ($id === null) {
                continue;
            }

            $subject = is_string($id) && Str::isUuid($id) ? $model::query()->find($id) : null;

            abort_unless($subject !== null && $this->scope->allows($subject), 404, 'Nothing here within reach of this token.');

            $this->scope->bind($subject);
        }

        return $next($request);
    }
}
