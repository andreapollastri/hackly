<?php

$faq = [
    ['Is Hackly free?', 'Yes. Hackly is open source under the MIT license. You pay for the server it runs on, and nothing else: no seats, no scan quota, no account anywhere.'],
    ['Can I scan any website with it?', 'No, and that is the point. A domain is scanned only after its DNS carries a TXT record that Hackly gave you, which only someone who controls that domain can publish. A repository is scanned only through a GitHub token that can read it. Scan only what you are authorized to assess: the DNS record proves control, not permission.'],
    ['What do I need to install it?', 'PHP with Composer and git, SQLite (or MySQL, MariaDB, PostgreSQL), one queue worker and the scheduler. The scanners themselves — nmap, Nuclei, OWASP ZAP, Semgrep, Trivy and the others — are installed by two scripts on Ubuntu; anything missing is skipped and named, never faked. See the <a href="/docs/quickstart/">Quickstart</a>.'],
    ['Is it only for Laravel?', 'The external scans — DNS, mail, TLS, ports, Nuclei, ZAP, Nikto, WPScan — work on any stack. The repository checks are PHP-shaped: Composer audit, OSV, the Laravel checks and Checkpoint assume a Laravel tree, and Semgrep starts from the PHP ruleset. A Python or Go repository gets Gitleaks, Trivy and Checkov, and a thin result. See <a href="/docs/compared/">Compared with other tools</a>.'],
    ['Where do the findings go?', 'Nowhere but your database. Findings, raw scanner output and GitHub tokens (encrypted with your <code>APP_KEY</code>) stay on the server. A finding leaves it only if you share its public link, copy it, or export a report.'],
    ['Does it scan on a schedule?', 'No. A scan starts when someone presses Start scan, runs <code>hackly:scan</code>, or calls the API — from a deploy pipeline, for instance. The scheduler only sends the Sunday digest, refreshes the scanners’ databases and runs the updates.'],
    ['I run Hackly 1.x. Is 2.0 a migration?', 'No data migration. 2.0 replaces the Filament panel with a new one on the same database: targets, scans, findings, tokens, two-factor and API tokens carry over. An installation that updates itself moves to 2.0 on its own. See <a href="/docs/upgrading/">Upgrading to 2.0</a>.'],
    ['How does it stay up to date?', 'Every night it installs the newest build of its channel, stable or beta, when the installation is a git checkout or a deploy with releases. Each update backs up the database first and goes back if a step fails. See <a href="/docs/updates/">Updates</a>.'],
];

