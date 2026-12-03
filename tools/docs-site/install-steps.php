<?php

/**
 * The installation, step by step, as the commands print it: the terminals of the home page and of the Quickstart.
 * When a command changes what it prints, change it here too.
 */

$ok = static fn (string $t, int $d = 120): array => ['o' => [['  ✓ ', 'ok'], [$t, '']], 'd' => $d];
$dim = static fn (string $t, int $d = 60): array => ['o' => [[$t, 'dim']], 'd' => $d];

return [
    [
        'title' => 'Step 1 — Clone and set up',
        'label' => 'Clone and set up',
        'text' => 'PHP 8.3+, Composer and git. <code>composer run setup</code> installs, writes <code>.env</code>, makes the key and migrates SQLite.',
        'script' => [
            ['c' => 'git clone https://github.com/andreapollastri/hackly.git && cd hackly'],
            $dim("Cloning into 'hackly'…", 400),
            ['c' => 'composer run setup', 'p' => 'hackly@scanner:~/hackly$'],
            ['bar' => 'Installing dependencies from lock file', 'ms' => 1500],
            $ok('.env written from .env.example'),
            ['o' => [['   INFO  ', 'cyan'], ['Application key set successfully.', '']], 'd' => 200],
            ['o' => [['   INFO  ', 'cyan'], ['Running migrations.', '']], 'd' => 300],
            ['bar' => 'migrate', 'ms' => 900],
        ],
    ],
    [
        'title' => 'Step 2 — The first user',
        'label' => 'Create the first user',
        'text' => 'Every user administers the workspace. A generated password is shown once; turn on two-factor after the first sign-in.',
        'script' => [
            ['c' => 'php artisan hackly:user you@acme.dev --name="Maria Rossi" --generate', 'p' => 'hackly@scanner:~/hackly$'],
            ['o' => [['Created you@acme.dev.', 'ok']], 'd' => 300],
            ['o' => [['Password: ', ''], ['q7Lp!t2Vw#9nRx4Ke8Zs', 'warn'], [' (shown once)', 'dim']], 'd' => 120],
        ],
    ],
    [
        'title' => 'Step 3 — The scanners',
        'label' => 'Install the scanners',
        'text' => 'Two scripts for Ubuntu put nmap, Nuclei, ZAP, Nikto, WPScan, Semgrep, Trivy, Gitleaks and Checkov on the PATH of every user.',
        'script' => [
            ['c' => 'sudo bash scripts/install-scanner-binaries-ubuntu.sh', 'p' => 'hackly@scanner:~/hackly$'],
            ['bar' => 'dig, whois, nmap, nuclei, nikto, wpscan, zap', 'ms' => 1700],
            ['c' => 'sudo bash scripts/install-repo-scanners.sh', 'p' => 'hackly@scanner:~/hackly$'],
            ['bar' => 'semgrep, trivy, gitleaks, checkov', 'ms' => 1500],
            ['c' => 'sudo -u www-data php artisan hackly:check-binaries', 'p' => 'hackly@scanner:~/hackly$'],
            $dim('PHP user: www-data (uid 33)', 120),
            ['o' => [['  nmap      ', ''], ['/usr/bin/nmap', 'dim'], ['            yes', 'ok']], 'd' => 50],
            ['o' => [['  nuclei    ', ''], ['/usr/local/bin/nuclei', 'dim'], ['    yes', 'ok']], 'd' => 50],
            ['o' => [['  zap       ', ''], ['/usr/local/bin/zap.sh', 'dim'], ['    yes', 'ok']], 'd' => 50],
            ['o' => [['  semgrep   ', ''], ['/usr/local/bin/semgrep', 'dim'], ['   yes', 'ok']], 'd' => 50],
            ['o' => [['  trivy     ', ''], ['/usr/local/bin/trivy', 'dim'], ['     yes', 'ok']], 'd' => 50],
            ['o' => [['All configured binaries are available.', 'ok']], 'd' => 250],
        ],
    ],
    [
        'title' => 'Step 4 — A worker and the scheduler',
        'label' => 'Start a worker and the scheduler',
        'text' => 'Scans are queued jobs: one <code>queue:work</code> kept up by Supervisor, and the scheduler every minute for the digest, the scanner databases and the updates.',
        'script' => [
            ['c' => 'sudo supervisorctl status hackly-worker:*', 'p' => 'hackly@scanner:~/hackly$'],
            ['o' => [['hackly-worker:hackly-worker_00   ', ''], ['RUNNING', 'ok'], ['   pid 4127, uptime 0:00:12', 'dim']], 'd' => 400],
            ['c' => '(crontab -l; echo "* * * * * cd $PWD && php artisan schedule:run") | crontab -', 'p' => 'hackly@scanner:~/hackly$'],
            $ok('the scheduler runs every minute', 200),
        ],
    ],
    [
        'title' => 'Step 5 — Your first scan',
        'label' => 'Verify a domain, scan it',
        'text' => 'Add the domain, publish the TXT record Hackly shows, check it. Then a scan, from the panel or from the shell.',
        'script' => [
            ['c' => 'dig +short TXT acme.dev'],
            ['o' => [['"hackly-verify=Qm7vT2xLp9RkW4sZ8bNc3HfJ6yDa1GtE5uVo0KiX"', 'key']], 'd' => 500],
            ['c' => 'php artisan hackly:scan acme.dev --profile=standard --include-repos', 'p' => 'hackly@scanner:~/hackly$'],
            ['o' => [['Scan 9e2b6c41-0d7a-4f1e-b8c3-5a2f9d1e7c60 started — 9 job(s) dispatched to the queue.', 'ok']], 'd' => 500],
            ['o' => [['1 linked repo scan(s) queued.', 'ok']], 'd' => 200],
        ],
    ],
];
