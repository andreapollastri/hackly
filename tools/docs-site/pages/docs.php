<?php

return [
    'path' => '/docs/',
    'title' => 'Documentation',
    'nav' => 'Overview',
    'description' => 'The Hackly documentation: install it, verify a domain, scan it and its GitHub code, triage findings, run a penetration test, score compliance, and run Hackly in production.',
    'lead' => 'Hackly is a self-hosted orchestrator for authorized security scanning: it inventories the domains and GitHub repositories you own, proves that you own them, runs the open-source scanners you already trust against them, and keeps one triaged, deduplicated history of what they found.',
    'og' => ['title' => 'The Hackly documentation', 'kicker' => 'Docs'],
    'body' => function () { ?>

<?= cards([
    ['/docs/quickstart/', 'Quickstart', 'PHP 8.6 (8.3 or newer), Composer and git: clone, set up, create a user, install the scanners, start a worker.', 'terminal'],
    ['/docs/how-it-works/', 'How it works', 'One week of a team, screen by screen: from a new domain to a fixed finding.', 'radar'],
    ['/docs/targets/', 'Targets & ownership', 'Domains, the DNS TXT gate, the scanner IP, the allowlist and private addresses.', 'target'],
    ['/docs/scans/', 'Scans', 'Quick, Standard and Deep, what each one runs, modes, limits and reports.', 'zap'],
    ['/docs/findings/', 'Findings & triage', 'Four states and a note, deduplication, reachability, sharing.', 'list'],
    ['/docs/whats-new/', 'What’s new in 2.0', 'A new panel on shadcn/ui, a command palette, two-factor rebuilt, the same data.', 'spark'],
]) ?>

<h2>Hackly in one minute</h2>
<?= clips(['verify', 'scan', 'triage'], ['label' => 'A domain is verified, scanned, and its findings triaged']) ?>
<p>Running nmap or Nuclei once needs no application. Running them every week, for a team, against the right hosts, does: someone has to know what you are allowed to scan, what was found last time, which of it is real, who owns it, and whether it came back. Hackly is that application, on a server of your own:</p>
<ul>
  <li><strong>Targets</strong> — domains, each locked until its DNS carries a TXT record Hackly gave you.</li>
  <li><strong>Repositories</strong> — GitHub code, cloned shallow through a token that only needs to read, scanned, then removed.</li>
  <li><strong>Scans</strong> — profiles that say what they run; every scanner a queued, rate-limited job; live progress; PDF and Markdown reports.</li>
  <li><strong>Findings</strong> — one list from every tool, deduplicated, ranked, triaged, and remembered across scans.</li>
  <li><strong>Penetration tests and compliance</strong> — an engagement on a host you already proved, and twelve evidence packs scored from what the scans found.</li>
</ul>

<h2>Where to go next</h2>
<?= cards([
    ['/docs/repositories/', 'Repositories', 'GitHub tokens, what a repository scan runs, reachability and noise filters.'],
    ['/docs/linked-apps/', 'Linked apps', 'A domain and the repository that deploys there, scanned and scored as one.'],
    ['/docs/penetration-tests/', 'Penetration tests', 'An engagement on a verified host: scope, test account, what always runs.'],
    ['/docs/compliance/', 'Compliance', 'The posture grade and twelve packs, by workspace or by application.'],
    ['/docs/production/', 'In production', 'The worker, the scheduler, Supervisor, mail, the allowlist, updates.'],
    ['/docs/api/', 'API', 'Personal tokens, abilities, the CI gate and the OpenAPI reference.'],
    ['/docs/mcp/', 'MCP server', 'Your AI client reads the findings of an application, fixes them in the repository and reports back.'],
]) ?>

<?= callout('<p><strong>Only scan what you are authorized to assess.</strong> Unauthorized scanning may be illegal where you are, and where the target is. The DNS gate proves that someone controls a domain; it is not a permission, and it does not replace a scoped agreement with whoever owns the host.</p>', 'warn') ?>

<?= callout('<p><strong>Prefer to read it all at once?</strong> The whole documentation is one plain-text file for you or your agent: <a href="/llms-full.txt">llms-full.txt</a>. Its index is <a href="/llms.txt">llms.txt</a>. The API reference is <a href="/api.html">its own page</a>.</p>', 'tip') ?>
<?php },
];