return [
    'path' => '/',
    'title' => 'Hackly — Security scanning for what you own',
    'seo_title' => 'Hackly — Self-hosted attack-surface and code scanning for Laravel teams',
    'description' => 'Verify the domains you own, scan them and their GitHub code, triage what matters, prove it to an auditor. Self-hosted, open source, built for Laravel teams.',
    'layout' => 'home',
    'og' => ['title' => 'Scan what you own. {Fix what matters.}', 'kicker' => 'Security scanning, self-hosted'],
    'faq' => $faq,
    'body' => function () use ($faq) { ?>

<section class="hero">
  <div class="wrap hero-in">
    <a class="pill" href="/docs/whats-new/"><b>v<?= e(VERSION) ?></b><span>A new panel, built on shadcn/ui — and the same database</span><?= icon('arrow') ?></a>
    <h1>Scan what you own.<span class="line2"><span class="mark draw">Fix what matters.</span></span></h1>
    <p class="lede">Hackly scans your domains and their GitHub code from <strong>a server of your own</strong>. It waits for a DNS record before it touches a domain, runs the open-source scanners you already trust, and turns their output into <strong>one list to triage</strong> — then into the evidence an auditor asks for.</p>
    <div class="hero-cta">
      <a class="btn btn-primary" href="#install">Install Hackly <?= icon('arrow') ?></a>
      <a class="btn btn-ghost" href="#tour" data-play-clips="tour"><?= icon('play') ?> Watch it work</a>
    </div>
    <div class="install-wrap">
      <?= install(INSTALL, 'install-hero') ?>
      <div class="install-note hand" aria-hidden="true">one server, one worker<?= scribble(3) ?></div>
    </div>
    <p class="legal"><strong>Only for what you are authorized to assess.</strong> Unauthorized scanning may be illegal. Hackly makes you prove control of a domain before it scans it.</p>
  </div>

  <div class="wrap">
    <div class="showcase reveal">
      <?= str_replace('<div class="clips" data-clips>', '<div class="clips" data-clips id="tour">', clips()) ?>
      <div class="annot annot-l" aria-hidden="true">real screens, in motion<?= scribble(2) ?></div>
    </div>
    <div class="agents">
      The scanners it runs for you, on your server
      <ul><li>nmap</li><li>Nuclei</li><li>OWASP ZAP</li><li>Nikto</li><li>WPScan</li><li>Semgrep</li><li>Trivy</li><li>Gitleaks</li><li>Checkov</li><li>Composer audit</li><li>Checkpoint</li></ul>
    </div>
  </div>
</section>


<section class="section section-alt">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Why</span>
      <h2>Scanners are easy to run.<br>Owning the result is not.</h2>
      <p>One Nuclei run needs no app. A team needs to know what it may scan, what each scanner found last week, which of it is real, who owns it, and whether it came back.</p>
    </div>
    <div class="trio">
      <div class="card reveal">
        <div class="was">“is this domain even ours?”</div>
        <h3>Ownership first, always</h3>
        <p>A domain is scanned only after its DNS carries the TXT record Hackly gave you. A repository, only through a token that can read it. No record, no scan.</p>
      </div>
      <div class="card reveal">
        <div class="was">“which of these 400 is real?”</div>
        <h3>Triage, not noise</h3>
        <p>Findings from every tool in one list, deduplicated, with PHP reachability and noise filters. Four states and a note; a regression reopens on its own.</p>
      </div>
      <div class="card reveal">
        <div class="was">“who else has our tokens?”</div>
        <h3>Your server, your data</h3>
        <p>MIT licensed and self-hosted. Findings, raw output and GitHub tokens stay in your database — the tokens encrypted with your key.</p>
      </div>
    </div>
  </div>
</section>

<?= mk_videos(['Watch', 'Hackly, <span class="mark">in a minute</span>', 'A hand-drawn explainer, then the real panel at work. Pick one, sound on.'], ['what-is-hackly', 'demo-panel']) ?>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">How it works</span>
      <h2>From “is it ours?” to “it’s fixed”</h2>
      <p>The loop a team runs every week: prove it, scan it, triage it, scan it again. Hackly keeps the history in between.</p>
    </div>
    <div class="feature">
      <div class="feature-text reveal">
        <?= term([
            ['c' => 'php artisan hackly:scan acme.dev --profile=standard --include-repos', 'p' => 'hackly@scanner:~/hackly$'],
            ['o' => [['Scan 9e2b6c41-0d7a-4f1e-b8c3-5a2f9d1e7c60 started — 9 job(s) dispatched to the queue.', 'ok']], 'd' => 500],
            ['o' => [['1 linked repo scan(s) queued.', 'ok']], 'd' => 200],
            ['wait' => 600],
            ['c' => 'curl -s -H "Authorization: Bearer $HACKLY_TOKEN" "https://hackly.acme.test/api/v1/gates/ci?threshold=high"', 'p' => 'ci@runner:~$'],
            ['o' => '{"data": {', 'd' => 400],
            ['o' => [['  "pass": ', ''], ['false', 'err'], [',', '']], 'd' => 60],
            ['o' => [['  "reason": ', ''], ['"2 open findings at or above high."', 'key'], [',', '']], 'd' => 60],
            ['o' => [['  "counts": { "high": 2, "medium": 7, "low": 11 },', '']], 'd' => 60],
            ['o' => [['  "findings": [ { "title": "MySQL port exposed to the internet", "severity": "high", … } ]', 'dim']], 'd' => 60],
            ['o' => '}}', 'd' => 60],
        ], ['title' => 'A scan from the shell, a gate in CI']) ?>
        <p style="margin-top:22px"><a class="more" href="/docs/how-it-works/">One finding, from the scan to the fix <?= icon('arrow') ?></a></p>
      </div>
      <div class="feature-media reveal">
        <div class="flow" aria-label="What happens underneath">
          <div class="flow-label">A domain</div>
          <div class="flow-row"><code>acme.dev</code><span class="flow-step"><span class="flow-arrow" aria-hidden="true"></span><code>TXT hackly-verify=…</code></span><span class="flow-step"><span class="flow-arrow" aria-hidden="true"></span><code class="cmd-primary">verified</code></span></div>
          <p class="flow-note">The token is stable: reopening the target never invalidates a record you published. Until it is found, Start scan stays locked.</p>
          <div class="flow-label">A scan</div>
          <div class="flow-row"><code>queue</code><span class="flow-step"><span class="flow-arrow" aria-hidden="true"></span><code>nmap · nuclei · zap</code></span><span class="flow-step"><span class="flow-arrow" aria-hidden="true"></span><code class="cmd-primary">findings</code></span><span class="flow-step"><span class="flow-arrow" aria-hidden="true"></span><code>triage</code></span></div>
          <p class="flow-note">Each scanner is a job of its own, spaced and rate-limited. Its output is parsed, deduplicated against what is already known, and kept raw on disk.</p>
          <div class="flow-label">Its code</div>
          <div class="flow-row"><code>acme/shop</code><span class="flow-step"><span class="flow-arrow" aria-hidden="true"></span><code>git clone --depth 1</code></span><span class="flow-step"><span class="flow-arrow" aria-hidden="true"></span><code>semgrep · trivy · gitleaks</code></span><span class="flow-step"><span class="flow-arrow" aria-hidden="true"></span><code class="cmd-primary">findings</code></span></div>
          <p class="flow-note">A shallow clone through a read-only token, scanned, then removed. Its Laravel routes are remembered for the next DAST of the linked domain.</p>
        </div>
      </div>
    </div>
    <div class="steps">
      <div class="step reveal"><h3>Install</h3><p><code>composer run setup</code>, a worker and the scheduler. Two scripts install the scanners on Ubuntu.</p></div>
      <div class="step reveal"><h3>Prove it</h3><p>Add a domain and publish its TXT record. Add a repository with a token that can read it.</p></div>
      <div class="step reveal"><h3>Scan</h3><p>Quick, Standard or Deep, from the panel, the shell or the API. Link a domain to its code and scan both.</p></div>
      <div class="step reveal"><h3>Triage</h3><p>High first. Acknowledge, fix, or dismiss with a note. Scan again: what is gone closes, what returns reopens.</p></div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="wrap">
    <div class="feature">
      <div class="feature-text reveal">
        <span class="eyebrow">01 — Ownership</span>
        <h2>No DNS record, no scan</h2>
        <p>Every target starts locked. Hackly shows the exact TXT record to publish, with copy buttons, and checks it for you. The address the scanner comes from is on the same screen, so the host can allowlist it.</p>
        <ul class="ticks">
          <li>A stable token: reopening a target never invalidates a published record</li>
          <li>An optional allowlist, and private addresses refused when you turn them off</li>
          <li>The reference of the agreement that authorizes the test, kept with the target</li>
          <li>Repositories through a GitHub token that only needs to read</li>
        </ul>
        <a class="more" href="/docs/targets/">Targets and ownership <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <div class="shot-stack">
          <?= shot('target-verification', 'An unverified target: the TXT record to publish, with copy buttons, the scanner IP and the Check DNS now button', ['bare' => true]) ?>
          <?= shot('target-add', 'The Add a target dialog: a domain and an optional authorization reference', ['bare' => true, 'url' => false]) ?>
        </div>
        <div class="media-note" style="left:-30px;bottom:-78px" aria-hidden="true">proof, then the scan<?= scribble(1) ?></div>
      </div>
    </div>

    <div class="feature flip">
      <div class="feature-text reveal">
        <span class="eyebrow">02 — Findings</span>
        <h2>One list, ranked, that remembers</h2>
        <p>Every scanner reports into the same list, High first, with the asset each finding belongs to. Open one beside the list: where it lives, which scan saw it last, CVE links, PHP reachability and the evidence.</p>
        <ul class="ticks">
          <li>Open, Acknowledged, Fixed, False positive — a false positive needs a note</li>
          <li>A fixed finding that comes back reopens; a target finding a later scan no longer sees closes</li>
          <li>Triage many at once, filter, export CSV</li>
          <li>Copy as Markdown or as a prompt for an AI; a public link you can turn off</li>
          <li>An <a href="/docs/mcp/">MCP server</a> per repository: Claude Code, Cursor or VS Code fix a finding in your checkout and mark it fixed, with a token that opens nothing else</li>
        </ul>
        <a class="more" href="/docs/findings/">Findings and triage <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <div class="shot-stack">
          <?= shot('findings', 'The Findings list: tabs by status, filters, and rows ranked by severity', ['bare' => true]) ?>
          <?= shot('finding-detail', 'A finding opened beside the list: triage buttons, details, evidence and sharing', ['bare' => true, 'url' => false]) ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="coverage">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">03 — What it scans</span>
      <h2>Domains and their code.<br>Same control plane.</h2>
      <p>DAST for verified domains, SAST and SCA for GitHub repositories. Link a domain to the repository that deploys there and Hackly treats them as one application.</p>
    </div>
    <div class="scanner-cols">
      <div class="reveal">
        <h3><?= icon('globe') ?>Target scanners</h3>
        <p>For domains you verified. Soft, rate-limited, spaced.</p>
        <ol class="scanner-list">
          <?php foreach ([
              ['DNS / WHOIS', 'Records, DNSSEC, CAA, zone transfer and wildcards, with dig and whois.', 'quick+'],
              ['Mail & TLS', 'SPF, DKIM, DMARC, MTA-STS, TLS-RPT, and the certificate of the domain.', 'quick+'],
              ['Ports', 'nmap top ports with light service detection.', 'quick+'],
              ['Tech fingerprint', 'PHP and Laravel headers, cookies, CORS and debug pages.', 'quick+'],
              ['Subdomains & origin', 'A wordlist plus Certificate Transparency; whether the origin answers past the edge.', 'standard+'],
              ['Path discovery', 'Sensitive paths — .env, Telescope, backups — and routes learned from the linked repository.', 'standard+'],
              ['Nuclei', 'OWASP, PHP, Laravel and dotenv templates.', 'standard+'],
              ['OWASP ZAP', 'A baseline DAST pass, with a cooldown between deep runs.', 'deep'],
              ['Penetration test', 'Nuclei, a longer ZAP, Nikto and WPScan, the declared API, logins and ports.', 'engagement'],
          ] as $i => [$n, $d, $p]): ?>
            <li><span class="n"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><b><?= e($n) ?></b><span class="prof"><?= e($p) ?></span><span class="d"><?= e($d) ?></span></li>
          <?php endforeach ?>
        </ol>
      </div>
      <div class="reveal">
        <h3><?= icon('git') ?>Repository scanners</h3>
        <p>For GitHub repositories, on a shallow clone that is removed afterwards.</p>
        <ol class="scanner-list">
          <?php foreach ([
              ['Gitleaks', 'Secrets in the snapshot of the repository, placeholders dropped.', 'quick+'],
              ['Composer + OSV', 'composer audit and OSV advisories for composer.lock.', 'quick+'],
              ['Laravel audit', 'A committed .env, debug packages, Telescope and Horizon exposure, mass assignment.', 'quick+'],
              ['Checkpoint', 'All 30 Checkpoint checks: CVEs, secrets, injections, sessions, supply chain.', 'quick+'],
              ['Semgrep', 'SAST with the PHP ruleset, or the one you configure.', 'standard+'],
              ['Trivy', 'Dependency vulnerabilities from lockfiles and images.', 'standard+'],
              ['Composer outdated', 'Abandoned packages, a major behind, Laravel out of security support.', 'standard+'],
              ['Laravel live probes', 'HTTP probes on the linked domains, when a scan includes them.', 'standard+'],
              ['Checkov', 'Docker, Terraform and GitHub Actions — skipped when there are none.', 'deep'],
          ] as $i => [$n, $d, $p]): ?>
            <li><span class="n"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><b><?= e($n) ?></b><span class="prof"><?= e($p) ?></span><span class="d"><?= e($d) ?></span></li>
          <?php endforeach ?>
        </ol>
      </div>
    </div>
    <p style="text-align:center;margin-top:44px"><a class="more" href="/docs/scans/">Profiles, modes and limits <?= icon('arrow') ?></a></p>
  </div>
</section>

<section class="section section-alt">
  <div class="wrap">
    <div class="feature">
      <div class="feature-text reveal">
        <span class="eyebrow">04 — Penetration tests</span>
        <h2>An engagement, on a host you already proved</h2>
        <p>A penetration test reuses the target’s standing DNS check: no new record, no one to ask for a DNS change. Declare the stack, the API document, the login pages and one test account; Hackly covers the whole origin, then a deep scan of the linked code.</p>
        <ul class="ticks">
          <li>Every declared URL must stay on the authorized host</li>
          <li>The test account is posted once; nothing guesses passwords</li>
          <li>A cooldown per target between runs</li>
        </ul>
        <a class="more" href="/docs/penetration-tests/">Penetration tests <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <?= shot('pentest', 'A penetration test: covered by the target’s DNS verification, its scope, test account and linked repositories', ['bare' => true]) ?>
      </div>
    </div>

    <div class="feature flip">
      <div class="feature-text reveal">
        <span class="eyebrow">05 — Compliance</span>
        <h2>Evidence from scans you already ran</h2>
        <p>A posture grade with its method printed beside it, and twelve packs — DORA, SOC 2, NIS2, ISO/IEC 27001, PCI DSS, GDPR, NIST CSF 2.0, OWASP Top 10, CIS v8, HIPAA, Cyber Essentials, Essential Eight — scored control by control, for the whole workspace or one application.</p>
        <p>It is a worksheet for an auditor, not a certification. A control Hackly cannot observe is out of scope, never a pass.</p>
        <a class="more" href="/docs/compliance/">Compliance <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <?= shot('compliance', 'Compliance: the posture grade, its downloads, and a card per framework with its score', ['bare' => true]) ?>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">06 — The panel</span>
      <h2>Minimal, fast, and dark when you are</h2>
      <p>Hackly 2.0 is a new interface on shadcn/ui: keyboard first, live where it matters, and every screen designed in light and dark.</p>
    </div>
    <div class="grid-shots">
      <?php foreach ([
          ['dashboard', 'Overview', 'Open issues, what is new this month, and what nobody owns yet.', '/docs/how-it-works/'],
          ['scan-running', 'Live scans', 'Every scanner a job of its own; the page follows them, then stops asking.', '/docs/scans/'],
          ['repository', 'Repositories', 'GitHub code with its token, last scan, findings and linked domains.', '/docs/repositories/'],
          ['scanner-health', 'Scanner health', 'Which tools the worker can run, as the queue user, and the limits in force.', '/docs/scanner-binaries/'],
          ['command', 'Command palette', '⌘K jumps to any target, repository, finding or penetration test.', '/docs/whats-new/'],
          ['updates', 'Updates', 'The newest build of its channel every night, with a backup and a rollback.', '/docs/updates/'],
      ] as [$n, $h, $p, $href]): ?>
        <a class="reveal" href="<?= $href ?>"><?= shot($n, 'The '.$h.' screen of Hackly', ['bare' => true, 'url' => false, 'link' => false, 'sizes' => '(max-width: 980px) 100vw, 380px']) ?><h3><?= e($h) ?></h3><p><?= e($p) ?></p></a>
      <?php endforeach ?>
    </div>
  </div>
</section>

<section class="section-tight section-alt">
  <div class="wrap">
    <div class="stats reveal">
      <div><b>1</b><span>TXT record before a domain scan</span></div>
      <div><b>18</b><span>scanners and checks</span></div>
      <div><b>12</b><span>compliance packs</span></div>
      <div><b>4</b><span>triage states, one note</span></div>
      <div><b>0</b><span>accounts anywhere else</span></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Where it fits</span>
      <h2>Honest about the neighbourhood</h2>
      <p>Hosted platforms cover more languages, the cloud and the pull request. Hackly is the small self-hosted one, and says so.</p>
    </div>
    <div class="cases">
      <?php foreach ([
          ['hosted platform', 'Aikido, Snyk', 'Ahead on languages, autofix pull requests, cloud and containers. Hackly keeps the output and the tokens on your server.', 'self-hosted'],
          ['external testing', 'Detectify, Intruder', 'Ahead on continuous discovery and payload research. Hackly adds the code, and will not scan without DNS proof.', 'DNS gate'],
          ['on the pull request', 'GitHub Advanced Security', 'The merge gate, with no server to run. Hackly looks at the deployed host, and offers a CI gate of its own.', 'the live host'],
          ['system of record', 'DefectDojo', 'Years of pentest programmes, SLAs, client reports. Hackly runs the scans themselves; triage is four states and a note.', 'the scan itself'],
      ] as [$who, $h, $p, $chip]): ?>
        <a class="card case reveal" href="/docs/compared/"><span class="who"><?= e($who) ?></span><h3><?= e($h) ?></h3><p><?= e($p) ?></p><span class="role-chip"><?= e($chip) ?></span></a>
      <?php endforeach ?>
    </div>
  </div>
</section>

<?= mk_trust(['Security · GDPR · ownership', 'Your weak spots<br>are nobody else’s business.', 'A list of your vulnerabilities is the most sensitive document you own. Hosted scanners keep it on their servers. Hackly keeps the findings, the raw output and the tokens on yours.'], [
    ['server', 'You own the findings', 'Every scan, every report and every decision lives in your database, on a server you choose.', ['Self-hosted, MIT licence', 'No scan data sent to a SaaS', 'GitHub tokens encrypted at rest']],
    ['scale', 'Evidence, GDPR-minded', 'The posture you can show an auditor, and an audit trail that does not keep more than it should.', ['Packs for GDPR, NIS2, ISO 27001, SOC 2, DORA, PCI DSS', 'An audit log deleted when it is due', 'IP addresses can be shortened']],
    ['shield', 'Safe by design', 'Hackly refuses to scan what you have not proven is yours, and stays gentle with what it scans.', ['DNS TXT ownership gate before any scan', 'Rate limits, jitter, quiet hours, cooldowns', 'Passkeys, two factors, single sign-on']],
], 'your-data') ?>

<?= mk_audiences(['Built for', 'One scanner,<br>four ways to use it', 'From one team’s domains to every client you look after.'], [
    ['code', 'Developers', 'Find the secret, the vulnerable package or the injection in your code before it ships.', ['Semgrep, Trivy, Gitleaks, Checkov', 'Checkpoint, Composer audit and OSV', 'A CI gate of its own']],
    ['building', 'Agencies', 'Scan every client’s domains and repositories, and hand them evidence instead of promises.', ['Workspaces and linked applications', 'Compliance packs per client', 'Reports to export and share']],
    ['cloud', 'Hosting providers', 'Offer authorized security scans to your customers, with the proof of ownership built in.', ['No DNS record, no scan', 'Gentle on shared hosts and WAFs', 'An API and tokens to automate it']],
    ['server', 'Sysadmins & security teams', 'Know your attack surface, track a posture grade, and run penetration tests as engagements.', ['nmap, Nuclei, OWASP ZAP, Nikto, WPScan', 'Regressions reopen by themselves', 'Audit log and single sign-on']],
]) ?>

<?= mk_family(['Works with', 'Part of a family of tools<br>you host yourself', 'Hackly has connectors in the panels you already use, and runs Checkpoint inside.'], [
    ['Cipi', 'https://cipi.sh/docs/gui-connectors#hackly', 'The Cipi panel shows your posture, targets, scans and findings, publishes the ownership TXT on Cloudflare for you, and installs the scanners with sudo cipi package install.', 'The Cipi connector'],
    ['Studio', 'https://studio.web.ap.it/docs/boogle-hackly-johnny/#infra-hackly', 'Attach Hackly to a Studio project: its targets and findings become a card of the project, with only the actions each role is given.', 'The Studio connector'],
    ['Checkpoint & Larapilot', 'https://checkpoint.web.ap.it/', 'Checkpoint runs inside every repository scan; Larapilot reads Hackly’s findings and decides them with you before a release.', 'Checkpoint'],
]) ?>

<section class="section section-alt" id="install">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Quickstart</span>
      <h2>From a clone to your first scan</h2>
      <p>A Linux server or your laptop, PHP and Composer. Pick a step to watch it run.</p>
    </div>
    <?= install_player() ?>
    <p style="text-align:center;margin-top:44px"><a class="btn btn-primary" href="/docs/quickstart/">Read the full guide <?= icon('arrow') ?></a></p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal"><span class="eyebrow">Questions</span><h2>Asked before installing</h2></div>
    <div class="faq">
      <?php foreach ($faq as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= $a ?></p></details><?php endforeach ?>
    </div>
  </div>
</section>

<section class="cta-band">
  <svg class="sketch-ring" viewBox="0 0 100 100" aria-hidden="true"><path d="M50 4C76 3 97 22 96 50S74 97 48 96 3 76 4 49 26 5 52 6" fill="none" stroke="currentColor" stroke-width=".9" stroke-linecap="round"/></svg>
  <?= logo() ?>
  <h2>Scan what you own.<br>Fix what matters.</h2>
  <p>One server, one worker, the scanners you already trust. Your first verified scan can finish this afternoon.</p>
  <div style="margin-top:32px"><?= install(INSTALL, 'install-cta') ?></div>
  <div class="hero-cta"><a class="btn btn-primary" href="/docs/quickstart/">Get started <?= icon('arrow') ?></a><a class="btn btn-ghost" href="<?= REPO ?>"><?= icon('github') ?> Star on GitHub</a></div>
</section>
<?php },
];
