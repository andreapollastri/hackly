<?php

return [
    'path' => '/docs/whats-new/',
    'title' => 'What’s new in 2.0',
    'nav' => 'What’s new',
    'h1' => 'Hackly 2.0: a new panel, the same data',
    'description' => 'Hackly 2.0 replaces the Filament panel with a new interface on Inertia, React and shadcn/ui: a command palette, live scans, bulk triage, rebuilt sign-in and two-factor, a users page, and updated dependencies. No data migration.',
    'lead' => 'Hackly 2.0 is a new interface on the same engine and the same database. The scanners, the parsers, the queue, the API and the updater are the ones of 1.x; everything you look at and click is new.',
    'og' => ['title' => 'Hackly 2.0: {a new panel}, the same data', 'kicker' => 'Docs · What’s new'],
    'body' => function () { ?>

<?= shot('dashboard', 'The Overview of Hackly 2.0: open issues with their trend, new issues by day and severity, open issues by scanner, and what needs attention', ['eager' => true]) ?>

<h3 id="v2-1">New in 2.1</h3>
<div class="defs">
  <dl><dt>Single sign-on</dt><dd>Any OpenID Connect provider — Checkin, Entra ID, Google, Okta, Keycloak and more — and single sign-on only. See <a href="/docs/single-sign-on/">Single sign-on</a>.</dd></dl>
  <dl><dt>Passkeys</dt><dd>Sign in without a password, or use a passkey as the second factor beside the authenticator app, recovery codes and codes by email.</dd></dl>
  <dl><dt>Audit log</dt><dd>Sign-ins, failures, second factors and the changes people make, with filters, CSV export and GDPR rules. See <a href="/docs/audit-log/">Audit log</a>.</dd></dl>
  <dl><dt>The sign-in page of the family</dt><dd>The form on one side and, from 1024px, a dark panel in Hackly's new fuchsia with the motto <em>Scan it. Fix what matters.</em> It fits the window at any size, a 13&Prime; laptop included.</dd></dl>
</div>

<h2 id="panel">A new panel, on shadcn/ui</h2>
<p>The Filament panel of 1.x is gone. Hackly 2.0 is a single-page application on <strong>Inertia 3 and React 19</strong>, with components from <a href="https://ui.shadcn.com/">shadcn/ui</a> on Tailwind CSS 4: minimal, dense where a list needs to be, and designed screen by screen in light and dark. Laravel still renders every page’s data; there is no separate front-end API to keep in step.</p>
<ul>
  <li><strong>Light, dark or the system’s</strong>, from the user menu — charts included.</li>
  <li><strong>A sidebar that collapses</strong> to icons, with the count of open findings beside <em>Findings</em>.</li>
  <li><strong>Built and committed.</strong> The compiled panel ships in <code>public/build</code>: installing or updating Hackly needs PHP and Composer, not Node.</li>
</ul>

<h2 id="command-palette">⌘K, everywhere</h2>
<p><kbd>⌘</kbd> <kbd>K</kbd> (or <kbd>Ctrl</kbd> <kbd>K</kbd>) opens a palette that finds targets, repositories, penetration tests, and findings by title or CVE; jumps to every page of the panel; and starts the common actions — add a target, add a repository, a new penetration test.</p>
<?= shot('command', 'The command palette searching for acme: targets, repositories and findings') ?>

<h2 id="live">Live where it matters</h2>
<p>A running scan updates in place — progress, tasks, durations, counts — and the page stops asking the server the moment the scan ends. Starting, cancelling and running a scan again happen without leaving the page; a toast says what happened.</p>

<h2 id="findings">Findings, faster to triage</h2>
<ul>
  <li>A finding opens <strong>beside the list</strong>, with triage buttons at the top, so the list keeps its place.</li>
  <li><strong>Bulk triage</strong>: select rows, acknowledge, fix or dismiss them at once, with one note for all.</li>
  <li><strong>Filters</strong> by severity, scanner, target, repository and reachability, a search on the title and CVE, sorting, and passed checks on request — all in the address, so a filtered list can be shared.</li>
  <li><strong>CSV export</strong> of exactly what the filters show.</li>
</ul>

<h2 id="notifications">Notifications</h2>
<p>The bell counts what you have not read: a scan that finished (with its High, Medium and Low) or failed, and the weekly digest. Mark one or all as read, or clear them. Notifications written by 1.x show up there too.</p>

<h2 id="sign-in">Sign-in and two-factor, rebuilt</h2>
<ul>
  <li>Five wrong passwords in a minute pause sign-in for that address and email.</li>
  <li>Two-factor with an <strong>authenticator app</strong> (TOTP; a code is accepted once) or a <strong>code by email</strong> (valid ten minutes, stored hashed, at most five per ten minutes), and <strong>recovery codes</strong>.</li>
  <li>The secrets are stored as 1.x stored them: two-factor turned on in 1.x keeps working in 2.0, without enrolling again.</li>
  <li>Conservative security headers on every response: no framing, no sniffing, a strict referrer, no camera or microphone.</li>
</ul>

<h2 id="users">Users, from the panel and the shell</h2>
<p><strong>Settings → Users</strong> adds and removes people. <code>php artisan hackly:user</code> does it from the shell, resets a forgotten password, and with <code>--reset-2fa</code> turns two-factor off for someone who lost their phone. See <a href="/docs/users-and-two-factor/">Users &amp; two-factor</a>.</p>

<h2 id="under-the-hood">Under the hood</h2>
<?= table(['', '1.x', '2.0'], [
    ['Panel', 'Filament 5, Livewire', 'Inertia 3, React 19, shadcn/ui, Tailwind CSS 4'],
    ['Laravel', '13', '13.45'],
    ['PHP', '8.3+ in composer.json, 8.4 in the lock', '8.3+, and the lock installs on 8.3 (Symfony 7.4 LTS)'],
    ['Two-factor', 'Filament’s', 'Hackly’s own, on the same columns'],
    ['Updates', 'no build step', 'no build step: the panel ships built'],
    ['Tests', 'PHPUnit 12', 'PHPUnit 12, with the panel’s pages and sign-in covered'],
]) ?>
<p>Checkpoint 1.3, the Cipi agent 2.1, Sanctum 4.5 and the development tools moved up too. The docs site you are reading was rebuilt as well, with the screens of 2.0 in motion.</p>

<h2 id="unchanged">What did not change</h2>
<p>The database, the scanners and their parsers, the profiles, the DNS gate, the penetration tests, compliance, the digest, the <a href="/docs/api/">API</a> and its tokens, the commands, the configuration and the updater. A script that drives Hackly through <code>/api/v1</code> or <code>php artisan hackly:*</code> works as it did.</p>

<?= callout('<p><strong>Coming from 1.x?</strong> <a href="/docs/upgrading/">Upgrading to 2.0</a> has the three things to check.</p>', 'tip') ?>
<?php },
];
