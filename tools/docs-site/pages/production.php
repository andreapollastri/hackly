<?php

return [
    'path' => '/docs/production/',
    'title' => 'In production',
    'h1' => 'Running Hackly in production',
    'description' => 'The production checklist for Hackly: environment, HTTPS, a real mailer, the worker and its timeout, the scheduler, the scanners as the worker’s user, the egress IP, the allowlist and private targets, backups and updates.',
    'lead' => 'A scanner holds the map of what is exposed and the tokens that read your code. Run it like the sensitive application it is.',
    'og' => ['title' => 'Running Hackly {in production}', 'kicker' => 'Docs · Operate'],
    'body' => function () { ?>

<h2 id="checklist">The checklist</h2>
<ol class="numbered">
  <li><strong><code>APP_ENV=production</code>, <code>APP_DEBUG=false</code></strong>, and <code>APP_URL</code> set to the real HTTPS address. Serve only over HTTPS; Hackly sends HSTS on secure requests.</li>
  <li><strong>A real mailer</strong> (<code>MAIL_MAILER=smtp</code>, or your provider’s) and <code>MAIL_FROM_ADDRESS</code>: two-factor codes by email and the Sunday digest depend on it.</li>
  <li><strong>Change or remove the seeded admin.</strong> <code>admin@hackly.test</code> / <code>password</code> exists only if you ran <code>db:seed</code>; create real users with <code>hackly:user</code>, and turn on two-factor for everyone.</li>
  <li><strong>One persistent worker</strong> under Supervisor or systemd, <code>--timeout=960</code>, with <code>HACKLY_JOB_TIMEOUT=960</code> and <code>DB_QUEUE_RETRY_AFTER=1020</code>.</li>
  <li><strong>The scheduler</strong> every minute: the digest, output cleanup, the scanners’ databases and the updates.</li>
  <li><strong>The scanners</strong> installed with the two scripts, then <code>hackly:check-binaries</code> as the worker’s user.</li>
  <li><strong><code>HACKLY_EGRESS_IP</code></strong> set to the address operators should allowlist, if the server has more than one or sits behind NAT.</li>
  <li><strong><code>HACKLY_ALLOW_PRIVATE_TARGETS=false</code></strong>, and <code>HACKLY_ALLOWLIST_ONLY=true</code> with an explicit allowlist when the set of domains is known.</li>
  <li><strong>GitHub tokens only through the panel</strong> (or the API): they are encrypted at rest there, nowhere else.</li>
  <li><strong>Back up</strong> the database and <code>.env</code> — <code>APP_KEY</code> decrypts the tokens and the two-factor secrets.</li>
  <li><strong>Install from a git clone or a deploy with releases</strong> (Cipi, Deployer), so Hackly can <a href="/docs/updates/">update itself</a>; give the scheduler’s user <code>git</code>, <code>composer</code> and the database client tools.</li>
</ol>

<h2 id="supervisor">The worker under Supervisor</h2>
<?= code('[program:hackly-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/hackly/artisan queue:work --timeout=960 --tries=1 --sleep=3
directory=/var/www/hackly
user=www-data
numprocs=1
autostart=true
autorestart=true
stopwaitsecs=1000
redirect_stderr=true
stdout_logfile=/var/www/hackly/storage/logs/worker.log', 'text', '/etc/supervisor/conf.d/hackly-worker.conf') ?>
<p>One worker is enough for a team: the rate limits keep a few tasks in flight at a time anyway. More workers make sense when many targets are scanned at once; raise <code>HACKLY_GLOBAL_CONCURRENT</code> with them.</p>

<h2 id="disk">Disk</h2>
<p>Raw scanner output is kept in <code>storage/app</code> for fourteen days, then removed by <code>hackly:cleanup-outputs</code>, which the scheduler runs every hour. Repository clones are removed when their scan finishes. Nuclei and Semgrep keep their templates and rules in <code>storage/app/nuclei-home</code> and <code>storage/app/semgrep-home</code>, Trivy its database in its cache directory.</p>

<h2 id="network">Network</h2>
<p>Scans leave from the server’s address: targets must be reachable from it, and their firewalls may need it allowlisted. The panel needs inbound HTTPS only. Outbound, the worker reaches the targets, GitHub, the OSV and Packagist APIs, and the scanners’ update servers for their databases.</p>
<?php },
];
