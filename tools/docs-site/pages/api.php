<?php

return [
    'path' => '/docs/api/',
    'title' => 'API',
    'h1' => 'The API: everything the panel does, over HTTP',
    'description' => 'The Hackly REST API: personal access tokens and their abilities, the resources of /api/v1 (targets, repositories, scans, findings, penetration tests, compliance, posture, digest, scanner health), the CI gate, and the OpenAPI reference.',
    'lead' => '<code>/api/v1</code> covers targets, repositories, GitHub tokens, scans, findings, penetration tests, compliance and the workspace — with a personal token, from a script or a pipeline.',
    'og' => ['title' => 'The API: everything the panel does, {over HTTP}', 'kicker' => 'Docs · Reference'],
    'body' => function () { ?>

<h2 id="tokens">Tokens</h2>
<p>Personal access tokens live on <strong>Profile &amp; security → API tokens</strong>; each user sees only their own. A token is shown once and stored hashed. Send it as a bearer token:</p>
<?= code('curl -H "Authorization: Bearer hk_…" -H "Accept: application/json" https://hackly.acme.dev/api/v1/me', 'bash') ?>
<?= table(['Ability', 'Can'], [
    ['<code>read</code>', 'Read everything: assets, scans, findings, reports, compliance, the digest, the CI gate'],
    ['<code>write</code>', 'Read, and change: create and verify targets, register repositories, start and cancel scans, triage and share findings, run penetration tests'],
    ['<code>*</code> (full)', 'All of it, and manage the user’s own tokens'],
]) ?>
<p>From the shell: <code>php artisan hackly:token you@acme.dev --ability=read --name=ci</code>.</p>
<p>A fourth kind, <strong>MCP only</strong>, opens the <a href="/docs/mcp/">MCP server</a> for AI clients and nothing of this API.</p>

<h2 id="resources">Resources</h2>
<?= table(['Path', 'What'], [
    ['<code>/me</code>, <code>/profiles</code>, <code>/scanner-health</code>, <code>/digest</code>', 'You, the scan profiles, the state of the scanners, the weekly snapshot'],
    ['<code>/targets</code>', 'Create, verify, check, pause, link repositories, scan'],
    ['<code>/repositories</code>, <code>/github-credentials</code>', 'Register, refresh, link targets, scan; tokens, validated'],
    ['<code>/scans</code>, <code>/repo-scans</code>', 'Read, cancel, run again, reports as <code>pdf</code> or <code>markdown</code>'],
    ['<code>/findings</code>', 'Filter, read as Markdown or as an AI prompt, triage one or many, share'],
    ['<code>/penetration-tests</code>', 'Create, authorize, check, run'],
    ['<code>/posture</code>, <code>/compliance</code>, <code>/reports/posture</code>', 'The grade and the packs, by <code>subject</code>, and their reports'],
    ['<code>/gates/ci</code>', 'Pass or fail, for a pipeline'],
]) ?>
<p>The interactive reference is <a href="/api.html">the API reference</a>, from the same OpenAPI document a running Hackly serves at <code>/api/docs</code> and <code>/api/openapi.yaml</code>.</p>

<h2 id="ci-gate">The CI gate</h2>
<p><code>GET /api/v1/gates/ci</code> answers one question for a pipeline: are there open findings at or above a severity? It fails when there are, and — with <code>require_scan=1</code> — when Hackly has never completed a scan.</p>
<?= table(['Parameter', 'Default', ''], [
    ['<code>threshold</code>', '<code>high</code>', '<code>high</code>, <code>medium</code> or <code>low</code>'],
    ['<code>include_acknowledged</code>', 'false', 'Count acknowledged findings as blocking too'],
    ['<code>require_scan</code>', 'false', 'Fail when no scan has ever completed'],
    ['<code>fail</code>', 'false', 'Answer <code>422</code> instead of <code>200</code> when the gate fails'],
]) ?>
<?= code('# .github/workflows/deploy.yml — after the deploy, scan, and stop the pipeline on open highs
- name: Hackly gate
  run: |
    curl -fsS -H "Authorization: Bearer ${{ secrets.HACKLY_TOKEN }}" \
      "https://hackly.acme.dev/api/v1/gates/ci?threshold=high&require_scan=1&fail=1"', 'yaml', 'GitHub Actions') ?>
<p>The answer says why: <code>pass</code>, a <code>reason</code>, counts by severity, and up to 25 blocking findings with their subject.</p>

<h2 id="example">A whole flow</h2>
<?= code('# a target, its token, and a scan once DNS is published
curl -X POST …/api/v1/targets -d \'{"value": "shop.acme.dev"}\'
curl -X POST …/api/v1/targets/{id}/verification            # → data.verification: {"host", "value": "hackly-verify=…", "scanner_ip"}
curl -X POST …/api/v1/targets/{id}/verification/check
curl -X POST …/api/v1/targets/{id}/scans -d \'{"profile": "standard", "include_repositories": true}\'

# later: what is open and high
curl "…/api/v1/findings?status=open&severity=high"', 'bash') ?>
<?php },
];
