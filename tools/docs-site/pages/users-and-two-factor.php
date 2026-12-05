<?php

return [
    'path' => '/docs/users-and-two-factor/',
    'title' => 'Users & two-factor',
    'nav' => 'Users & two-factor',
    'h1' => 'Users, passwords and two-factor',
    'description' => 'People in Hackly: every user administers the workspace; adding and removing users from the panel or with hackly:user; passwords; two-factor with an authenticator app, a passkey, a code by email and recovery codes; sign-in throttling; resetting a lost device.',
    'lead' => 'Hackly has no roles: everyone who can sign in can scan, triage, add tokens and update it. So who can sign in — and how — is the whole access model.',
    'og' => ['title' => 'Users, passwords and {two-factor}', 'kicker' => 'Docs · Operate'],
    'body' => function () { ?>

<h2 id="users">Users</h2>
<?= shot('users', 'Settings, Users: two people with their two-factor state, and the command to add one from the shell') ?>
<p><strong>Settings → Users → Add user</strong>: a name, an email and a password of twelve characters or more, to hand over to them. Nobody can remove themselves, so a workspace always keeps a user. Removing someone signs them out of the panel and revokes their API tokens with them.</p>
<p>From the shell, the same and a little more:</p>
<?= code('php artisan hackly:user maria@acme.dev --name="Maria Rossi" --generate   # create, with a generated password shown once
php artisan hackly:user maria@acme.dev                                  # change the password of an existing user (asked)
php artisan hackly:user maria@acme.dev --password="…" --reset-2fa      # and turn two-factor off, for a lost phone', 'bash') ?>
<p>That is also the way back in when nobody remembers a password: any shell on the server can reset one.</p>

<h2 id="password">Passwords and sign-in</h2>
<ul>
  <li>Twelve characters at least, changed from <strong>Profile &amp; security</strong> with the current one.</li>
  <li>Five wrong attempts in a minute, for the same email from the same address, pause sign-in for a minute.</li>
  <li>Changing the email of an account asks for the current password too.</li>
</ul>

<h2 id="two-factor">Two-factor authentication</h2>
<?= shot('two-factor', 'Profile and security: the second factors — an authenticator app, a code by email, passkeys and security keys') ?>
<p>Turn it on from <strong>Profile &amp; security</strong>, with either method or both:</p>
<?= table(['Method', 'How it works'], [
    ['Authenticator app', 'Scan the QR code, or type the secret, into any TOTP app — 1Password, Bitwarden, Google Authenticator — and confirm with a code. A code is accepted once: replaying it fails'],
    ['Passkey or security key', 'A fingerprint, a face or a YubiKey: it signs in without the password (it already is two factors), or confirms the second step after it — only the passkeys of that same account are offered. Cannot be phished'],
    ['Code by email', 'Six digits sent to your address at sign-in, valid for ten minutes and stored hashed; at most five in ten minutes. Needs a real mailer'],
    ['Recovery codes', 'Eight one-time codes, shown when the app is set up and again when you generate new ones. Each works once. Keep them somewhere else than your phone'],
]) ?>
<p>At sign-in, after the password, Hackly asks for the second step: a passkey of the account, a code from the app, a code by email, or a recovery code. The password step is remembered for ten minutes while you find your phone.</p>
<?= shots(shot('two-factor-challenge', 'After the password: a passkey of this account, or a code by email'), shot('profile-security', 'Profile and security: the authenticator app, passkeys and codes by email')) ?>
<p>People who sign in through <a href="/docs/single-sign-on/">single sign-on</a> use the second factor of the provider, unless you ask for Hackly’s too. Every sign-in, failure and change lands in the <a href="/docs/audit-log/">audit log</a>.</p>
<?= callout('<p><strong>Lost the phone and the recovery codes?</strong> Someone with a shell on the server runs <code>php artisan hackly:user you@acme.dev --password="…" --reset-2fa</code>; sign in, and turn two-factor on again.</p>', 'tip') ?>
<p>The secrets are encrypted with <code>APP_KEY</code> and the recovery codes are stored hashed, in the same columns Hackly 1.x used: two-factor set up before 2.0 keeps working.</p>

<h2 id="api-tokens">API tokens</h2>
<p>Each user has their own personal access tokens, on <strong>Profile &amp; security</strong>: a name and an ability — full, write or read. A token is shown once and stored hashed. See <a href="/docs/api/#tokens">API</a>.</p>
<?php },
];
