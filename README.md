<p align="center">
  <img src="docs/favicon.svg" width="76" height="76" alt="Hackly logo">
</p>

<h1 align="center">Hackly</h1>

<p align="center">
  <strong>Self-hosted attack-surface &amp; application security scanning — built for Laravel teams.</strong><br>
  Prove you own it, scan it, triage what matters. Domains and their GitHub code, on a server of your own.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/version-2.1.0-c026d3" alt="Version 2.1.0">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Inertia-React%20%2B%20shadcn%2Fui-18181b" alt="Inertia, React and shadcn/ui">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/license-MIT-7c3aed" alt="MIT license">
</p>

<p align="center">
  <a href="https://hackly.web.ap.it/"><strong>hackly.web.ap.it</strong></a> ·
  <a href="https://hackly.web.ap.it/docs/quickstart/">Quickstart</a> ·
  <a href="https://hackly.web.ap.it/docs/">Docs</a> ·
  <a href="https://hackly.web.ap.it/docs/whats-new/">What’s new in 2.0</a> ·
  <a href="https://hackly.web.ap.it/api.html">API</a>
</p>

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/img/shots/dashboard-dark-1080.webp">
    <img src="docs/img/shots/dashboard-1080.webp" alt="The Hackly overview: open issues with their trend, new issues by day and severity, open issues by scanner, and what needs attention" width="100%">
  </picture>
</p>

> [!IMPORTANT]
> **Only scan targets and repositories you are authorized to assess.** Unauthorized scanning may be illegal. Hackly requires DNS ownership verification before any target scan can start — a gate, not a permission.

## Why Hackly

