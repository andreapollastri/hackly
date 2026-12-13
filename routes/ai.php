<?php

use App\Mcp\Servers\HacklyServer;
use App\Support\ApiTokenAbilities;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| MCP server
|--------------------------------------------------------------------------
|
| For AI clients (Claude Code, Cursor, VS Code…), with a personal access
| token in the `Authorization: Bearer …` header.
|
|   /mcp                             the whole workspace
|   /mcp/repositories/{repository}   one repository and the targets linked
|                                    to it: the endpoint to keep in the
|                                    repository itself
|   /mcp/targets/{target}            one target and its repositories
|
*/

$middleware = [
    'auth:sanctum',
    'ability:'.implode(',', [ApiTokenAbilities::FULL, ApiTokenAbilities::READ, ApiTokenAbilities::WRITE, ApiTokenAbilities::MCP]),
    'throttle:mcp',
    'mcp',
];

Mcp::web('/mcp', HacklyServer::class)->middleware($middleware)->name('mcp');

Mcp::web('/mcp/repositories/{repository}', HacklyServer::class)->middleware($middleware)->name('mcp.repository');

Mcp::web('/mcp/targets/{target}', HacklyServer::class)->middleware($middleware)->name('mcp.target');
