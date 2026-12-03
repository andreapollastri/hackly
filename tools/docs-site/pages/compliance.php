<?php

return [
    'path' => '/docs/compliance/',
    'title' => 'Compliance',
    'h1' => 'Compliance: evidence from scans you already ran',
    'description' => 'Compliance in Hackly: the posture score and how it is computed, twelve framework packs (DORA, SOC 2, NIS2, ISO 27001, PCI DSS, GDPR, NIST CSF 2.0, OWASP Top 10, CIS v8, HIPAA, Cyber Essentials, Essential Eight), scopes, reports and the API.',
    'lead' => 'Compliance turns the findings Hackly already stored into a posture grade and twelve evidence packs, for the whole workspace or one application. It is a worksheet for an auditor — not a certification, an attestation or a legal opinion.',
    'og' => ['title' => 'Compliance: {evidence} from scans you already ran', 'kicker' => 'Docs · Scanning'],
    'body' => function () { ?>

<?= shot('compliance', 'Compliance: the posture grade with its downloads, the scope select, and a card per framework', ['eager' => true]) ?>

<h2 id="posture">The posture score</h2>
<p>It starts at 100, and loses points for what is open:</p>
<?= table(['For', 'Points', 'At most'], [
    ['each open High finding', '−15', '−60'],
    ['each acknowledged High', '−5', '−20'],
    ['each open Medium', '−5', '−25'],
    ['each open Low', '−1', '−10'],
    ['each target not verified', '−5', '−15'],
    ['a workspace with assets and no completed scan in 30 days', '−10', ''],
]) ?>
<p>90 and above is an A, 75 a B, 60 a C, 40 a D, below that an F. The method is printed on the page and in every report, so nobody has to take the letter on trust.</p>

<h2 id="packs">The packs</h2>
<p>DORA, SOC 2, NIS2, ISO/IEC 27001, PCI DSS, GDPR, NIST CSF 2.0, OWASP Top 10, CIS Controls v8, HIPAA, Cyber Essentials and the Essential Eight. Each maps the controls Hackly can observe — TLS, mail authentication, exposed services, vulnerable dependencies, secrets in code, debug exposure… — to the findings that bear on them. Every control is one of:</p>
<?= table(['Status', 'Meaning'], [
    ['Met', 'A scan covered it, and nothing open or acknowledged bears on it'],
    ['Partial', 'Only Low findings are unresolved against it'],
    ['Gap', 'A High or Medium finding is unresolved against it'],
    ['Not assessed', 'Hackly could look, but no completed scan has covered it yet'],
    ['Out of scope', 'A control Hackly cannot observe — policies, people, vendors, access reviews. Never counted as a pass'],
]) ?>
<p>A pack’s score counts met as one and partial as half, over the controls that were assessed.</p>
<?= callout('<p>The PCI DSS pack is not an ASV scan, and a bank that asks for an ASV will not accept it. Use an approved scanning vendor when that is the requirement. See <a href="/docs/compared/">Compared with other tools</a>.</p>', 'warn') ?>

<h2 id="scope">Scope</h2>
<p><em>All</em> is the whole workspace. Every other line of the scope select is one subject:</p>
<ul>
  <li>a target with no repository, shown as its domain;</li>
  <li>a repository with no target, shown as <code>owner/repo</code>;</li>
  <li>a <a href="/docs/linked-apps/">linked pair</a>, shown as <code>shop.acme.dev + acme/shop</code>, with the findings of both.</li>
</ul>
<p>The grade, the framework cards and the downloads follow the line you pick.</p>

<h2 id="reports">Reports</h2>
<p><strong>Posture PDF</strong> and <strong>Markdown</strong> for the grade and its evidence; each framework card has its own PDF and Markdown, control by control. The Markdown is meant to be pasted into a ticket, a wiki or an auditor’s spreadsheet.</p>

<h2 id="api">From the API</h2>
<?= code('GET /api/v1/posture?subject=pair:{targetUuid}:{repositoryUuid}
GET /api/v1/compliance                         # every framework, scored
GET /api/v1/compliance/iso-27001?subject=target:{uuid}
GET /api/v1/compliance/iso-27001/report/pdf
GET /api/v1/reports/posture/markdown', 'text', 'HTTP') ?>
<p>Framework ids: <code>dora</code>, <code>soc2</code>, <code>nis2</code>, <code>iso-27001</code>, <code>pci-dss</code>, <code>gdpr</code>, <code>nist-csf</code>, <code>owasp-top-10</code>, <code>cis-v8</code>, <code>hipaa</code>, <code>cyber-essentials</code>, <code>essential-eight</code>. <code>subject</code> is omitted for everything, or <code>target:{uuid}</code>, <code>repository:{uuid}</code>, <code>pair:{targetUuid}:{repositoryUuid}</code>; an unknown subject, or a pair that is not linked, is a 404.</p>
<?php },
];
