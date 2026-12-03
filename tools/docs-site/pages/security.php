<?php

return [
    'path' => '/docs/security/',
    'title' => 'Security model',
    'h1' => 'The security model: ownership first',
    'description' => 'How Hackly limits what it scans and protects what it keeps: the DNS ownership gate, penetration test authorization, read-only GitHub tokens, the allowlist and private targets, rate limits, encrypted secrets, two-factor, personal API tokens, public links, and what Hackly does not do.',
    'lead' => 'Two questions shape every decision in Hackly: may this host be scanned, and who could read what Hackly knows about it.',
    'og' => ['title' => 'The security model: {ownership first}', 'kicker' => 'Docs · Reference'],
    'body' => function () { ?>

<h2 id="what-it-scans">What it will scan</h2>
<ul>
  <li><strong>A target scan requires DNS ownership</strong>: a <code>hackly-verify=</code> TXT record on the domain. The scanner IP is shown on the same screen.</li>
  <li><strong>A penetration test uses that standing check.</strong> A second TXT is needed only when the target is not verified, and that token expires and is consumed when the test starts. Declared URLs cannot leave the authorized host.</li>
  <li><strong>A repository scan requires a GitHub token</strong> that can read that repository — no more is asked.</li>
  <li><strong>Links stay on their assets.</strong> Linking a target and a repository only widens a scan to the other side of the link.</li>
  <li><strong>An allowlist</strong> (<code>HACKLY_ALLOWLIST_ONLY</code>) and <strong>private-address blocking</strong> (<code>HACKLY_ALLOW_PRIVATE_TARGETS=false</code>) limit what can become a target at all.</li>
  <li><strong>Soft by default</strong>: per-target and global rate limits, jitter, spacing between tasks, quiet hours, a cooldown between deep scans and between penetration tests.</li>
  <li><strong>No password guessing</strong>, anywhere: one declared test account, posted once; WPScan without a password list.</li>
</ul>

<h2 id="what-it-keeps">What it keeps, and how</h2>
<ul>
  <li><strong>GitHub tokens</strong> are encrypted at rest with <code>APP_KEY</code>, entered only through the panel or the API, never shown again.</li>
  <li><strong>Repository clones</strong> are shallow and removed when the scan is finalized (<code>HACKLY_REPO_CLEANUP=true</code>); raw output is removed after fourteen days.</li>
  <li><strong>Penetration-test passwords</strong> are encrypted at rest.</li>
  <li><strong>Two-factor</strong> with an authenticator app (codes accepted once) or by email (hashed, expiring), and hashed recovery codes; the secrets encrypted.</li>
  <li><strong>Sign-in throttling</strong> on the password and on the second step.</li>
  <li><strong>API tokens are personal</strong>, hashed, and scoped to read, write or full.</li>
  <li><strong>A public finding link</strong> is off until someone shares the finding, is forty random characters long, does not say who shared it, and dies when unshared.</li>
  <li><strong>Conservative headers</strong> on every page: <code>X-Frame-Options: DENY</code>, <code>nosniff</code>, a strict referrer policy, no camera, microphone, geolocation or payment, <code>Cross-Origin-Opener-Policy</code>, and HSTS over HTTPS.</li>
</ul>

<h2 id="limits">What it is not</h2>
<p>Hackly is an orchestration layer. It does not replace responsible disclosure, a scoped agreement with the owner of a host, or a human penetration test. The DNS gate proves control of a domain, not permission to test the servers behind it — a domain you own may point at a provider whose terms you also need to respect.</p>
<p>PHP reachability and the noise filters are heuristics, strong for Laravel applications: they read namespaces and file paths, not call graphs. They lower noise; they do not prove absence.</p>
<p>Every user administers the workspace. Give accounts to the people who should see every finding of every asset, and nobody else.</p>

<h2 id="report">Reporting a vulnerability in Hackly</h2>
<p>Please report it privately through <a href="https://github.com/andreapollastri/hackly/security/advisories/new">GitHub’s security advisories</a> rather than in a public issue.</p>
<?php },
];
