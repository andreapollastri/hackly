<?php

return [
    'path' => '/docs/quickstart/',
    'title' => 'Quickstart',
    'h1' => 'From a clone to your first scan',
    'description' => 'Install Hackly: PHP 8.6 (8.3 or newer), Composer and git; composer run setup; the first user; the scanners on Ubuntu; a queue worker under Supervisor and the scheduler; MySQL or PostgreSQL; a deploy with Cipi; the demo workspace.',
    'lead' => 'Hackly is a Laravel application: a clone, <code>composer run setup</code>, a user, a queue worker and the scheduler. The scanners it drives are separate programs; two scripts install them on Ubuntu.',
    'og' => ['title' => 'From a clone to {your first scan}', 'kicker' => 'Docs · Quickstart'],
    'body' => function () { ?>

<?= install_player(false) ?>

<h2 id="requirements">Requirements</h2>
<?= table(['', 'What', 'Notes'], [
    ['PHP', '8.6 (8.3 or newer)', 'with the usual Laravel extensions, plus <code>sqlite3</code>, <code>pdo_mysql</code> or <code>pdo_pgsql</code> for your database'],
    ['Composer', '2.x', 'also used by the repository scanners (<code>composer audit</code>, <code>composer outdated</code>)'],
    ['git', 'any recent', 'for repository clones and for the updates'],
    ['Database', 'SQLite, MySQL, MariaDB or PostgreSQL', 'SQLite is the default and is enough for one team'],
    ['A queue worker', '<code>php artisan queue:work</code>', 'every scanner runs as a queued job: without a worker, nothing scans'],
    ['The scheduler', '<code>schedule:run</code> every minute', 'the Sunday digest, the scanners’ databases, output cleanup and the updates'],
    ['Node.js', 'not needed', 'the panel ships built in <code>public/build</code>; npm is only for working on the panel itself'],
]) ?>
<p>The scanners — <code>dig</code>, <code>whois</code>, <code>nmap</code>, <code>nuclei</code>, <code>zap.sh</code>, <code>nikto</code>, <code>wpscan</code>, <code>semgrep</code>, <code>trivy</code>, <code>gitleaks</code>, <code>checkov</code> — are optional one by one: a missing binary skips its task and says which one, and the rest of the scan runs. See <a href="/docs/scanner-binaries/">Scanner binaries</a>.</p>

<h2 id="install">Install</h2>
<?= code('git clone https://github.com/andreapollastri/hackly.git
cd hackly
composer run setup', 'bash') ?>
<p><code>composer run setup</code> installs the dependencies, writes <code>.env</code> from <code>.env.example</code>, generates <code>APP_KEY</code>, creates <code>database/database.sqlite</code> and migrates. For production, install without the development packages:</p>
<?= code('composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
php artisan migrate --force', 'bash') ?>
<?= callout('<p><strong>Keep <code>APP_KEY</code>.</strong> It encrypts the GitHub tokens and the two-factor secrets at rest. A new key makes them unreadable: tokens have to be added again, and two-factor reset with <code>hackly:user --reset-2fa</code>.</p>', 'warn') ?>

<h3 id="install-database">MySQL, MariaDB or PostgreSQL</h3>
<p>Set the connection in <code>.env</code> before migrating:</p>
<?= code('DB_CONNECTION=mysql        # or mariadb, pgsql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hackly
DB_USERNAME=hackly
DB_PASSWORD=…', 'dotenv') ?>
<p>The queue and the cache use the database too (<code>QUEUE_CONNECTION=database</code>, <code>CACHE_STORE=database</code>): there is no Redis or Horizon to run.</p>

<h2 id="first-user">The first user</h2>
<?= code('php artisan hackly:user you@acme.dev --name="Maria Rossi" --generate', 'bash') ?>
<p>The password is generated and printed once; <code>--password=…</code> sets one instead (twelve characters or more), and without either the command asks. Every user administers the whole workspace: there are no roles. Sign in, then turn on two-factor authentication from <strong>Profile &amp; security</strong> — see <a href="/docs/users-and-two-factor/">Users &amp; two-factor</a>.</p>
<p><code>php artisan migrate --seed</code> creates <code>admin@hackly.test</code> with the password <code>password</code> instead: convenient on a laptop, and the first thing to change anywhere else.</p>

<h2 id="scanners">The scanners</h2>
<p>On Ubuntu, two scripts install everything system-wide, where the queue worker’s user can run it:</p>
<?= code('sudo bash scripts/install-scanner-binaries-ubuntu.sh   # dig, whois, nmap, nuclei, nikto, wpscan, ZAP
sudo bash scripts/install-repo-scanners.sh             # semgrep, trivy, gitleaks, checkov
sudo -u www-data php artisan hackly:check-binaries', 'bash') ?>
<p>Run the check as the user of the worker (here <code>www-data</code>): a tool installed in root’s home is not on the worker’s PATH. The same table is in the panel at <strong>Settings → Scanner health</strong>.</p>

<h2 id="worker">A worker and the scheduler</h2>
<p>Keep one worker running. With Supervisor:</p>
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
<p>The timeout must outlast the slowest scanner (ZAP, about fifteen minutes): <code>HACKLY_JOB_TIMEOUT=960</code> and <code>DB_QUEUE_RETRY_AFTER=1020</code> are the defaults to match. Then the scheduler, every minute, as the same user:</p>
<?= code('* * * * * cd /var/www/hackly && php artisan schedule:run >> /dev/null 2>&1', 'text', 'crontab -u www-data -e') ?>
<p>A web server in front — Nginx or Caddy with PHP-FPM, pointing at <code>public/</code> — and Hackly is up. Set <code>APP_URL</code> to its address, and a real mailer for the email codes and the digest. The checklist is in <a href="/docs/production/">In production</a>.</p>

<h3 id="cipi">With Cipi</h3>
<p><a href="https://cipi.sh/">Cipi</a> provisions the server, the PHP version, the database, the worker, the scheduler and HTTPS, and deploys from the repository. Create a Laravel app pointing at <code>andreapollastri/hackly</code>, then run the scanner scripts once on that server. A deploy with releases is one of the two layouts Hackly can <a href="/docs/updates/">update itself</a> on.</p>

<h2 id="first-scan">Your first scan</h2>
<ol class="numbered">
  <li><strong>Add a target.</strong> <em>Targets → Add target</em>, and a domain you control. A pasted URL is reduced to its host.</li>
  <li><strong>Publish the TXT record</strong> the target page shows, at your DNS provider. Allowlist the scanner IP shown beside it if the host drops unknown clients.</li>
  <li><strong>Check DNS now.</strong> When the record is found, the target is verified and <em>Start scan</em> unlocks.</li>
  <li><strong>Start a scan</strong> with the Standard profile. Each scanner appears as a task and finishes on its own; the page follows them.</li>
  <li><strong>Triage</strong> the findings, High first. <a href="/docs/how-it-works/">How it works</a> follows one of them to the fix.</li>
</ol>

<h2 id="try-it">Try it on a laptop</h2>
<?= code('composer run setup
php artisan db:seed                         # admin@hackly.test / password
php artisan db:seed --class=DemoSeeder      # a fictional workspace: Acme, its domains, repositories, scans and findings
composer run dev                            # the server, a queue listener and the logs', 'bash') ?>
<p>The demo workspace is what the screenshots of this site show: every name, domain and finding in it is invented. <code>composer run dev</code> also starts Vite, for working on the panel; that needs <code>npm install</code> first.</p>
<?php },
];