- **Ownership first.** A domain is scanned only after its DNS carries the TXT record Hackly gave you. A repository, only through a GitHub token that can read it. No proof, no scan.
- **Domains and their code, together.** DAST and attack-surface scans for domains, SAST / SCA / secrets for GitHub repositories — linked when they are the same application.
- **Findings you can act on.** One list from every tool, deduplicated, ranked, with PHP reachability. Acknowledge, fix or dismiss with a note; decisions survive the next scan, regressions reopen on their own.
- **Gentle by default.** Rate limits, jitter, task spacing, quiet hours and cooldowns keep production hosts — and their WAFs — calm.
- **Open-source scanners, orchestrated.** nmap, Nuclei, OWASP ZAP, Nikto, WPScan, Semgrep, Trivy, Gitleaks, Checkov, Composer audit and OSV, the Laravel checks and [Checkpoint](https://checkpoint.web.ap.it/).
- **Evidence for the auditor.** A posture grade and twelve packs — DORA, SOC 2, NIS2, ISO 27001, PCI DSS, GDPR and more — scored from scans you already ran. A worksheet, not a certificate.
- **Fixed where the code is.** An [MCP server](https://hackly.web.ap.it/docs/mcp/) per repository: your AI client reads a finding, fixes it in your checkout and marks it fixed — with a token that opens that application and nothing else.
- **Yours.** MIT, self-hosted. Findings, raw output and GitHub tokens (encrypted) stay on your server.

## What’s new in 2.0

Hackly 2.0 replaces the Filament panel with a new interface on **Inertia 3, React 19 and [shadcn/ui](https://ui.shadcn.com/)** — on the same database. A command palette (⌘K), live scans, a finding beside the list, bulk triage and CSV export, notifications, two-factor rebuilt (authenticator app, email codes, recovery codes — 1.x setups keep working), a users page and `hackly:user`, security headers, Laravel 13.45 and PHP 8.3+. The panel ships built: no Node needed to install or update.

Coming from 1.x: no data migration — see [Upgrading to 2.0](https://hackly.web.ap.it/docs/upgrading/) and the [changelog](CHANGELOG.md).

<table>
  <tr>
    <td width="50%"><picture><source media="(prefers-color-scheme: dark)" srcset="docs/img/shots/findings-dark-1080.webp"><img src="docs/img/shots/findings-1080.webp" alt="Findings: status tabs, filters and rows ranked by severity"></picture><br><sub><b>Findings</b> — one ranked list, four states and a note</sub></td>
    <td width="50%"><picture><source media="(prefers-color-scheme: dark)" srcset="docs/img/shots/target-verification-dark-1080.webp"><img src="docs/img/shots/target-verification-1080.webp" alt="An unverified target with the TXT record to publish"></picture><br><sub><b>Ownership</b> — the TXT record to publish, checked for you</sub></td>
  </tr>
  <tr>
    <td width="50%"><picture><source media="(prefers-color-scheme: dark)" srcset="docs/img/shots/scan-running-dark-1080.webp"><img src="docs/img/shots/scan-running-1080.webp" alt="A running scan with its tasks"></picture><br><sub><b>Live scans</b> — every scanner a queued job of its own</sub></td>
    <td width="50%"><picture><source media="(prefers-color-scheme: dark)" srcset="docs/img/shots/compliance-dark-1080.webp"><img src="docs/img/shots/compliance-1080.webp" alt="Compliance: posture grade and framework cards"></picture><br><sub><b>Compliance</b> — twelve packs, by workspace or application</sub></td>
  </tr>
</table>

## Quick start

PHP 8.6 (8.3 or newer), Composer and git. SQLite by default; MySQL, MariaDB and PostgreSQL work too.

```bash
git clone https://github.com/andreapollastri/hackly.git && cd hackly
composer run setup                                         # install, .env, key, SQLite, migrate
php artisan hackly:user you@example.com --generate         # the first user; the password is shown once

sudo bash scripts/install-scanner-binaries-ubuntu.sh       # dig, whois, nmap, nuclei, nikto, wpscan, ZAP
sudo bash scripts/install-repo-scanners.sh                 # semgrep, trivy, gitleaks, checkov
sudo -u www-data php artisan hackly:check-binaries         # as the queue worker's user
```

Then keep **one queue worker** running (`php artisan queue:work --timeout=960 --tries=1`, under Supervisor) and the **scheduler** every minute (`* * * * * cd /path/to/hackly && php artisan schedule:run`). Scans are queued jobs: without a worker, nothing scans.

Try it locally with the fictional demo workspace:

```bash
php artisan db:seed                          # admin@hackly.test / password
php artisan db:seed --class=DemoSeeder       # Acme: domains, repositories, scans, findings
composer run dev
```

The full guide — Supervisor, MySQL, Cipi, the first scan — is the [Quickstart](https://hackly.web.ap.it/docs/quickstart/).

## What it scans

| Targets (DAST) | Profiles | Repositories (SAST / SCA) | Profiles |
|---|---|---|---|
| DNS / WHOIS | quick+ | Gitleaks | quick+ |
| Mail security & TLS | quick+ | Composer audit + OSV | quick+ |
| Ports (nmap) | quick+ | Laravel PHP audit | quick+ |
| Tech fingerprint | quick+ | Checkpoint (30 checks) | quick+ |
| Subdomains & origin exposure | standard+ | Semgrep | standard+ |
| Path discovery | standard+ | Trivy | standard+ |
| Nuclei | standard+ | Composer outdated | standard+ |
| OWASP ZAP | deep | Laravel live probes (linked targets) | standard+ |
| Penetration test: Nuclei, ZAP, Nikto, WPScan, API, logins, ports | engagement | Checkov | deep |

Details: [Scans](https://hackly.web.ap.it/docs/scans/) · [Repositories](https://hackly.web.ap.it/docs/repositories/) · [Penetration tests](https://hackly.web.ap.it/docs/penetration-tests/) · [Compliance](https://hackly.web.ap.it/docs/compliance/)

## Sign-in, single sign-on and audit log

- **Second factor** after the password, whichever each person sets up in **Profile & security**: an **authenticator app** (QR code, recovery codes), a **passkey or security key** of the same account — which also signs in without the password — or a **code by email**.
- **Single sign-on** (**Settings → Single sign-on**) with any OpenID Connect provider — presets for **Checkin**, Microsoft Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID and Zitadel —, Authorization Code with PKCE and verified ID tokens; accounts created at the first sign-in or not, allowed email domains, the provider's second factor or Hackly's own too, sign-out at the provider, *single sign-on only* (administrators keep the password as the way back in), and a provider in `.env` (`SSO_OIDC_*`).
- **Audit log** (**Settings → Audit log**): sign-ins, failed attempts, lockouts, second factors, single sign-on, and the changes to targets, repositories, penetration tests, findings, GitHub tokens and users, with who, from where and when; filters and CSV export. Kept the way the GDPR asks: `AUDIT_RETENTION_DAYS` (365) then deleted every night, `AUDIT_MASK_IP` for shortened addresses, no secrets, and a pseudonym for deleted accounts.

Hackly has no roles: whoever signs in administers it, so who gets in is decided by the provider (with Checkin, by assigning people to the application), *Create accounts at first sign-in* and the allowed email domains.

| Single sign-on | Audit log | Second factor |
|---|---|---|
| [![Single sign-on](docs/img/shots/sso-provider-1080.webp)](docs/img/shots/sso-provider.webp) | [![Audit log](docs/img/shots/audit-1080.webp)](docs/img/shots/audit.webp) | [![Second factor](docs/img/shots/two-factor-challenge-1080.webp)](docs/img/shots/two-factor-challenge.webp) |
| A Checkin provider and who gets in. | Who signed in, who tried, who changed what. | A passkey of the account, or a code by email. |

Details: [Single sign-on](https://hackly.web.ap.it/docs/single-sign-on/) · [Audit log](https://hackly.web.ap.it/docs/audit-log/).

## From the shell and the API

```bash
php artisan hackly:scan acme.dev --profile=standard --include-repos
php artisan hackly:repo-scan acme/storefront --profile=deep --include-targets
php artisan hackly:token you@example.com --ability=read --name=ci
```

`/api/v1` covers targets, repositories, scans, findings, penetration tests, compliance and a **CI gate** (`GET /api/v1/gates/ci?threshold=high&fail=1`). A running Hackly serves its reference at `/api/docs`; see also the [API guide](https://hackly.web.ap.it/docs/api/) and [every command](https://hackly.web.ap.it/docs/commands/).

## MCP server

Hackly speaks the [Model Context Protocol](https://modelcontextprotocol.io/): an AI client reads the findings of an application, fixes them in your checkout, and records what it did.

| Endpoint | Reaches |
|---|---|
| `/mcp/repositories/{id}` | One repository and the targets linked to it — the one to add in the repository itself |
| `/mcp/targets/{id}` | One target and the repositories linked to it |
| `/mcp` | The whole workspace |

Open the **MCP** tab of a repository, create a token for it (it opens the MCP server for that application and nothing of the REST API) and copy the snippet for your client. For Claude Code, from the root of the repository:

```bash
claude mcp add --transport http hackly https://hackly.acme.dev/mcp/repositories/$REPOSITORY \
  --header "Authorization: Bearer $HACKLY_TOKEN"
```

Then ask in plain words: *what are the open high findings here?*, *fix the most severe one that is reachable from the code*, *triage the unresolved findings*, *what did we fix or dismiss this month, and why?*

Tools: `list-subjects`, `security-posture`, `list-findings`, `get-finding`, `finding-history`, `prepare-fix`, `update-finding-status`, `list-scans`, `start-scan` — and the prompts `fix-finding` and `triage`. A change of status goes into the audit log under the token owner's name, marked as made from MCP; a fixed finding that a later scan finds again reopens by itself. Tokens for GitHub never leave, and the secrets a scanner finds are redacted before they are stored. More in [MCP server](https://hackly.web.ap.it/docs/mcp/).

## Updates

On a git checkout or a deploy with releases (Cipi, Deployer), Hackly installs the newest build of its channel — stable tags or beta `main` — every night, with a database backup first and a rollback if a step fails. See [Updates](https://hackly.web.ap.it/docs/updates/).

## Development

```bash
composer install && npm install
composer run dev                  # server, queue listener, logs and Vite
php artisan test                  # feature and unit tests
./vendor/bin/pint                 # PHP style
npx tsc --noEmit                  # types of the panel
npm run build                     # the panel, into public/build (committed)
```

The panel lives in `resources/js` (Inertia pages, shadcn/ui components in `components/ui`). Built assets are committed so that installs and updates need no Node; rebuild them when you change the panel. The docs site is built from `tools/docs-site` — see its [README](tools/docs-site/README.md). Screenshots come from the fictional demo workspace (`tools/screenshots`).

## Security

Found a vulnerability in Hackly? Please report it privately through [GitHub security advisories](https://github.com/andreapollastri/hackly/security/advisories/new). How Hackly limits what it scans and protects what it keeps: [Security model](https://hackly.web.ap.it/docs/security/).

## License

MIT © Andrea Pollastri
