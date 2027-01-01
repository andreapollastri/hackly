# Changelog

All notable changes to Hackly. Releases follow [semantic versioning](https://semver.org/); the updater installs the
release tags of the stable channel.

## 2.2.1

**Security**: the packages Hackly is built on, without the vulnerabilities published for them. Update as soon as you can.

### Security

- **Laravel 13.50**, Guzzle 8.9, `league/commonmark` 2.13, Carbon 3.17, `nette/utils` 4.1.7, `egulias/email-validator` 4.0.7 and the Symfony components on their latest patch.
- What reads passkeys: `spomky-labs/cbor-php` 3.5.2 and `spomky-labs/pki-framework` 1.7. What reads HTML: `masterminds/html5` 2.15.
- `composer audit` finds nothing any more. Nothing changes in how Hackly works, and there is nothing to do but update.
- The tool that draws the images of the documentation moves to `sharp` 0.35. It never runs on your server.

### PHP 8.6

- Hackly runs on PHP 8.6, the one the documentation now suggests. 8.3 or newer still works, so an update never stops on the PHP you have. The tests pass on 8.4 and 8.6.

## 2.2.0

**MCP server** per repository: an AI client reads a finding, fixes it in your checkout and marks it fixed, with a token that opens that application and nothing else.

### MCP server

- Three addresses: `/mcp/repositories/{id}` (one repository and its linked targets — the one to add in the repository itself), `/mcp/targets/{id}` (one target and its linked repositories) and `/mcp` (the whole workspace).
- Tools: `list-subjects`, `security-posture`, `list-findings`, `get-finding`, `finding-history`, `prepare-fix`, `update-finding-status`, `list-scans`, `start-scan`; prompts `fix-finding` and `triage`.
- A status change goes into the audit log under the token owner's name, marked as made from MCP; a fixed finding that a later scan finds again reopens by itself.
- Tokens for GitHub never leave the server, and the secrets a scanner finds are redacted before they are stored.

## 2.1.0

Sign-in for teams — single sign-on, passkeys and an audit log — and a new colour. Three new migrations, run by the updater.

### Sign-in

- **Single sign-on** with any OpenID Connect provider — Checkin, Microsoft Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID, Zitadel or one of your own — set up in the interface or in the environment (`SSO_OIDC_*`): Authorization Code with PKCE, ID tokens checked against the provider's keys, accounts linked by the provider's subject, allowed domains, roles from a claim of the provider, single sign-on only, and sign-out at the provider.
- **Passkeys and security keys**: sign in without a password, or use one as the second factor beside the authenticator app, its recovery codes and codes by email.
- **Confirm it is you** — with the password, a passkey or the provider — before sensitive changes.
- **The sign-in page of the family.** The sign-in, the second factor, the code by email, the password reset and the confirmation share one full-screen layout with the other products: the form on one side and, from 1024px, a dark panel in Hackly's fuchsia with the motto *Scan it. Fix what matters.* It fits the window at any size — a 13" laptop included — and keeps still when the system asks for reduced motion. The scope disclaimer stays under the form.

### Audit log

- **Audit log** for administrators: sign-ins, failures, lockouts, second factors, single sign-on and the changes people make, with filters and CSV export.
- **GDPR**: entries are kept `AUDIT_RETENTION_DAYS` (365) and pruned every night, addresses can be shortened (`AUDIT_MASK_IP`), no secrets are written, and deleted accounts keep their history under a pseudonym.

### Brand and docs

- **Fuchsia** takes the place of violet, which stays Boogle's.
- [hackly.web.ap.it](https://hackly.web.ap.it/): every screenshot taken again, new pages for single sign-on and the audit log, passkeys in *Users & two-factor*, and the family of products in the footer. The home page no longer names a PHP version.

## 2.0.0

A new panel on the same engine and the same database. Upgrading from 1.x needs no data migration: see
[Upgrading to 2.0](https://hackly.web.ap.it/docs/upgrading/).

### The panel

- **Filament replaced by Inertia 3, React 19 and shadcn/ui** on Tailwind CSS 4: a minimal, dense interface, designed
  screen by screen in light and dark, with a collapsible sidebar and the theme chosen per user (light, dark, system).
- **Built and committed** in `public/build`: installing or updating Hackly needs PHP and Composer, not Node.
- **Command palette** (⌘K / Ctrl K): targets, repositories, penetration tests, findings by title or CVE, every page,
  and the common actions.
- **Overview** rebuilt: open issues with their trend, new issues by day and severity, open issues by scanner, what
  needs attention, and a getting-started checklist on an empty workspace.
- **Live scans**: progress, tasks and counts update in place, and stop polling when the scan ends; cancel, run again
  and export without leaving the page.
- **Findings**: the detail opens beside the list; bulk triage (one note for many false positives); filters by
  severity, scanner, target, repository, reachability and passed checks, kept in the address; CSV export of what the
  filters show.
- **Notifications** in a bell — a scan completed (with its counts) or failed, the weekly digest — with mark all read
  and clear. Notifications written by 1.x are shown too.
- **Users** page under Settings; **Profile & security** with the password, two-factor and API tokens.
- A **Documentation** link in the user menu.

### Sign-in and accounts

- Two-factor rebuilt on Hackly's own code, on the same columns Filament used — **setups made in 1.x keep working**:
  authenticator app (TOTP, a code accepted once), code by email (ten minutes, hashed, at most five per ten minutes),
  and eight one-time recovery codes.
- Sign-in throttled: five attempts per minute per email and address, on the password and on the second step.
- `php artisan hackly:user` creates users, resets passwords (`--generate`, `--password=`) and turns two-factor off for
  a lost device (`--reset-2fa`).
- Removing a user revokes their API tokens; nobody can remove themselves.
- Conservative security headers on every response (no framing, `nosniff`, a strict referrer policy, a permissions
  policy, `Cross-Origin-Opener-Policy`, HSTS over HTTPS).

### Under the hood

- Laravel 13.45, Inertia 3.8, Sanctum 4.5, Checkpoint 1.3, the Cipi agent 2.1, PHPUnit 12; `filament/filament` and
  `phiki/phiki` removed; `pragmarx/google2fa` and `bacon/bacon-qr-code` added.
- The lock installs on PHP 8.3 (Symfony 7.4 LTS) as well as 8.4 and 8.5.
- `composer run setup` creates the SQLite database before migrating and no longer runs npm.
- `hackly:check-binaries` names both install scripts when tools are missing.
- `APP_UPDATE_ASSETS` defaults to true: a build without `public/build` (a beta commit) is built with npm, releases
  never need it.
- Tests cover every page of the panel, sign-in, two-factor, the profile and the workflows.

### Docs

- [hackly.web.ap.it](https://hackly.web.ap.it/) rebuilt as a static site with a page per topic, search, the screens
  of 2.0 in motion in light and dark, `llms.txt` and `llms-full.txt`. Old `#doc-…` anchors redirect to their page.
  Built from `tools/docs-site`; screenshots from `tools/screenshots`.

## 1.0.2

The last release of the 1.x line, on Filament 5. See the [1.0.2 tag](https://github.com/andreapollastri/hackly/tree/1.0.2).
