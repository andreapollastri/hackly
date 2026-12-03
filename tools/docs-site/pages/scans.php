<?php

return [
    'path' => '/docs/scans/',
    'title' => 'Scans',
    'h1' => 'Scans: profiles that say what they run',
    'description' => 'Hackly scans: the Quick, Standard and Deep profiles for targets and repositories, scan modes, live progress, rate limits, jitter, spacing, quiet hours and the deep cooldown, cancel, run again, PDF and Markdown reports.',
    'lead' => 'A scan is a profile applied to a target or a repository. Each task in it is a queued job of its own, rate-limited and spaced, and every scan keeps its tasks, its output and its findings.',
    'og' => ['title' => 'Scans: {profiles that say} what they run', 'kicker' => 'Docs · Scanning'],
    'body' => function () { ?>

<?= clips(['scan'], ['caption' => 'Start a scan, follow it, export it.']) ?>

<h2 id="scan-profiles">Scan profiles</h2>
<p>Each profile includes the one before it. The Start scan dialog lists what each one runs, so nobody has to remember.</p>
<h3 id="profiles-target">Targets (DAST)</h3>
<?= table(['Profile', 'Tasks', 'Pace'], [
    ['Quick', '<code>dns_info</code>, <code>mail_security</code>, <code>tls_check</code>, <code>port_scan</code>, <code>tech_fingerprint</code>', 'a few minutes'],
    ['Standard', '+ <code>subdomain_enum</code>, <code>origin_exposure</code>, <code>path_discovery</code>, <code>nuclei_owasp</code>', 'longer: Nuclei and the wordlists'],
    ['Deep', '+ <code>zap_baseline</code>, with a cooldown between deep runs on the same target', 'the slowest: ZAP alone may take fifteen minutes'],
]) ?>
<?= table(['Task', 'What it does'], [
    ['DNS / WHOIS', '<code>dig</code> and <code>whois</code>: records, DNSSEC, CAA, a zone transfer attempt, wildcards, registration'],
    ['Mail security', 'SPF (and its lookup count), DKIM, DMARC, MTA-STS and TLS-RPT'],
    ['TLS', 'The certificate — issuer, expiry, names — and whether TLS 1.0 and 1.1 are still accepted'],
    ['Ports', '<code>nmap</code> on the top ports (50 by default) with light service detection, T3 timing and a delay between probes'],
    ['Tech fingerprint', 'Soft HTTP checks: PHP and Laravel headers, cookies, CORS, debug pages'],
    ['Subdomains', 'A wordlist plus Certificate Transparency logs, and takeover fingerprints on dangling CNAMEs'],
    ['Origin exposure', 'Whether the origin answers directly, past a CDN or a WAF'],
    ['Path discovery', 'Sensitive paths — <code>.env</code>, backups, Telescope, Horizon, debug bars — and the routes learned from a linked repository'],
    ['Nuclei', 'OWASP, PHP, Laravel and dotenv templates, rate-limited'],
    ['OWASP ZAP', 'A baseline passive scan with spidering; the longest task'],
]) ?>
<h3 id="profiles-repository">Repositories (SAST / SCA)</h3>
<?= table(['Profile', 'Tasks'], [
    ['Quick', '<code>gitleaks_secrets</code>, <code>composer_osv</code>, <code>laravel_php_audit</code>, <code>checkpoint</code>'],
    ['Standard', '+ <code>semgrep_sast</code>, <code>trivy_sca</code>, <code>composer_outdated</code>, <code>laravel_live_pentest</code> (only with linked targets)'],
    ['Deep', '+ <code>checkov_iac</code>'],
]) ?>
<p>The details are on <a href="/docs/repositories/#scan">Repositories</a>. Penetration tests are not a profile: they are <a href="/docs/penetration-tests/">an engagement of their own</a>.</p>

<h2 id="scan-modes">Scan modes</h2>
<p>A target and a repository can be scanned alone or together, when they are <a href="/docs/linked-apps/">linked</a>: <em>Also scan linked repositories</em> on a target, <em>Also deep-scan linked targets</em> on a repository. From the shell, <code>--include-repos</code> and <code>--include-targets</code>.</p>
<p>Scans start when someone starts them — from the panel, <code>hackly:scan</code>, <code>hackly:repo-scan</code> or the API. There is no recurring scan schedule; a deploy pipeline that calls the API after each release is the usual way to scan on a rhythm.</p>

<h2 id="live">Following a scan</h2>
<?= shot('scan-running', 'A running scan: progress, its tasks with their state and duration, and Cancel and Export') ?>
<p>The scan page shows the progress, each task with its state, duration and result count, and the findings as they arrive. It follows the scan while it runs and stops asking the moment it ends. A task that cannot run says why: a missing binary, a timeout, a host that refused. When no queue worker picks the jobs up, the page says so, with the command to start one.</p>
<ul>
  <li><strong>Cancel</strong> stops the tasks that have not finished.</li>
  <li><strong>Run again</strong> repeats the scan with the same profile and options.</li>
  <li><strong>Export</strong> downloads the report as PDF or Markdown: the subject, the profile, each task, and the findings with their evidence.</li>
  <li>A notification arrives when the scan completes or fails.</li>
</ul>
<p>Each scan keeps a snapshot of its own High, Medium and Low counts, so its history stays accurate after later scans change the findings.</p>

<h2 id="limits">Gentle by design</h2>
<p>Hackly scans production hosts that belong to you, so it goes slowly on purpose:</p>
<?= table(['Setting', 'Default', 'What it does'], [
    ['<code>HACKLY_PER_TARGET_PER_MINUTE</code>', '2', 'Tasks started per target per minute'],
    ['<code>HACKLY_GLOBAL_CONCURRENT</code>', '5', 'Tasks queued or running across the workspace'],
    ['<code>HACKLY_JITTER_SECONDS</code>', '5', 'A random delay before each task'],
    ['<code>HACKLY_TASK_SPACING_SECONDS</code>', '10', 'The gap between the tasks of one scan'],
    ['<code>HACKLY_DEEP_COOLDOWN_HOURS</code>', '24', 'Between two Deep scans of the same target'],
    ['<code>HACKLY_QUIET_HOURS_ENABLED</code>', 'false', 'No task starts between <code>HACKLY_QUIET_HOURS_START</code> and <code>_END</code> (in <code>_TZ</code>); they wait'],
]) ?>
<p>Each scanner also has its own timeout, rate and concurrency — Nuclei’s requests per second, nmap’s timing and delay, ZAP’s maximum duration. They are listed in <a href="/docs/configuration/">Configuration</a>. The values in force are on <a href="/docs/scanner-binaries/#scanner-health">Scanner health</a>.</p>

<h2 id="cli">From the shell</h2>
<?= code('php artisan hackly:scan acme.dev --profile=quick
php artisan hackly:scan acme.dev --profile=deep --include-repos --repo-profile=standard
php artisan hackly:repo-scan acme/storefront --profile=deep --include-targets
php artisan hackly:dispatch-due          # re-dispatch tasks left pending, after a worker restart', 'bash') ?>
<?php },
];
