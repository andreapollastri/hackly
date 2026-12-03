<?php

return [
    'path' => '/docs/commands/',
    'title' => 'Commands',
    'h1' => 'Every command, from the shell',
    'description' => 'The Artisan commands of Hackly: hackly:user, hackly:scan, hackly:repo-scan, hackly:token, hackly:check-binaries, hackly:digest, hackly:update-databases, hackly:cleanup-outputs, hackly:dispatch-due, app:update, and the worker and scheduler.',
    'lead' => 'Everything the panel does to start work can be done from the shell too — useful in provisioning scripts, cron jobs and the first minutes of an install.',
    'og' => ['title' => 'Every command, {from the shell}', 'kicker' => 'Docs · Reference'],
    'body' => function () { ?>

<?= table(['Command', 'Purpose'], [
    ['<code>hackly:user {email}</code>', 'Create a user, or change the password of one. <code>--name=</code>, <code>--password=</code>, <code>--generate</code> (print a random one, once), <code>--reset-2fa</code>'],
    ['<code>hackly:scan {target}</code>', 'Scan a verified target, by domain or UUID. <code>--profile=quick|standard|deep</code>, <code>--include-repos</code>, <code>--repo-profile=</code>'],
    ['<code>hackly:repo-scan {repository}</code>', 'Scan a repository, by <code>owner/name</code> or UUID. <code>--profile=</code>, <code>--include-targets</code>, <code>--target-profile=deep</code>'],
    ['<code>hackly:token {email}</code>', 'Issue a personal API token, shown once. <code>--ability=full|write|read</code>, <code>--name=</code>'],
    ['<code>hackly:check-binaries</code>', 'Which scanners the current user can run; fails while one is missing'],
    ['<code>hackly:digest</code>', 'Send the weekly digest now; <code>--dry-run</code> prints it'],
    ['<code>hackly:update-databases</code>', 'Refresh Nuclei templates, the Trivy database and Semgrep rules; <code>--only=nuclei,trivy,semgrep</code>. Daily at 03:30'],
    ['<code>hackly:cleanup-outputs</code>', 'Delete raw scanner output older than <code>--days=14</code>. Hourly'],
    ['<code>hackly:dispatch-due</code>', 'Dispatch scan tasks left pending — after a worker was down. <code>--limit=20</code>'],
    ['<code>app:update …</code>', '<code>status</code>, <code>check</code>, <code>apply [--force]</code>, <code>channel stable|beta</code>, <code>auto on|off</code>. See <a href="/docs/updates/#cli">Updates</a>'],
    ['<code>queue:work</code>', 'Runs the scans. Keep one running'],
    ['<code>schedule:run</code> / <code>schedule:work</code>', 'The digest, cleanup, the scanners’ databases and the updates'],
]) ?>

<h2 id="examples">Examples</h2>
<?= code('# a new server: a user, a token for CI, the scanners checked as the worker
php artisan hackly:user ops@acme.dev --name="Ops" --generate
php artisan hackly:token ops@acme.dev --name=ci --ability=read
sudo -u www-data php artisan hackly:check-binaries

# after a deploy: scan the domain and its code
php artisan hackly:scan acme.dev --profile=standard --include-repos

# a quiet Sunday
php artisan hackly:digest --dry-run', 'bash') ?>
<p>Scans start only when asked — from here, the panel or the <a href="/docs/api/">API</a>. There is no recurring scan schedule.</p>
<?php },
];
