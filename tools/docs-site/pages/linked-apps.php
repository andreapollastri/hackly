<?php

return [
    'path' => '/docs/linked-apps/',
    'title' => 'Linked apps',
    'h1' => 'A domain and its code, as one application',
    'description' => 'Linking a Hackly target to the GitHub repository that deploys there: what the link changes for target scans, repository scans, penetration tests, routes and compliance; from the panel and the API.',
    'lead' => 'A link says “this repository is what runs on this domain”. It is optional — each side can be scanned alone — and it lets Hackly scan, test and score the two as one application.',
    'og' => ['title' => 'A domain and its code, {as one application}', 'kicker' => 'Docs · Assets'],
    'body' => function () { ?>

<h2 id="create">Create a link</h2>
<p>From either side: <strong>Linked repositories</strong> on a target, <strong>Linked targets</strong> on a repository, or the repositories of a penetration test. A target can have several repositories (a front end and an API), and a repository several targets (production and staging).</p>
<?= code('PUT /api/v1/targets/{id}/repositories    {"repository_ids": ["…", "…"]}
PUT /api/v1/repositories/{id}/targets    {"target_ids": ["…"]}', 'text', 'HTTP') ?>

<h2 id="what-changes">What the link changes</h2>
<?= table(['Where', 'With a link'], [
    ['Target scan', '<em>Also scan linked repositories</em> is on by default in the Start scan dialog. CLI: <code>--include-repos</code>'],
    ['Repository scan', '<em>Also deep-scan linked targets</em> is on when a linked target is verified: DAST of the domain plus the Laravel live probes. CLI: <code>--include-targets</code>'],
    ['Penetration test', 'Always queues a deep scan of each linked, active repository. That scan does not start a second DAST of the same host'],
    ['Routes', 'A repository scan remembers the Laravel routes and the Next.js <code>app/</code> and <code>pages/</code> routes it found. The next DAST and penetration test of the linked domain request them. An ordinary page that answers is not a finding'],
    ['Compliance', 'The pair is one line, <code>shop.acme.dev + acme/shop</code>, with the findings of both. An unlinked target or repository is a line of its own'],
]) ?>
<p>Routes are stored when the repository scan finishes: a penetration test started in the same minute uses the routes of the previous scan, while the deep code scan queued beside it is fresh.</p>

<h2 id="modes">Scan modes</h2>
<?= table(['Goal', 'Panel', 'Shell'], [
    ['Target only', 'Start scan, the toggle off', '<code>hackly:scan acme.dev</code>'],
    ['Target and its code', 'Start scan, <em>Also scan linked repositories</em> on', '<code>hackly:scan acme.dev --include-repos</code>'],
    ['Repository only', 'Scan now, the toggle off', '<code>hackly:repo-scan acme/shop</code>'],
    ['Repository and its domains', 'Scan now, <em>Also deep-scan linked targets</em> on', '<code>hackly:repo-scan acme/shop --include-targets</code>'],
    ['Penetration test', 'Penetration tests → Start', '<code>POST /api/v1/penetration-tests/{id}/run</code>'],
]) ?>
<p>The Laravel live probes run only in a repository scan that includes its linked targets. A repository scan queued by a penetration test is a deep code scan and does not start them again.</p>
<?php },
];
