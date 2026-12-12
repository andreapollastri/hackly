<?php

/**
 * The clips of the site: short scenes played over the real screenshots of docs/img/shots/ (assets/site.js), in the
 * theme of the page: a shot with a -dark twin plays it when the page is dark.
 *
 * A shot: img (the screenshot), cam [scale, focus x, focus y] (the camera: 1 shows the whole width, the focus is
 * a fraction of the picture that the stage centres on), cur [x, y] (where the cursor goes, fractions of the
 * picture, or null), click (the cursor clicks), cap (the caption), ms (how long it lasts).
 *
 * Coordinates come from the screenshots of tools/screenshots (1440×900): when one is taken again and its layout
 * moves, check the clips that use it.
 */

return [
    'verify' => [
        'title' => 'Prove it is yours',
        'sub' => 'No DNS record, no scan',
        'shots' => [
            ['img' => 'targets', 'cam' => [1, .5, 0], 'cur' => [.58, .33], 'cap' => 'Targets: every domain you scan, with its ownership, its open issues and its last scan.', 'ms' => 2800],
            ['img' => 'targets', 'cam' => [1.7, .84, .16], 'cur' => [.931, .151], 'click' => true, 'cap' => 'Add target. A pasted URL becomes its host name.', 'ms' => 2200],
            ['img' => 'target-add', 'cam' => [1.5, .5, .5], 'cur' => [.5, .431], 'cap' => 'shop.acme.dev — and, if you keep one, the agreement that authorizes the test.', 'ms' => 2800],
            ['img' => 'target-verification', 'cam' => [1.5, .58, .42], 'cur' => [.628, .498], 'cap' => 'Hackly shows the TXT record to publish, with copy buttons. Its token never changes.', 'ms' => 3000],
            ['img' => 'target-verification', 'cam' => [1.6, .4, .58], 'cur' => [.285, .558], 'cap' => 'And the address the scanner comes from, so the host can allowlist it.', 'ms' => 2600],
            ['img' => 'target-verification', 'cam' => [1.6, .4, .72], 'cur' => [.285, .767], 'click' => true, 'cap' => 'Check DNS now: once the record is found, the target is unlocked.', 'ms' => 2600],
        ],
    ],
    'scan' => [
        'title' => 'Scan it',
        'sub' => 'Profiles that say what they run',
        'shots' => [
            ['img' => 'target', 'cam' => [1, .5, 0], 'cur' => [.6, .3], 'cap' => 'acme.dev is verified: its overview, open issues, findings, scans and linked code on one page.', 'ms' => 2800],
            ['img' => 'target', 'cam' => [1.7, .8, .16], 'cur' => [.788, .158], 'click' => true, 'cap' => 'Start scan.', 'ms' => 1800],
            ['img' => 'new-scan', 'cam' => [1.6, .5, .45], 'cur' => [.51, .454], 'click' => true, 'cap' => 'Quick, Standard or Deep — each one lists the scanners it runs.', 'ms' => 3000],
            ['img' => 'new-scan', 'cam' => [1.7, .5, .68], 'cur' => [.64, .645], 'cap' => 'Also scan linked repositories: on when the domain has its code linked.', 'ms' => 2800],
            ['img' => 'scan-running', 'cam' => [1.25, .5, .35], 'cur' => [.252, .254], 'cap' => 'Every scanner is a queued job of its own; the page follows them as they run.', 'ms' => 2800],
            ['img' => 'scan-running', 'cam' => [1.5, .4, .7], 'cur' => [.284, .851], 'cap' => 'Rate limits, jitter and spacing keep it gentle with the host.', 'ms' => 2600],
            ['img' => 'scan-report', 'cam' => [1.6, .8, .2], 'cur' => [.909, .169], 'click' => true, 'cap' => 'Done: run it again, or export the report as PDF or Markdown.', 'ms' => 2800],
        ],
    ],
    'triage' => [
        'title' => 'Triage, not noise',
        'sub' => 'Four states and a note',
        'shots' => [
            ['img' => 'findings', 'cam' => [1, .5, 0], 'cur' => [.5, .393], 'cap' => 'Every scanner reports into one list, High first, with the asset each finding belongs to.', 'ms' => 2800],
            ['img' => 'findings', 'cam' => [1.7, .32, .27], 'cur' => [.296, .26], 'cap' => 'Open, Acknowledged, Fixed, False positive. Passed checks stay hidden until you ask.', 'ms' => 2800],
            ['img' => 'findings', 'cam' => [1.6, .55, .32], 'cur' => [.45, .393], 'click' => true, 'cap' => 'A row opens the finding beside the list.', 'ms' => 2200],
            ['img' => 'finding-detail', 'cam' => [1.5, .58, .55], 'cur' => [.32, .626], 'cap' => 'Where it lives, which scan saw it last, and whether your PHP code really reaches it.', 'ms' => 2800],
            ['img' => 'finding-detail', 'cam' => [1.6, .52, .82], 'cur' => [.42, .86], 'cap' => 'The evidence, readable: file, line, rule and commit.', 'ms' => 2400],
            ['img' => 'finding-detail', 'cam' => [1.6, .62, .78], 'cur' => [.84, .745], 'click' => true, 'cap' => 'Copy the evidence in one click; the whole finding goes out as Markdown, an AI prompt or a link you can turn off.', 'ms' => 3200],
            ['img' => 'finding-detail', 'cam' => [1.7, .55, .27], 'cur' => [.45, .381], 'cap' => 'A false positive needs a note, and stays dismissed when it is found again.', 'ms' => 3000],
        ],
    ],
    'code' => [
        'title' => 'Scan the code too',
        'sub' => 'GitHub repositories, SAST and SCA',
        'shots' => [
            ['img' => 'repositories', 'cam' => [1, .5, 0], 'cur' => [.29, .494], 'cap' => 'Repositories: GitHub code, read through a token that only needs to read.', 'ms' => 2600],
            ['img' => 'repository', 'cam' => [1.4, .5, .25], 'cur' => [.278, .337], 'cap' => 'acme/storefront: its token, its last scan, its open issues.', 'ms' => 2800],
            ['img' => 'repository', 'cam' => [1.7, .8, .2], 'cur' => [.831, .187], 'click' => true, 'cap' => 'Scan now: a shallow clone, Semgrep, Trivy, Gitleaks, Composer audit and the Laravel checks — then the clone is gone.', 'ms' => 3400],
            ['img' => 'repository', 'cam' => [1.6, .4, .5], 'cur' => [.376, .496], 'click' => true, 'cap' => 'Linked targets: the domains this code runs on. DAST and penetration tests then cover both.', 'ms' => 3000],
            ['img' => 'github-tokens', 'cam' => [1.4, .5, .3], 'cur' => [.581, .295], 'cap' => 'Tokens are encrypted at rest. Classic or fine-grained: read access is enough.', 'ms' => 2800],
        ],
    ],
    'pentest' => [
        'title' => 'Penetration tests',
        'sub' => 'One authorized engagement',
        'shots' => [
            ['img' => 'pentests', 'cam' => [1, .5, 0], 'cur' => [.908, .173], 'cap' => 'Penetration tests: an engagement, not a scan profile.', 'ms' => 2400],
            ['img' => 'pentest-new', 'cam' => [1.3, .46, .35], 'cur' => [.592, .393], 'cap' => 'A verified target, its technology, notes for the run.', 'ms' => 2800],
            ['img' => 'pentest-new', 'cam' => [1.4, .46, .75], 'cur' => [.461, .734], 'cap' => 'The OpenAPI document, the login pages, other URLs and ports — all on the authorized host.', 'ms' => 3000],
            ['img' => 'pentest', 'cam' => [1.5, .55, .3], 'cur' => [.59, .396], 'cap' => 'The target’s standing DNS check is the authorization: no new TXT record to publish.', 'ms' => 3000],
            ['img' => 'pentest', 'cam' => [1.5, .4, .7], 'cur' => [.262, .772], 'cap' => 'One test account, posted once. Nothing guesses passwords.', 'ms' => 2800],
            ['img' => 'pentest', 'cam' => [1.7, .82, .16], 'cur' => [.876, .158], 'click' => true, 'cap' => 'Start: Nuclei, ZAP, Nikto, WPScan and a deep scan of the linked code.', 'ms' => 2800],
        ],
    ],
    'comply' => [
        'title' => 'Posture and compliance',
        'sub' => 'Evidence from scans you already ran',
        'shots' => [
            ['img' => 'dashboard', 'cam' => [1, .5, 0], 'cur' => [.6, .45], 'cap' => 'Overview: open issues, what is new this month, what needs attention.', 'ms' => 2800],
            ['img' => 'dashboard', 'cam' => [1.5, .5, .88], 'cur' => [.4, .892], 'cap' => 'Needs attention: the high and medium issues nobody owns yet.', 'ms' => 2600],
            ['img' => 'compliance', 'cam' => [1.3, .5, .25], 'cur' => [.312, .261], 'cap' => 'Compliance: a posture grade, and the method behind it on the same page.', 'ms' => 2800],
            ['img' => 'compliance', 'cam' => [1.5, .5, .45], 'cur' => [.488, .431], 'cap' => 'Twelve packs — DORA, SOC 2, NIS2, ISO 27001, PCI DSS, GDPR and more — scored control by control.', 'ms' => 3200],
            ['img' => 'compliance', 'cam' => [1.7, .8, .2], 'cur' => [.872, .173], 'click' => true, 'cap' => 'Scope it to one domain, one repository, or a linked pair.', 'ms' => 2600],
            ['img' => 'compliance', 'cam' => [1.7, .85, .28], 'cur' => [.911, .27], 'click' => true, 'cap' => 'Download the posture, or one pack, as PDF or Markdown for the auditor.', 'ms' => 2800],
        ],
    ],
    'operate' => [
        'title' => 'Run it yourself',
        'sub' => 'Health, updates, people',
        'shots' => [
            ['img' => 'scanner-health', 'cam' => [1, .5, 0], 'cur' => [.59, .223], 'cap' => 'Scanner health: which tools the worker can run, and the command that installs the rest.', 'ms' => 3000],
            ['img' => 'scanner-health', 'cam' => [1.5, .45, .5], 'cur' => [.237, .446], 'cap' => 'Each binary with its path and version, as the queue user sees it.', 'ms' => 2600],
            ['img' => 'updates', 'cam' => [1.3, .55, .35], 'cur' => [.316, .342], 'cap' => 'Updates: Hackly keeps itself on the newest build of its channel, every night.', 'ms' => 3000],
            ['img' => 'updates', 'cam' => [1.6, .8, .16], 'cur' => [.829, .151], 'click' => true, 'cap' => 'Check now, or force it. A database backup first, and a rollback if a step fails.', 'ms' => 3000],
            ['img' => 'two-factor', 'cam' => [1.3, .6, .7], 'cur' => [.749, .843], 'cap' => 'Two-factor with an authenticator app or a code by email, and recovery codes.', 'ms' => 3000],
            ['img' => 'command', 'cam' => [1.4, .5, .35], 'cur' => [.5, .31], 'cap' => '⌘K finds any target, repository, scan or finding.', 'ms' => 2800],
        ],
    ],
    'access' => [
        'title' => 'One account, every door',
        'sub' => 'Single sign-on, second factors, an audit log',
        'shots' => [
            ['img' => 'login', 'cam' => [1.5, .25, .32], 'cur' => [.244, .317], 'click' => true, 'cap' => 'Continue with Checkin — or Entra ID, Google, Okta, Keycloak, any OpenID Connect provider.', 'ms' => 2800],
            ['img' => 'sso-provider', 'cam' => [1.4, .8, .7], 'cur' => [.977, .723], 'cap' => 'Who gets in: existing accounts only, or everyone from your email domains.', 'ms' => 3000],
            ['img' => 'two-factor-challenge', 'cam' => [1.5, .25, .5], 'cur' => [.244, .502], 'click' => true, 'cap' => 'After the password: a passkey of the account, the authenticator app or a code by email.', 'ms' => 2800],
            ['img' => 'audit', 'cam' => [1.2, .5, .55], 'cur' => [.4, .81], 'cap' => 'The audit log: who signed in, who tried, who changed what — kept the way the GDPR asks.', 'ms' => 3000],
        ],
    ],
];
