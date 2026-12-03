<?php

return [
    'path' => '/docs/how-it-works/',
    'title' => 'How it works',
    'h1' => 'One week at Acme, screen by screen',
    'description' => 'How Hackly works, followed through one week of a team: a new domain is verified and scanned, its repository linked and scanned, the findings triaged, fixed and scanned again, and the posture sent to an auditor.',
    'lead' => 'Acme runs a shop on <code>acme.dev</code>, deployed from <code>acme/storefront</code> on GitHub. Maria looks after its security, with a developer or two. This is their week with Hackly.',
    'og' => ['title' => 'One week at Acme, {screen by screen}', 'kicker' => 'Docs · Start'],
    'body' => function () { ?>

<h2 id="monday">Monday — a domain, proved</h2>
<p>Maria adds <code>acme.dev</code> under <strong>Targets</strong>. It starts locked: Hackly will not send a single packet to a domain until its DNS carries the record it asks for. The target page shows that record — a TXT on the domain itself, <code>hackly-verify=</code> followed by a token — with copy buttons, and the IP address the scans will come from.</p>
<?= shot('target-verification', 'An unverified target: the TXT record to publish, the scanner IP, and the Check DNS now button', ['caption' => 'The token is stable: closing the page, or coming back next week, never invalidates a record already published.']) ?>
<p>She publishes the record at the DNS provider, adds the scanner IP to the firewall’s allowlist, and presses <strong>Check DNS now</strong>. The target turns verified.</p>

<h2 id="the-first-scan">The first scan</h2>
<p><strong>Start scan</strong> offers three profiles, each listing what it runs. She picks <em>Standard</em>: DNS and WHOIS, mail security, TLS, the top ports, a technology fingerprint, subdomains, origin exposure, path discovery and Nuclei.</p>
<?= clips(['scan'], ['caption' => 'Every scanner is a queued job of its own. The page follows them while they run and stops asking once they are done.']) ?>
<p>Twenty minutes later the scan is done and a notification says so: <em>2 high · 5 medium · 9 low</em>. MySQL answers on 3306 from the internet; a <code>.env.backup</code> answers on the shop; DMARC is <code>p=none</code>. The report goes out as a PDF to the developer who owns the server.</p>

<h2 id="tuesday">Tuesday — the code behind it</h2>
<p>A developer adds a GitHub token under <strong>Settings → GitHub tokens</strong> — fine-grained, read-only, on the shop’s repositories — and registers <code>acme/storefront</code>. On the repository page, <strong>Linked targets</strong> gets <code>acme.dev</code>: this is the code that runs there.</p>
<?= clips(['code'], ['caption' => 'A repository scan clones shallow, runs its scanners, keeps the findings and the Laravel routes, and removes the clone.']) ?>
<p>The link changes three things. The next scan of the domain also requests the routes Hackly learned from the code. A scan of either can include the other. And compliance scores them as one application, <code>acme.dev + acme/storefront</code>. See <a href="/docs/linked-apps/">Linked apps</a>.</p>

<h2 id="wednesday">Wednesday — triage</h2>
<p><strong>Findings</strong> is one list for every scanner, High first. Some of it is the same problem seen twice — Trivy and OSV report the same CVE in the same package — and is already one finding. Some is noise Hackly can tell: a dependency only in <code>require-dev</code> is marked unreachable; a secret that is clearly a placeholder is dropped.</p>
<?= clips(['triage'], ['caption' => 'Four states and a note. Copy a finding as a prompt for an AI, or share a read-only link you can turn off.']) ?>
<ul>
  <li>The exposed MySQL port: <strong>Acknowledged</strong> — the developer owns it, and it stays under <em>Needs attention</em> until it is fixed.</li>
  <li>The <code>.env.backup</code>: deleted from the server, marked <strong>Fixed</strong>.</li>
  <li>A “secret” in a test fixture: <strong>False positive</strong>, with the note Hackly requires. If a later scan finds it again, it stays dismissed and the note stays with it.</li>
</ul>

<h2 id="thursday">Thursday — scan again</h2>
<p><strong>Run again</strong> on the scan repeats it with the same profile. The <code>.env.backup</code> is not found this time: the target finding closes on its own. If someone puts it back next month, the fixed finding reopens — regressions surface without anyone looking for them. Each scan keeps its own count of High, Medium and Low, so the history stays true after the next one.</p>

<h2 id="friday">Friday — the auditor</h2>
<p>The shop is in scope for an ISO/IEC 27001 audit. <strong>Compliance</strong>, scoped to <code>acme.dev + acme/storefront</code>, scores the evidence Hackly already has: control by control, met, partial, a gap, not assessed, or out of scope. Maria downloads the pack as a PDF for the auditor, with the method printed in it.</p>
<?= shot('compliance', 'Compliance: the posture grade and a card per framework', ['caption' => 'Evidence from scans already run. Not a certification: a control Hackly cannot see is out of scope, never a pass.']) ?>

<h2 id="sunday">Sunday — the digest</h2>
<p>At eight in the morning everyone gets the week by email — the grade, open findings by severity, what is new, what was fixed or dismissed and why, failed scans, and anything without a scan in thirty days. The same snapshot is in the bell of the panel. See <a href="/docs/notifications-and-digest/">Notifications &amp; digest</a>.</p>

<h2 id="underneath">Underneath</h2>
<?= table(['Piece', 'What it is'], [
    ['The panel', 'Laravel 13, Inertia and React with shadcn/ui; the same session for the panel, a Sanctum token for the API'],
    ['The queue', 'The database queue: every scanner task is a job, with soft rate limits per target, a global concurrency, jitter and spacing between tasks'],
    ['The scanners', 'Programs on the server — nmap, Nuclei, ZAP, Semgrep, Trivy… — run as the worker’s user, their raw output kept on disk for a while'],
    ['The parsers', 'One per scanner: output becomes findings with a severity, a fingerprint for deduplication, evidence and references'],
    ['The scheduler', 'Output cleanup, the Sunday digest, a daily refresh of Nuclei templates, the Trivy database and Semgrep rules, and the nightly update'],
]) ?>
<?php },
];
