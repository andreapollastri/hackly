<?php

return [
    'path' => '/docs/scanner-binaries/',
    'title' => 'Scanner binaries',
    'h1' => 'The scanners Hackly runs, and where it finds them',
    'description' => 'The programs Hackly drives — dig, whois, nmap, Nuclei, OWASP ZAP, Nikto, WPScan, git, Composer, Semgrep, Trivy, Gitleaks, Checkov — the two install scripts for Ubuntu, hackly:check-binaries, Scanner health, and the daily refresh of their databases.',
    'lead' => 'Hackly orchestrates; the detection belongs to the scanners. They are ordinary programs on the server, run as the queue worker’s user. Each is optional: a missing one skips its task and says so.',
    'og' => ['title' => 'The scanners Hackly runs, {and where it finds them}', 'kicker' => 'Docs · Operate'],
    'body' => function () { ?>

<h2 id="target">For targets</h2>
<?= table(['Binary', 'Used by', 'Setting'], [
    ['<code>dig</code>, <code>whois</code>', 'DNS / WHOIS, mail security', '<code>HACKLY_DIG</code>, <code>HACKLY_WHOIS</code>'],
    ['<code>nmap</code>', 'Ports, and the penetration test’s port set', '<code>HACKLY_NMAP</code>'],
    ['<code>nuclei</code>', 'Nuclei templates, path discovery, the penetration test', '<code>HACKLY_NUCLEI</code>'],
    ['<code>zap.sh</code>', 'Deep DAST, and a longer pass in a penetration test', '<code>HACKLY_ZAP</code>'],
    ['<code>nikto</code>', 'Web-server checks in a penetration test', '<code>HACKLY_NIKTO</code>'],
    ['<code>wpscan</code>', 'WordPress core, plugins and themes in a penetration test; never a password list', '<code>HACKLY_WPSCAN</code>'],
]) ?>
<p>On macOS, Hackly finds ZAP at <code>/Applications/ZAP.app/Contents/Java/zap.sh</code> by itself.</p>

<h2 id="repository">For repositories</h2>
<?= table(['Binary', 'Used by', 'Setting'], [
    ['<code>git</code>', 'The clone', '<code>HACKLY_GIT</code>'],
    ['<code>composer</code>', '<code>composer audit</code>, <code>composer outdated</code>', '<code>HACKLY_COMPOSER</code>'],
    ['<code>semgrep</code>', 'SAST', '<code>HACKLY_SEMGREP</code>'],
    ['<code>trivy</code>', 'SCA', '<code>HACKLY_TRIVY</code>'],
    ['<code>gitleaks</code>', 'Secrets', '<code>HACKLY_GITLEAKS</code>'],
    ['<code>checkov</code>', 'Infrastructure as code', '<code>HACKLY_CHECKOV</code>'],
]) ?>
<p>OSV, the Laravel audit and Checkpoint are part of Hackly: a repository scan with only git and Composer on the server still finds vulnerable packages, committed secrets in <code>.env</code> and the Laravel misconfigurations.</p>

<h2 id="install">Install on Ubuntu</h2>
<?= code('sudo bash scripts/install-scanner-binaries-ubuntu.sh
sudo bash scripts/install-repo-scanners.sh', 'bash') ?>
<p>Both are for Ubuntu 24.04 and newer, and must run with <code>bash</code> (not <code>sh</code>). They install system-wide — the distribution’s packages, <code>/usr/local/bin</code>, ZAP in <code>/opt/zaproxy</code> with its Java — so the tools are on the PATH of the worker’s user, not trapped in root’s <code>~/.local</code>. <code>SKIP_NUCLEI=1</code>, <code>SKIP_ZAP=1</code>, <code>SKIP_WPSCAN=1</code> and <code>SKIP_NIKTO=1</code> leave a tool out.</p>
<p>Elsewhere, install the same programs with your package manager, Homebrew or their releases. A tool in a directory the worker’s PATH does not include can be named with its full path (<code>HACKLY_SEMGREP=/opt/semgrep/bin/semgrep</code>), or its directory added to <code>HACKLY_BINARY_SEARCH_DIRS</code>, comma-separated — pipx puts Semgrep and Checkov in <code>~/.local/bin</code>, for one.</p>

<h2 id="check">Check them</h2>
<?= term([
    ['c' => 'sudo -u www-data php artisan hackly:check-binaries', 'p' => 'hackly@scanner:~/hackly$'],
    ['o' => [['PHP user: www-data (uid 33)', 'dim']], 'd' => 200],
    ['o' => '+----------+------------+-------------------------+-----------+', 'd' => 40],
    ['o' => '| Binary   | Configured | Resolved                | Available |', 'd' => 40],
    ['o' => '+----------+------------+-------------------------+-----------+', 'd' => 40],
    ['o' => [['| nmap     | nmap       | /usr/bin/nmap           | ', ''], ['yes', 'ok'], ['       |', '']], 'd' => 40],
    ['o' => [['| nuclei   | nuclei     | /usr/local/bin/nuclei   | ', ''], ['yes', 'ok'], ['       |', '']], 'd' => 40],
    ['o' => [['| zap      | zap.sh     | /usr/local/bin/zap.sh   | ', ''], ['yes', 'ok'], ['       |', '']], 'd' => 40],
    ['o' => [['| semgrep  | semgrep    | —                       | ', ''], ['NO', 'err'], ['        |', '']], 'd' => 40],
    ['o' => '+----------+------------+-------------------------+-----------+', 'd' => 40],
    ['o' => [['1 binary/binaries missing. Related scan tasks will fail or soft-fallback.', 'warn']], 'd' => 200],
], ['title' => 'hackly:check-binaries, as the worker']) ?>
<p>Run it <strong>as the worker’s user</strong>: what root can run is not what <code>www-data</code> can. The command exits with an error while anything is missing, so it fits a provisioning script.</p>

<h2 id="scanner-health">Scanner health</h2>
<?= shot('scanner-health', 'Scanner health: missing tools with the command to install them, target and repository scanners, the queue, the scanner databases and the scanner IP') ?>
<p><strong>Settings → Scanner health</strong> is the same check from the panel, as the web server’s user — which is usually the worker’s too. It adds what a check from the shell cannot: whether the queue has a worker and how many jobs wait, when the scanners’ databases were last refreshed, the scanner IP, and every safety setting in force — the DNS gate, the allowlist, private targets, rate limits, spacing and jitter, the deep cooldown, quiet hours. <strong>Re-check</strong> probes the binaries again. <code>GET /api/v1/scanner-health</code> returns the same.</p>

<h2 id="databases">Their databases</h2>
<p>Nuclei’s templates, Trivy’s vulnerability database and Semgrep’s rules age. <code>hackly:update-databases</code> refreshes all three, and the scheduler runs it every day at 03:30 (<code>HACKLY_DB_UPDATE_TIME</code>, in <code>HACKLY_DB_UPDATE_TIMEZONE</code>). The last run is on Scanner health.</p>
<?php },
];
