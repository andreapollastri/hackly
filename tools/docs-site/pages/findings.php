<?php

return [
    'path' => '/docs/findings/',
    'title' => 'Findings & triage',
    'nav' => 'Findings & triage',
    'h1' => 'Findings: one list, four states, a memory',
    'description' => 'Findings in Hackly: one ranked list from every scanner, the four triage states, regressions that reopen, bulk triage, filters and CSV, the finding detail, copying as Markdown or an AI prompt, and public links.',
    'lead' => 'Every scanner, on targets and repositories alike, reports into one list ranked High to Low. Triage there is four states and a note — and Hackly remembers it across every later scan.',
    'og' => ['title' => 'Findings: one list, {four states}, a memory', 'kicker' => 'Docs · Scanning'],
    'body' => function () { ?>

<?= clips(['triage'], ['caption' => 'Open a finding beside the list, read it, triage it, share it.']) ?>

<h2 id="states">The four states</h2>
<?= table(['Status', 'Meaning'], [
    ['Open', 'Reported, not triaged yet'],
    ['Acknowledged', 'Someone owns it. It stays under <em>Needs attention</em> on the Overview until it is fixed'],
    ['Fixed', 'Marked by you. A target finding also closes on its own when a later scan of the same checks no longer reports it'],
    ['False positive', 'Dismissed, with a note that is required and stays on the finding. Found again, it stays dismissed'],
]) ?>
<p>A <strong>Fixed</strong> finding that a later scan reports again is <strong>reopened</strong>: regressions surface without anyone looking for them. A false positive is the exception, on purpose — the note says why it is not a problem, and a scanner repeating itself does not change that.</p>
<p>Passed checks — a Checkpoint check that found nothing, a header that is set — are recorded too, and hidden until you ask for them with the <em>Passed checks</em> filter.</p>

<h2 id="list">The list</h2>
<?= shot('findings', 'The Findings list: status tabs, search, filters, and rows with severity, subject, scanner and status') ?>
<ul>
  <li><strong>Tabs</strong> by status: Open, Acknowledged, Fixed, False positive, All.</li>
  <li><strong>Filters</strong>: severity, scanner, target, repository, reachability, passed checks; a search on the title and the CVE; sorting by severity, date or title. They live in the address, so a filtered view can be bookmarked or sent.</li>
  <li><strong>Bulk triage</strong>: select rows, then acknowledge, fix or dismiss them together — one note for all when it is a false positive.</li>
  <li><strong>CSV</strong> exports what the filters show: id, severity, status, title, subject, source, category, CVE, reachability, first seen, last update and the false-positive note.</li>
</ul>
<p>Findings are <strong>deduplicated</strong>: the same issue reported by two tools, or by two scans, is one finding with every tool listed — not two rows.</p>

<h2 id="detail">A finding</h2>
<?= shot('finding-detail', 'A finding opened beside the list: triage buttons, subject, scan, severity, reachability, evidence and sharing') ?>
<p>A row opens the finding beside the list, so the list keeps its place. The triage buttons are at the top; below, the target or repository it belongs to, the scan that last detected it, when it was first seen and last updated, its CVE or advisory, reachability, confidence and the noise filter for dependencies, the evidence as the scanner reported it, and — when there is one — a command to reproduce it. A finding also has a page of its own at <code>/findings/{id}</code>.</p>

<h3 id="copy">Copy it, for a person or an AI</h3>
<ul>
  <li><strong>Copy Markdown</strong> puts the whole finding on the clipboard — severity, subject, evidence, references, and the false-positive note if any — for an issue tracker or a chat.</li>
  <li><strong>Copy AI prompt</strong> wraps the same write-up in a request for the root cause, a fix, and how to verify it. Paste it into the assistant of your choice; Hackly sends nothing anywhere.</li>
</ul>

<h3 id="share">Share a public link</h3>
<p><strong>Create public link</strong> publishes a read-only page of the finding at <code>/f/</code> and forty random characters — for a contractor or a vendor without an account. It does not say who published it. <strong>Unshare</strong> and the address stops working; sharing again makes a new one. The page can be fetched as text too:</p>
<?= code('https://hackly.acme.test/f/{hash}?format=markdown
https://hackly.acme.test/f/{hash}?format=prompt', 'text', 'URL') ?>

<h2 id="api">From the API</h2>
<?= code('GET   /api/v1/findings?status=open&severity=high
GET   /api/v1/findings/{id}/markdown
GET   /api/v1/findings/{id}/prompt
PATCH /api/v1/findings/{id}            {"status": "false_positive", "note": "Test fixture, not a real key."}
POST  /api/v1/findings/triage          {"ids": ["…", "…"], "status": "ack"}
POST  /api/v1/findings/{id}/share', 'text', 'HTTP') ?>
<p>The <a href="/docs/api/#ci-gate">CI gate</a> turns the open findings into a pass or a fail for a pipeline.</p>
<?php },
];
