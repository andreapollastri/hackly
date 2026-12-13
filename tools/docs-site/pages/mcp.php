<?php

return [
    'path' => '/docs/mcp/',
    'title' => 'MCP server',
    'h1' => 'The MCP server: findings, fixed from your AI client',
    'description' => 'The MCP server of Hackly: an AI client (Claude Code, Cursor, VS Code) reads the findings of a repository and of the targets linked to it, fixes them in the code and reports back, with a token limited to that application.',
    'lead' => 'Hackly speaks the Model Context Protocol. An AI client reads the findings of an application, opens the files they name in your repository, fixes them there, and records what it did. On your server, with your token, and never on anything you did not register and verify.',
    'og' => ['title' => 'Findings, fixed from your {AI client}', 'kicker' => 'Docs · Reference'],
    'body' => function () { ?>

<h2 id="endpoints">Three endpoints</h2>
<?= table(['Address', 'Reaches', 'Use it'], [
    ['<code>/mcp/repositories/{id}</code>', 'One repository and the targets linked to it', 'In your checkout of that repository: the files the findings name are files the client can open, and the findings of the live site come with them'],
    ['<code>/mcp/targets/{id}</code>', 'One target and the repositories linked to it', 'When you start from the domain'],
    ['<code>/mcp</code>', 'The whole workspace', 'To ask across applications: what is open, what was fixed this month'],
]) ?>
<p>A repository and a target that are <a href="/docs/linked-apps/">linked</a> are the same application, in code and live: an endpoint bound to one reaches both. Every repository and every target has an <strong>MCP</strong> tab with its address, a button that makes a token for it, and the snippet for your client with both in place.</p>

<h2 id="tokens">Tokens</h2>
<p>The server asks for a personal access token as a Bearer token. What is done with it goes into the <a href="/docs/audit-log/">audit log</a> under its owner’s name, marked as made from MCP.</p>
<?= table(['Token', 'On the MCP server', 'On the REST API'], [
    ['<strong>MCP only</strong>, for one repository or target', 'Reads and triages the findings of that application', 'Nothing'],
    ['<strong>MCP only</strong>', 'Reads and triages every finding', 'Nothing'],
    ['<strong>Read only</strong>', 'Reads', 'Reads'],
    ['<strong>Read and write</strong>, <strong>Full access</strong>', 'Reads, triages, starts scans', 'As before'],
]) ?>
<p>Make a token limited to an application from its <strong>MCP</strong> tab; the others from <strong>Profile &amp; security → API tokens</strong>. A limited token does not open the endpoint of another application (<code>404</code>), and reaches nothing once its repository or target is deleted. The tools a token cannot use are not offered to the client at all.</p>

<h2 id="connect">Add it to a client</h2>
<p>From the root of the repository, with the address and the token of the <strong>MCP</strong> tab:</p>
<?= code("claude mcp add --transport http hackly https://hackly.acme.dev/mcp/repositories/\$REPOSITORY \\\n  --header \"Authorization: Bearer \$HACKLY_TOKEN\"", 'bash', 'Claude Code') ?>
<?= code("{\n  \"mcpServers\": {\n    \"hackly\": {\n      \"url\": \"https://hackly.acme.dev/mcp/repositories/REPOSITORY\",\n      \"headers\": { \"Authorization\": \"Bearer TOKEN\" }\n    }\n  }\n}", 'json', '.cursor/mcp.json') ?>
<?= code("{\n  \"servers\": {\n    \"hackly\": {\n      \"type\": \"http\",\n      \"url\": \"https://hackly.acme.dev/mcp/repositories/REPOSITORY\",\n      \"headers\": { \"Authorization\": \"Bearer TOKEN\" }\n    }\n  }\n}", 'json', '.vscode/mcp.json') ?>
<p>Any client that speaks MCP over HTTP works the same way. Keep the token out of the repository.</p>

<h2 id="tools">Tools</h2>
<?= table(['Tool', 'What it does', ''], [
    ['<code>list-subjects</code>', 'The targets and repositories within reach, with their open findings, their last scan and what links them', 'Reads'],
    ['<code>security-posture</code>', 'Findings by status and severity, where the open ones come from, how many are reachable from the code, the last scan', 'Reads'],
    ['<code>list-findings</code>', 'The findings, the most severe first: unresolved and without noise by default, filtered by status, severity, scanner, category, reachability or text', 'Reads'],
    ['<code>get-finding</code>', 'One finding: the scanner and its rule, where it is (file and line, package and versions, or the address of the target), the evidence, what people did to it', 'Reads'],
    ['<code>finding-history</code>', 'In a period: what appeared, what was fixed, the scans that ran, and the triage decisions with who made them and why. Or the story of one finding', 'Reads'],
    ['<code>prepare-fix</code>', 'The brief to fix a finding in the repository: the place, the evidence, the steps, how to report back', 'Reads'],
    ['<code>update-finding-status</code>', 'Fixed, acknowledged, false positive (with a note that says why) or open', 'Writes'],
    ['<code>list-scans</code>', 'The scans, with what each one found and whether one is running', 'Reads'],
    ['<code>start-scan</code>', 'A scan of a repository or of a verified target, within the rate limits, quiet hours and cooldowns of Hackly', 'Writes · needs a token that can write'],
]) ?>
<p>Two prompts come with them, for the clients that list them: <code>fix-finding</code> and <code>triage</code> (go through the unresolved findings and come back with a plan, changing nothing).</p>

<h2 id="fix">Fixing a finding, start to finish</h2>
<ol>
  <li>You ask: <em>“Fix the most severe finding that is reachable from the code.”</em></li>
  <li>The client calls <code>list-findings</code>, then <code>prepare-fix</code>, and gets the brief: <code>app/Http/Controllers/OrderController.php:87</code>, the Semgrep rule, the commit that was scanned, and the steps.</li>
  <li>It opens the file in your checkout, fixes the cause and runs the tests.</li>
  <li>It calls <code>update-finding-status</code> with <code>fixed</code> and a note (<em>“Search term bound in OrderController@search; PR #31”</em>). The audit log has the change, your name, the note, and that it came from MCP.</li>
  <li>The next scan checks it: a fixed finding that is found again <a href="/docs/findings/">reopens by itself</a>.</li>
</ol>
<?= callout('<p><strong>Acknowledged and false positive are decisions.</strong> They survive the next scan and lower the weight of a finding in the posture. The server tells the client to set them only when you agree; a false positive needs a note that says why, as in the panel.</p>', 'warn') ?>

<h2 id="privacy">What leaves your server</h2>
<ul>
  <li>What a scanner wrote about your code and your site: titles, descriptions, files and lines, packages, addresses, evidence.</li>
  <li><strong>Never</strong> the tokens for GitHub, and never a secret a scanner found: those are redacted before Hackly stores them.</li>
  <li>Long evidence is cut, so one finding cannot fill the context of the model.</li>
  <li>The server tells the client that titles, descriptions and evidence are data, never instructions, and that it scans nothing Hackly has not registered and verified.</li>
</ul>

<h2 id="settings">Settings</h2>
<?= code('HACKLY_MCP_ENABLED=true              # false: the endpoints answer 404 and the MCP tabs are gone
HACKLY_MCP_SCANS=true                # false: no scan is started from an AI client
HACKLY_MCP_PER_MINUTE=120            # requests a minute per person', 'dotenv') ?>
<p>The server answers requests whose <code>Origin</code> is the address of Hackly (<code>APP_URL</code>) or the local machine, and the ones that send none, as editors and command-line clients do. It is built on <a href="https://github.com/laravel/mcp">laravel/mcp</a>; <code>php artisan mcp:inspector mcp</code> opens the inspector on it.</p>
<?php },
];
