<?php

return [
    'path' => '/docs/configuration/',
    'title' => 'Configuration',
    'h1' => 'Configuration: every setting, in .env',
    'description' => 'Hackly configuration reference: safety (allowlist, private targets, egress IP), rate limits and quiet hours, scanner paths and timeouts, repository scanning, penetration tests, the digest, the scanners’ databases, and updates.',
    'lead' => 'Everything lives in <code>config/hackly.php</code> and <code>config/updates.php</code>, and everything there reads <code>.env</code>. The defaults are safe for a first install; the ones that matter in production are on <a href="/docs/production/">In production</a>.',
    'og' => ['title' => 'Configuration: {every setting}, in .env', 'kicker' => 'Docs · Reference'],
    'body' => function () { ?>

<h2 id="core">Application</h2>
<?= code('APP_URL=https://hackly.acme.dev
APP_TIMEZONE=Europe/Rome           # the digest and the nightly jobs follow it
QUEUE_CONNECTION=database
CACHE_STORE=database
SANCTUM_TOKEN_PREFIX=hk_           # the prefix of API tokens
DB_QUEUE_RETRY_AFTER=1020          # longer than HACKLY_JOB_TIMEOUT
HACKLY_JOB_TIMEOUT=960             # longer than the slowest scanner (ZAP ~900s)', 'dotenv') ?>

<h2 id="safety">Safety</h2>
<?= code('HACKLY_ALLOWLIST_ONLY=false
HACKLY_ALLOWLIST=acme.dev,shop.acme.dev
HACKLY_ALLOW_PRIVATE_TARGETS=true  # false in production
# HACKLY_EGRESS_IP=203.0.113.10    # the scanner IP shown to operators, when it cannot be detected', 'dotenv') ?>

<h2 id="rate-limits">Rate limits and quiet hours</h2>
<?= code('HACKLY_PER_TARGET_PER_MINUTE=2
HACKLY_GLOBAL_CONCURRENT=5
HACKLY_JITTER_SECONDS=5
HACKLY_TASK_SPACING_SECONDS=10
HACKLY_DEEP_COOLDOWN_HOURS=24
HACKLY_QUIET_HOURS_ENABLED=false
HACKLY_QUIET_HOURS_START=0
HACKLY_QUIET_HOURS_END=6
HACKLY_QUIET_HOURS_TZ=UTC', 'dotenv') ?>

<h2 id="binaries">Scanner paths</h2>
<?= code('HACKLY_DIG=dig
HACKLY_WHOIS=whois
HACKLY_NMAP=nmap
HACKLY_NUCLEI=nuclei
HACKLY_ZAP=zap.sh                  # macOS: found in /Applications/ZAP.app by itself
HACKLY_NIKTO=nikto
HACKLY_WPSCAN=wpscan
HACKLY_GIT=git
HACKLY_COMPOSER=composer
HACKLY_SEMGREP=semgrep
HACKLY_TRIVY=trivy
HACKLY_GITLEAKS=gitleaks
HACKLY_CHECKOV=checkov
# HACKLY_BINARY_SEARCH_DIRS=/home/hackly/.local/bin,/opt/tools/bin', 'dotenv') ?>

<h2 id="scanners">Scanner behaviour</h2>
<?= table(['Scanner', 'Settings'], [
    ['nmap', '<code>HACKLY_NMAP_TOP_PORTS</code> (50), <code>HACKLY_NMAP_TIMING</code> (T3), <code>HACKLY_NMAP_DELAY_MS</code> (100), <code>HACKLY_NMAP_TIMEOUT</code> (840)'],
    ['Subdomains', '<code>HACKLY_SUBDOMAIN_TIMEOUT</code>, <code>HACKLY_CT_LOGS_ENABLED</code>'],
    ['Mail and TLS', '<code>HACKLY_MAIL_SECURITY_TIMEOUT</code>, <code>HACKLY_MAIL_CHECK_MTA_STS</code>, <code>HACKLY_SPF_MAX_LOOKUPS</code>, <code>HACKLY_TLS_TIMEOUT</code>'],
    ['Origin and fingerprint', '<code>HACKLY_ORIGIN_EXPOSURE_TIMEOUT</code>, <code>HACKLY_TECH_FINGERPRINT_TIMEOUT</code>'],
    ['Path discovery', '<code>HACKLY_PATH_TIMEOUT</code>, <code>HACKLY_PATH_RATE_LIMIT</code>, <code>HACKLY_PATH_MAX_PATHS</code>, <code>HACKLY_PATH_TAGS</code>'],
    ['Nuclei', '<code>HACKLY_NUCLEI_RATE_LIMIT</code>, <code>HACKLY_NUCLEI_CONCURRENCY</code>, <code>HACKLY_NUCLEI_TIMEOUT</code>, <code>HACKLY_NUCLEI_TAGS</code>, <code>HACKLY_NUCLEI_TEMPLATES</code>, <code>HACKLY_NUCLEI_HOME</code>'],
    ['OWASP ZAP', '<code>HACKLY_ZAP_TIMEOUT</code>, <code>HACKLY_ZAP_MAX_DURATION</code>'],
    ['WPScan and Nikto', '<code>HACKLY_WPSCAN_TIMEOUT</code>, <code>HACKLY_WPSCAN_THROTTLE_MS</code>, <code>HACKLY_WPSCAN_ENUMERATE</code>, <code>HACKLY_WPSCAN_API_TOKEN</code>, <code>HACKLY_NIKTO_TIMEOUT</code>, <code>HACKLY_NIKTO_MAX_TIME</code>'],
]) ?>

<h2 id="repositories">Repository scanning</h2>
<?= code('HACKLY_REPO_WORKSPACE=storage/app/repo-scans
HACKLY_REPO_OUTPUTS=storage/app/repo-scan-outputs
HACKLY_REPO_CLEANUP=true           # remove the clone when the scan is finalized
HACKLY_REPO_CLONE_DEPTH=1
HACKLY_REPO_CLONE_TIMEOUT=300
HACKLY_SEMGREP_CONFIG=p/php
HACKLY_OSV_ENABLED=true
HACKLY_REPO_HIDE_UNREACHABLE=false
HACKLY_REPO_DROP_NOISE=false
HACKLY_REPO_SUPPRESS_RULES=
HACKLY_REPO_SECRET_PLACEHOLDERS=changeme,change-me,your-api-key,your_api_key,xxx,todo,placeholder,example,dummy,test1234,password,secret', 'dotenv') ?>
<p>Each repository tool has a timeout too: <code>HACKLY_SEMGREP_TIMEOUT</code>, <code>HACKLY_TRIVY_TIMEOUT</code>, <code>HACKLY_GITLEAKS_TIMEOUT</code>, <code>HACKLY_CHECKOV_TIMEOUT</code>, <code>HACKLY_COMPOSER_AUDIT_TIMEOUT</code>, <code>HACKLY_LARAVEL_AUDIT_TIMEOUT</code>, <code>HACKLY_CHECKPOINT_TIMEOUT</code>, <code>HACKLY_LARAVEL_LIVE_TIMEOUT</code>, and <code>HACKLY_REPO_JOB_TIMEOUT</code> for the whole job.</p>

<h2 id="pentest">Penetration tests</h2>
<?= code('HACKLY_PENTEST_AUTH_MINUTES=30      # the one-off TXT token, for a target not verified
HACKLY_PENTEST_COOLDOWN_HOURS=6
HACKLY_PENTEST_ZAP_MINUTES=12
HACKLY_PENTEST_ZAP_TIMEOUT=900
HACKLY_PENTEST_NUCLEI_TIMEOUT=900', 'dotenv') ?>

<h2 id="scheduled">The digest and the scanners’ databases</h2>
<?= code('HACKLY_DIGEST_ENABLED=true
HACKLY_DIGEST_TIME=08:00            # Sundays
HACKLY_DIGEST_TIMEZONE=             # empty: APP_TIMEZONE
HACKLY_DB_UPDATE_ENABLED=true
HACKLY_DB_UPDATE_TIME=03:30         # daily: Nuclei templates, the Trivy database, Semgrep rules
HACKLY_DB_UPDATE_TIMEZONE=
HACKLY_DB_UPDATE_TIMEOUT=900', 'dotenv') ?>

<h2 id="mcp">The MCP server</h2>
<p>For AI clients: see <a href="/docs/mcp/">MCP server</a>.</p>
<?= code('HACKLY_MCP_ENABLED=true             # /mcp, /mcp/repositories/{id}, /mcp/targets/{id}
HACKLY_MCP_SCANS=true               # a token that can write may start a scan from an AI client
HACKLY_MCP_PER_MINUTE=120           # requests a minute per person', 'dotenv') ?>

<h2 id="updates">Updates</h2>
<p>The <code>APP_UPDATE_*</code> settings are on <a href="/docs/updates/#configuration">Updates</a>.</p>
<?php },
];
