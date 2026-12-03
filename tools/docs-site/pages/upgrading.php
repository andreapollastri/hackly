<?php

return [
    'path' => '/docs/upgrading/',
    'title' => 'Upgrading to 2.0',
    'h1' => 'Upgrading from 1.x to 2.0',
    'description' => 'How to move a Hackly 1.x installation to 2.0: automatic for a git checkout or a deploy with releases, three commands otherwise. No data migration; two-factor, tokens and links keep working.',
    'lead' => '2.0 changes the panel, not the data. An installation that updates itself moves on the stable channel when 2.0.0 is released; any other is three commands.',
    'og' => ['title' => 'Upgrading {from 1.x to 2.0}', 'kicker' => 'Docs · Start'],
    'body' => function () { ?>

<h2 id="automatic">If Hackly updates itself</h2>
<p>A git checkout or a deploy with <code>releases/</code> and <code>current</code> (Cipi, Deployer) on 1.0.0 or newer updates itself. On the stable channel it installs 2.0.0 the night after the release, or within a minute of <strong>Update to 2.0.0</strong> on <em>Settings → Updates</em>. As for any update: a database backup first, then the build, <code>composer install --no-dev</code>, the migrations, the caches, a restart of the workers, and a check that the app boots; if a step fails, 1.x and its database come back. See <a href="/docs/updates/">Updates</a>.</p>
<p>Nothing to build: 2.0 ships its panel compiled in <code>public/build</code>, so the updater needs neither Node nor npm.</p>

<h2 id="by-hand">By hand</h2>
<?= code('php artisan down
git fetch --tags && git checkout 2.0.0      # or pull, or redeploy — the way you installed it
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan optimize
php artisan queue:restart
php artisan up', 'bash') ?>
<p>Back up the database first if you are not on SQLite with a copy of <code>database/database.sqlite</code> at hand.</p>

<h2 id="what-carries-over">What carries over</h2>
<?= table(['', 'In 2.0'], [
    ['Targets, repositories, scans, findings, penetration tests', 'unchanged — the database is the same'],
    ['GitHub tokens', 'unchanged, encrypted with the same <code>APP_KEY</code>'],
    ['Two-factor', 'keeps working: the authenticator-app secret, the recovery codes and the email setting are read from the columns 1.x wrote'],
    ['API tokens', 'unchanged: <code>hk_…</code> tokens and their abilities'],
    ['Addresses', '<code>/targets</code>, <code>/repositories</code>, <code>/scans</code>, <code>/findings</code>, <code>/penetration-tests</code>, <code>/compliance</code>, <code>/updates</code> are where they were; public finding links (<code>/f/…</code>) keep working'],
    ['Notifications', 'kept, and shown in the new bell'],
    ['<code>.env</code> and <code>config/hackly.php</code>', 'unchanged; nothing to add'],
]) ?>

<h2 id="check">Three things to check</h2>
<ol class="numbered">
  <li><strong>PHP 8.3 or newer</strong> for the user that runs the update and the worker. 2.0 installs on 8.3, 8.4 and 8.5.</li>
  <li><strong>Leftovers of Filament.</strong> A git checkout drops the files Filament published (<code>public/css/filament</code>, <code>public/js/filament</code>, <code>public/fonts/filament</code>) by itself. A copy unpacked by hand keeps them: delete them, they are no longer served by anything.</li>
  <li><strong>A custom theme or page</strong> you added to the Filament panel does not carry over: the panel is a different program. Your data does.</li>
</ol>
<p>You may be asked to sign in again after the update; two-factor asks for its code as before.</p>

<h2 id="before-1-0">Older than 1.0.0?</h2>
<p>Versions before 1.0.0 have no updater. Update by hand once, as above, and add the scheduler: from then on Hackly updates itself.</p>
<?php },
];
