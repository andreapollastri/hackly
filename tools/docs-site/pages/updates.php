<?php

return [
    'path' => '/docs/updates/',
    'title' => 'Updates',
    'h1' => 'Hackly keeps itself up to date',
    'description' => 'Self-updates in Hackly: the stable and beta channels, the nightly update, Update to and Force update, what each update does (backup, build, composer, migrate, caches, workers, boot check, rollback), the two kinds of install, configuration and app:update.',
    'lead' => 'Hackly installs the newest build of its channel every night, with a database backup before and a rollback if anything fails. Every user can update it: there are no roles.',
    'og' => ['title' => 'Hackly {keeps itself} up to date', 'kicker' => 'Docs · Operate'],
    'body' => function () { ?>

<?= shot('updates', 'Settings, Updates: the installed release and build, the newest release, automatic updates every night at 04:00, and the channel') ?>
<p><strong>Settings → Updates</strong> shows the installed release (the <code>VERSION</code> file) and build, the newest build of the channel, the nightly update and the last run with its log.</p>

<h2 id="channels">Channels</h2>
<?= table(['Channel', 'Installs'], [
    ['Stable (default)', 'Release tags — <code>2.0.0</code>, also <code>v2.0.0</code> or <code>2.0</code> — and nothing in between'],
    ['Beta', 'Every new commit on <code>main</code>, before it becomes a release'],
]) ?>
<p>An update never goes backwards: a build is installed only when it contains the installed commit. Back on stable after beta, Hackly keeps its <code>main</code> build until a release contains it. <strong>Force update</strong> reinstalls the newest build of the channel, or installs it when its history differs; it never installs an older one.</p>

<h2 id="what-an-update-does">What an update does</h2>
<ol class="numbered">
  <li>Backs up the database — SQLite, MySQL, MariaDB or PostgreSQL.</li>
  <li>Installs the build: in place for a git checkout (in maintenance mode), or next to the running release for a deploy.</li>
  <li>Runs <code>composer install --no-dev</code>. The panel comes built with the release, so there is no Node step; a commit without <code>public/build</code> is built with npm when <code>APP_UPDATE_ASSETS</code> allows it.</li>
  <li>Migrates, rebuilds the caches, restarts the queue workers.</li>
  <li>Checks that the application boots.</li>
</ol>
<p>If a step fails, the previous code and the database come back. The newest five backups are kept in <code>storage/app/updates/backups</code>, the full log in <code>storage/app/updates/update.log</code>.</p>
<p><strong>Update to …</strong> and <strong>Force update</strong> start within a minute; with automatic updates on, the nightly run is at <code>APP_UPDATE_TIME</code> (04:00). Both start from the scheduler, so it has to be running:</p>
<?= code('* * * * * cd /var/www/hackly && php artisan schedule:run >> /dev/null 2>&1', 'text', 'crontab — the user that runs Hackly') ?>

<h2 id="installs">Two kinds of install</h2>
<ul>
  <li><strong>A git checkout</strong> (<code>git clone</code>): the build is checked out in place, detached, in maintenance mode while it is built and migrated. Tracked files changed by hand stop the update; Force update discards them.</li>
  <li><strong>A deploy with releases</strong> (<code>releases/</code>, <code>current</code>, <code>shared/</code>, as Cipi and Deployer make them): the build goes into <code>releases/&lt;build&gt;</code> next to the running one and shares its <code>.env</code> and <code>storage</code>. <code>current</code> points at it once it is migrated, and Cipi’s workers restart on it. Of its own releases, Hackly keeps the live one, the previous one and one more.</li>
</ul>
<p>Anything else shows a notice on the page: update it the way it was installed. Updates are on by default only with <code>APP_ENV=production</code>; a local checkout is updated with git. The user that runs the scheduler needs <code>git</code>, <code>composer</code> and the database client (<code>mysqldump</code> and <code>mysql</code>, or <code>pg_dump</code> and <code>psql</code>) on its PATH.</p>

<h2 id="configuration">Configuration</h2>
<?= code('# Default: on when APP_ENV=production
APP_UPDATES=true
APP_UPDATE_REPOSITORY=https://github.com/andreapollastri/hackly.git

# Until changed on the Updates page
APP_UPDATE_CHANNEL=stable
APP_UPDATE_AUTO=true

# The nightly update, in the application timezone
APP_UPDATE_TIME=04:00
# A database backup before every update
APP_UPDATE_BACKUP=true
# Build the panel with npm when a build does not carry it (releases always do)
APP_UPDATE_ASSETS=true

# Empty: found on the PATH (PHP: the one running the update)
# APP_UPDATE_PHP=/usr/bin/php8.4
# APP_UPDATE_COMPOSER=/usr/local/bin/composer
# APP_UPDATE_NPM=/usr/bin/npm
# APP_UPDATE_GIT=git', 'dotenv') ?>

<h2 id="cli">From the shell</h2>
<?= table(['Command', 'Purpose'], [
    ['<code>app:update status</code>', 'Channel, installed and newest builds, last run'],
    ['<code>app:update check</code>', 'Look for a newer build now'],
    ['<code>app:update apply</code>', 'Update now. <code>--force</code> as on the page; <code>--auto</code> is the nightly run, which does nothing while automatic updates are off'],
    ['<code>app:update channel stable|beta</code>', 'Switch channel'],
    ['<code>app:update auto on|off</code>', 'The nightly update'],
    ['<code>app:update pending</code>', 'Run by the scheduler every minute: starts the update asked for on the page'],
]) ?>
<p>Coming from 1.x? See <a href="/docs/upgrading/">Upgrading to 2.0</a>.</p>
<?php },
];
