<?php

return [
    'path' => '/docs/compared/',
    'title' => 'Compared with other tools',
    'nav' => 'Compared',
    'h1' => 'Hackly compared with Aikido, Detectify and the rest',
    'description' => 'An honest fit comparison of Hackly with Aikido, Detectify, Snyk, Semgrep, GitHub Advanced Security, SonarQube and DefectDojo: what each is for, where it is ahead, and where a small self-hosted scanner still fits.',
    'lead' => 'Hackly is a self-hosted orchestrator for the domains and GitHub repositories a Laravel team already operates. Other tools overlap with it and then diverge. This is a fit comparison, written from Hackly’s side — not a scan-off — and the commercial products move faster than this page.',
    'og' => ['title' => 'Hackly compared with {Aikido, Detectify} and the rest', 'kicker' => 'Docs · Reference'],
    'body' => function () { ?>

<?= callout('<p>Read against the public pages of <a href="https://www.aikido.dev/">Aikido</a> and <a href="https://detectify.com/">Detectify</a> in October 2026. Modules and plan limits change: those pages say what a subscription includes today.</p>') ?>

<h2 id="aikido">Aikido</h2>
<p>Aikido is a commercial application-security platform. One product covers SAST across major languages, dependency scanning with reachability, secrets, malware and license risk in open source, infrastructure as code, containers, cloud posture, dynamic testing including authenticated DAST, API discovery and fuzzing, attack-surface monitoring, AI pentesting, autofix pull requests and runtime protection. There is a free tier; local scanning and on-prem deployment exist on higher plans. By default it is hosted: it clones repositories into short-lived environments, scans them, and discards the clone.</p>
<p><strong>Where Aikido is ahead:</strong> languages a PHP ruleset and a set of Laravel checks do not cover; a pull request with a proposed fix (Hackly copies a finding as a prompt and leaves the repository as it was); cloud accounts, Kubernetes, containers and runtime traffic, which Hackly does not see; authenticated DAST and API fuzzing as products (a Hackly penetration test submits one declared account, once); reporting inside CI on every pull request (Hackly runs when someone starts a scan, with a CI gate on the results).</p>
<p>Noise handling is smaller in Hackly on purpose: findings deduplicated across tools, some unreachable PHP dependencies marked, placeholder secrets dropped. A heuristic for Laravel apps, not a general false-positive engine. Part of Aikido’s surface testing is Nuclei-based; Hackly runs Nuclei too, with nmap, ZAP, Nikto and WPScan. The engines are not the difference — what is wrapped around them is, and whose machine the job runs on.</p>
<p><strong>Where Hackly fits:</strong> when the findings must stay on a server you administer and the apps are Laravel. MIT license; findings, GitHub tokens and raw output stay on your disk; you pay with the host, the binaries and a worker. Every domain scan waits for a DNS record that proves control — the reason the tool exists, and a limitation when the asset is a tenant you do not control.</p>

<h2 id="detectify">Detectify</h2>
<p>Detectify is a hosted attack-surface and application-testing platform: Surface Monitoring maps domains, subdomains, addresses, technologies and ports and tests what it finds; Application Scanning is authenticated DAST with crawling and payload fuzzing; API Scanning covers REST and GraphQL; Internal Scanning reaches systems off the internet; PCI ASV scanning is an approved-scanning-vendor test. Its payloads come from its own research and a community of ethical hackers.</p>
<p><strong>Where Detectify is ahead:</strong> the public internet, watched continuously, with payloads written by people who hunt bugs. Hackly’s subdomain discovery is a wordlist, Certificate Transparency and takeover fingerprints; nothing watches for a hostname that appears tomorrow, and nothing fuzzes an API the way a dedicated engine does.</p>
<p><strong>Where Hackly fits:</strong> the repository half — Semgrep, Trivy, Gitleaks, Composer audit and the Laravel checks are not in that product — and a self-hosted history. Hackly’s PCI DSS pack is evidence, not an ASV scan: when a bank asks for an ASV, use an ASV. The two can sit side by side: Detectify on the public surface you want watched daily, Hackly on the code and on the hosts where you can prove DNS and want the raw output on your own disk. Intruder and Probely sit in the same hosted-external neighbourhood.</p>

<h2 id="neighbourhood">The rest of the neighbourhood</h2>
<?= table(['Tool', 'What it is for', 'Ahead of Hackly', 'Where Hackly still fits'], [
    ['Aikido', 'Hosted platform from code through cloud to runtime', 'Many languages, autofix pull requests, cloud and containers, authenticated DAST, API fuzzing, CI', 'Your own server, a hard DNS gate, a Laravel and PHP stack you can read'],
    ['Detectify', 'Hosted continuous attack surface, authenticated DAST, API fuzzing, PCI ASV', 'Asset discovery, payload research, subdomain takeover, testing that keeps running', 'Repository scanning, a self-hosted history, scans that cannot start without DNS proof'],
    ['Snyk', 'Developer security: dependencies, SAST, containers, IaC, licenses, fix pull requests', 'Remediation across ecosystems, in a workflow developers already live in', 'Ports, TLS, mail and ZAP against a host you verified'],
    ['Semgrep', 'SAST, secrets and supply chain, with custom rules and pull-request comments', 'The rules, the assistant, and languages other than PHP', 'Semgrep is one task inside a scan that also runs ZAP, Nuclei and Composer'],
    ['GitHub Advanced Security', 'CodeQL, Dependabot, secret scanning and push protection, on the pull request', 'The merge gate, with no extra server', 'The deployed host. Using both is coherent: GitHub on the merge, Hackly on the domain'],
    ['SonarQube', 'Quality gate and security hotspots; a self-hosted edition exists', 'Blocking a build, code quality, broader language support', 'Anything about the running site: ports, mail, TLS, Nuclei, ZAP'],
    ['DefectDojo', 'Open-source system of record for findings from many scanners', 'Tracking a pentest programme over years: engagements, SLAs, client reports', 'The scan itself. Triage here is four states and a note — enough for one team, thin for a consultancy'],
]) ?>

<h2 id="not-pretend">What this page will not pretend</h2>
<ul>
  <li>Hackly orchestrates nmap, Nuclei, ZAP, Nikto, WPScan, Semgrep, Trivy, Gitleaks, Checkov and Composer. Those projects own the detection. Hackly owns the queue, the history, triage that survives the next scan, the link between a domain and a repository, and the DNS gate.</li>
  <li>A one-off Nuclei run does not need this application installed.</li>
  <li>A human penetration test, a GRC suite, a WAF and a cloud-posture product remain separate purchases. The compliance score is none of those.</li>
  <li>SAST here is PHP-shaped: Semgrep starts from <code>p/php</code>, and Checkpoint and the Laravel checks assume a Laravel tree. Other stacks are second-class, and saying otherwise would be advertising.</li>
</ul>
<?php },
];
