<?php

return [
    'path' => '/docs/penetration-tests/',
    'title' => 'Penetration tests',
    'h1' => 'Penetration tests: one engagement, on a host you proved',
    'description' => 'Penetration tests in Hackly: an engagement on a DNS-verified target, what you can declare (technology, OpenAPI, logins, URLs, ports, a test account), what always runs, the authorization, the cooldown and the API.',
    'lead' => 'A penetration test is not a fourth profile. It is an engagement: a verified target, a declared scope and stack, one authorized run of the heaviest checks Hackly has, and a deep scan of the linked code beside it.',
    'og' => ['title' => 'Penetration tests: {one engagement}, on a host you proved', 'kicker' => 'Docs · Scanning'],
    'body' => function () { ?>

<?= clips(['pentest'], ['caption' => 'Declare the scope, check the authorization, start.']) ?>

<h2 id="authorization">The authorization</h2>
<p>The target must already be <strong>DNS-verified and active</strong>. That standing check is the authorization: start the test without publishing another TXT record, and without asking anyone to change DNS for this run.</p>
<p>A target that is not verified gets a one-off token instead — a <code>hackly-pentest=</code> TXT record, valid for <code>HACKLY_PENTEST_AUTH_MINUTES</code> (30) and consumed when the test starts. Either way, the screen shows the scanner IP to allowlist, as for any scan.</p>
<p>Between two tests of the same target there is a cooldown of <code>HACKLY_PENTEST_COOLDOWN_HOURS</code> (6).</p>

<h2 id="declare">What you can declare</h2>
<?= shot('pentest-new', 'New penetration test: the target, a label, the technology, notes, and the scope to call out') ?>
<?= table(['Field', 'What it is for'], [
    ['Technology', 'Laravel, PHP, WordPress, Drupal, Django, Ruby on Rails, Spring, ASP.NET, Node.js, Next.js, or other / mixed — it picks the Nuclei tags and forces WPScan for WordPress'],
    ['Stack notes', 'Anything that helps read the results: versions, a CDN, a WAF'],
    ['Swagger / OpenAPI URL', 'The API document, fetched and its endpoints requested'],
    ['Login areas', 'Up to fifteen login pages, reviewed for the usual weaknesses'],
    ['Other URLs and ports', 'Pages and up to forty extra ports to include'],
    ['A test account', 'A username and password, posted once to a login page; the session cookie it gets is reviewed. Stored encrypted'],
    ['Notes, authentication, out of scope', 'For the people who run the test and read its results: how sign-in works, what not to touch'],
    ['Linked repositories', 'The code of this host; each gets a deep code scan with the test'],
]) ?>
<p>Every URL must stay on the authorized host: a login page on another domain is refused, not followed.</p>

<h2 id="runs">What always runs</h2>
<p>The declared URLs are extra. A test always covers the whole origin:</p>
<ul>
  <li>The technology fingerprint, path discovery and TLS;</li>
  <li><code>pentest_surface</code> — the exposures typical of the declared technology;</li>
  <li><code>pentest_api</code> — the OpenAPI document and its endpoints;</li>
  <li><code>pentest_login</code> — the login pages, and the test account once;</li>
  <li><code>pentest_ports</code> — a fixed professional port set plus the ports you named;</li>
  <li><code>nuclei_pentest</code> — Nuclei across Laravel, PHP, front ends, Apache, Nginx and WordPress;</li>
  <li><code>wpscan</code> — WordPress core, plugins, themes and known vulnerabilities, with no password list;</li>
  <li><code>nikto</code> — web-server checks;</li>
  <li><code>zap_pentest</code> — a longer OWASP ZAP pass than Deep’s;</li>
  <li>a deep repository scan of each linked, active repository.</li>
</ul>
<p>A missing <code>wpscan</code> or <code>nikto</code> skips that task. <code>HACKLY_WPSCAN_API_TOKEN</code> is optional: it only loads WPScan’s vulnerability data.</p>
<?= callout('<p><strong>Nothing guesses passwords.</strong> The test account is submitted once; WPScan never receives a password list; there is no brute force anywhere in Hackly.</p>') ?>

<h2 id="results">The results</h2>
<?= shot('pentest', 'A penetration test: its authorization, scope, contact, and the runs below') ?>
<p>Each run is a scan with the <em>Penetration test</em> profile, listed under <strong>Runs</strong>, with its tasks, findings and the same PDF and Markdown reports as any scan. The findings join the target’s list and its triage.</p>

<h2 id="api">From the API</h2>
<?= code('POST /api/v1/penetration-tests                       {"asset_id": "…", "label": "Q4 review", "technology": "laravel", "swagger_url": "https://api.acme.dev/openapi.json"}
POST /api/v1/penetration-tests/{id}/run              # the target is already verified
POST /api/v1/penetration-tests/{id}/authorization    # otherwise: a one-off TXT token…
POST /api/v1/penetration-tests/{id}/authorization/check', 'text', 'HTTP') ?>
<p>The answers include <code>scanner_ip</code>, the address to allowlist.</p>
<?php },
];
