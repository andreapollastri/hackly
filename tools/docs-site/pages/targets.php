<?php

return [
    'path' => '/docs/targets/',
    'title' => 'Targets & ownership',
    'nav' => 'Targets & ownership',
    'h1' => 'Targets, and the DNS record that unlocks them',
    'description' => 'Targets in Hackly: add a domain, publish the hackly-verify TXT record, check it, allowlist the scanner IP; pause, edit and remove targets; the allowlist and private addresses; from the CLI and the API.',
    'lead' => 'A target is a domain you want scanned from the outside. It starts locked: Hackly scans it only after its DNS carries a TXT record that only someone who controls the domain could publish.',
    'og' => ['title' => 'Targets, and {the DNS record} that unlocks them', 'kicker' => 'Docs · Assets'],
    'body' => function () { ?>

<?= clips(['verify'], ['caption' => 'Add a domain, publish the record Hackly shows, check it: the target is verified.']) ?>

<h2 id="add">Add a target</h2>
<p><strong>Targets → Add target</strong>, or <em>Add a target</em> in the command palette. Enter a domain; a pasted URL is reduced to its host (<code>https://shop.acme.dev/login</code> becomes <code>shop.acme.dev</code>). Raw IP addresses are not targets: enter the domain, and Hackly resolves and checks its A and AAAA records.</p>
<p>The <strong>authorization reference</strong> is optional and free text: the agreement, ticket or email that says you may test this host. It is kept with the target and shown on its page.</p>

<h2 id="verify">Verify ownership</h2>
<p>The page of a new target is a short guide:</p>
<ol class="numbered">
  <li><strong>Publish a TXT record</strong> on the domain itself (the host is the domain, <code>@</code> at most providers) with the value Hackly shows — <code>hackly-verify=</code> and forty characters. Copy buttons for both.</li>
  <li><strong>Wait for DNS</strong> — usually a minute, sometimes an hour, depending on the provider and the TTL.</li>
  <li><strong>Check DNS now.</strong> Hackly looks the record up; when it is there, the target is verified and <em>Start scan</em> and <em>Penetration test</em> unlock.</li>
</ol>
<?= shot('target-verification', 'An unverified target with the TXT record, the scanner IP and the Check DNS now button') ?>
<p>The token is stable: leaving the page, reopening the target, or checking again never changes it, so a record you published stays valid. <strong>New verification token</strong>, in the menu of the target, issues another one on purpose, and the old record stops counting. Changing the domain of a target resets its verification.</p>
<p>You can leave the record in place: it is how a later penetration test knows the domain is still yours.</p>

<h3 id="scanner-ip">The scanner IP</h3>
<p>The verification screen shows the public address the scans will come from. If the host, its firewall or a WAF drops unknown clients, allowlist that address for the duration of the scans — otherwise ports look closed and pages look empty. Hackly finds the address itself; set <code>HACKLY_EGRESS_IP</code> when it cannot (a worker behind NAT, several egress addresses), or when you want to show a different one.</p>

<h2 id="target-page">The target page</h2>
<?= shot('target', 'The page of a verified target: overview, open issues, findings, scans and linked repositories') ?>
<ul>
  <li><strong>Overview</strong> — ownership, status, last scan, the authorization reference.</li>
  <li><strong>Open issues</strong> by severity; a click filters the findings below.</li>
  <li><strong>Findings</strong>, <strong>Scans</strong> and <strong>Linked repositories</strong> as tabs.</li>
  <li><strong>Start scan</strong> and <strong>Penetration test</strong> at the top; edit, pause and delete in the menu beside them.</li>
</ul>
<p>A <strong>paused</strong> target keeps its history and refuses new scans until you resume it. Deleting a target deletes its scans and findings with it.</p>

<h2 id="safety">The allowlist and private addresses</h2>
<p>Two settings narrow what can become a target at all, whoever asks:</p>
<?= code('# only the domains in HACKLY_ALLOWLIST can be added and scanned
HACKLY_ALLOWLIST_ONLY=true
HACKLY_ALLOWLIST=acme.dev,shop.acme.dev,staging.acme.dev

# refuse localhost and any domain that resolves to a private or reserved address
HACKLY_ALLOW_PRIVATE_TARGETS=false', 'dotenv') ?>
<p>Private targets are allowed by default, for a scanner that tests a staging network from the inside; on a server on the internet, turn them off. Both settings are shown on <a href="/docs/scanner-binaries/#scanner-health">Scanner health</a>.</p>

<h2 id="cli">From the shell and the API</h2>
<?= code('php artisan hackly:scan acme.dev --profile=standard
php artisan hackly:scan acme.dev --profile=deep --include-repos --repo-profile=standard', 'bash') ?>
<p>The command takes the domain or the target’s UUID, and refuses a target that is not verified. The API covers the whole life of a target — create, verify, check, link, scan:</p>
<?= code('POST /api/v1/targets                              {"value": "shop.acme.dev"}
POST /api/v1/targets/{id}/verification            # the TXT token to publish
POST /api/v1/targets/{id}/verification/check      # look it up now
POST /api/v1/targets/{id}/scans                   {"profile": "standard", "include_repositories": true}', 'text', 'HTTP') ?>
<p>See <a href="/docs/api/">API</a> and the <a href="/api.html">reference</a>.</p>
<?php },
];
