<?php

return [
    'path' => '/docs/repositories/',
    'title' => 'Repositories',
    'h1' => 'GitHub repositories: the code behind the domain',
    'description' => 'Repository scanning in Hackly: GitHub tokens and their permissions, adding a repository, what a repository scan runs, deduplication, PHP reachability and noise filters, the clone and its cleanup, CLI.',
    'lead' => 'A repository is GitHub code Hackly reads through a token. A scan clones it shallow, runs SAST, SCA, secret and Laravel checks on it, keeps the findings, and removes the clone.',
    'og' => ['title' => 'GitHub repositories: {the code} behind the domain', 'kicker' => 'Docs · Assets'],
    'body' => function () { ?>

<?= clips(['code'], ['caption' => 'A repository, its scan, and the domains it runs on.']) ?>

<h2 id="tokens">GitHub tokens</h2>
<p><strong>Settings → GitHub tokens → Add token</strong>, or inline while adding a repository. Hackly only reads: the narrowest token that can clone the repository is the right one.</p>
<?= table(['Token', 'Permissions'], [
    ['Fine-grained (recommended)', '<em>Contents: Read</em> and <em>Metadata: Read</em>, on the selected repositories'],
    ['Classic', '<code>repo</code> for private repositories, <code>public_repo</code> for public ones only'],
]) ?>
<p>Tokens are encrypted at rest with <code>APP_KEY</code> and never shown again; the list shows a label, a status and the repositories using each one. <strong>Validate</strong> asks GitHub, now, whether a token still works — worth doing when a fine-grained token nears its expiry date.</p>
<?= shot('github-tokens', 'GitHub tokens: one token with its status and repositories, and the permissions each kind of token needs') ?>

<h2 id="add">Add a repository</h2>
<p><strong>Repositories → Add repository</strong>: <code>owner/repo</code> or a <code>github.com</code> URL, and the token to read it with. Hackly checks it against the GitHub API and stores its visibility, default branch and main language. Then, on its page, link the targets where this code is deployed — see <a href="/docs/linked-apps/">Linked apps</a>.</p>
<?= shot('repository', 'The page of acme/storefront: its token, last scan, open issues, findings and linked targets') ?>

<h2 id="scan">What a repository scan runs</h2>
<?= table(['Profile', 'Tasks'], [
    ['Quick', '<code>gitleaks_secrets</code>, <code>composer_osv</code>, <code>laravel_php_audit</code>, <code>checkpoint</code>'],
    ['Standard', 'Quick + <code>semgrep_sast</code>, <code>trivy_sca</code>, <code>composer_outdated</code>, and <code>laravel_live_pentest</code> when the scan includes linked targets'],
    ['Deep', 'Standard + <code>checkov_iac</code>'],
]) ?>
<?= table(['Task', 'What it looks for'], [
    ['Gitleaks', 'Secrets in the snapshot of the repository'],
    ['Composer + OSV', '<code>composer audit</code>, and OSV advisories for every package in <code>composer.lock</code>'],
    ['Laravel PHP audit', 'A committed <code>.env</code>, debug packages in production dependencies, Telescope and Horizon exposure, mass-assignment risks'],
    ['Checkpoint', 'All 30 <a href="https://checkpoint.web.ap.it/">Checkpoint</a> checks: Composer and npm CVEs, secrets, SQL injection, XSS, CSRF, SSRF, XXE, mass assignment, sessions, supply chain, outdated and abandoned packages — each recorded, passed or not'],
    ['Semgrep', 'SAST with <code>p/php</code>, or the ruleset in <code>HACKLY_SEMGREP_CONFIG</code>'],
    ['Trivy', 'Vulnerable dependencies from lockfiles and images'],
    ['Composer outdated', 'Dependency health: abandoned packages, direct dependencies a major behind, Laravel out of security support'],
    ['Laravel live probes', 'HTTP probes on the linked, verified targets: debug pages, exposed tools, configuration leaks'],
    ['Checkov', 'Dockerfiles, Terraform and GitHub Actions workflows; skipped when there are none'],
]) ?>
<p>A missing tool skips its task and names the binary; the others still run. Composer, OSV, the Laravel audit and Checkpoint need nothing but PHP and Composer.</p>

<h2 id="post-processing">From output to findings</h2>
<ul>
  <li><strong>Deduplication across tools</strong> — the same package and CVE from Trivy and OSV is one finding, with both tools listed.</li>
  <li><strong>PHP reachability</strong> — for a vulnerable Composer package, Hackly looks for its namespaces in <code>app/</code>, <code>routes/</code> and <code>config/</code>, and knows Laravel’s package auto-discovery. A package only in <code>require-dev</code> is unreachable in production. Reachable, unreachable or unknown is a filter on the findings list.</li>
  <li><strong>Noise filters</strong> — placeholder secrets (<code>changeme</code>, <code>your-api-key</code>, <code>example</code>… — the list is <code>HACKLY_REPO_SECRET_PLACEHOLDERS</code>), paths outside the application, and rules you suppress are marked as noise.</li>
  <li>Every finding keeps its reachability, confidence, whether it was filtered as noise, and the tools that reported it.</li>
</ul>
<?= code('HACKLY_REPO_HIDE_UNREACHABLE=false   # true: unreachable dependency findings are not stored
HACKLY_REPO_DROP_NOISE=false         # true: noise is dropped instead of marked
HACKLY_REPO_SUPPRESS_RULES=          # comma-separated rule ids to treat as noise
HACKLY_SEMGREP_CONFIG=p/php', 'dotenv') ?>
<?= callout('<p>Reachability is a heuristic, and a good one for Laravel applications: it reads namespaces, not call graphs. Treat <em>unreachable</em> as “probably not loaded”, not as a proof.</p>') ?>

<h2 id="clone">The clone</h2>
<p>A scan clones the default branch with <code>--depth 1</code> into <code>storage/app/repo-scans</code>, through the token, and removes the clone when the scan is finalized (<code>HACKLY_REPO_CLEANUP=true</code>). The raw output of each tool stays under <code>storage/app/repo-scan-outputs</code> until <code>hackly:cleanup-outputs</code> removes it. When the scan finishes, the Laravel routes and Next.js pages it found are remembered for the next DAST and penetration test of the linked targets.</p>

<h2 id="cli">From the shell and the API</h2>
<?= code('php artisan hackly:repo-scan acme/storefront --profile=standard
php artisan hackly:repo-scan acme/storefront --include-targets --target-profile=deep', 'bash') ?>
<?= code('POST /api/v1/github-credentials         {"name": "Acme bot", "token": "github_pat_…"}
POST /api/v1/repositories               {"full_name": "acme/storefront", "github_credential_id": "…"}
POST /api/v1/repositories/{id}/scans    {"profile": "standard", "include_targets": true}', 'text', 'HTTP') ?>
<?php },
];
