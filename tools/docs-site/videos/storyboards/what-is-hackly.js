/* What is Hackly? The main explainer (home page). */
boot({
  scenes: [
    { d: 5.4, draw(t) {
      brandMark(640, 240, 2.3, { p: P(t, .2, 1.1, E.lin) });
      heading('Meet Hackly.', 640, 430, t, 1.0, { size: 92 });
      text('attack-surface and code scanning for Laravel teams, self-hosted', 640, 500, { font: F.hand(40), align: 'center', c: C.ink2, p: P(t, 1.9, 3.0, E.lin) });
      sparkle(480, 190, 1, { p: P(t, 1.4, 1.8) }); sparkle(810, 300, .8, { p: P(t, 1.6, 2.0) });
    } },
    { d: 8.0, draw(t) {
      const doms = ['shop.acme.dev', 'api.acme.dev', 'old-blog.acme.dev', 'staging.acme.dev'];
      doms.forEach((d, i) => chip(150 + (i % 2) * 260, 160 + Math.floor(i / 2) * 80, d, { p: P(t, .2 + i * .3, .6 + i * .3), font: F.mono(18, 700), fill: i === 2 ? C.amberSoft : C.card }));
      chip(150, 340, 'acme/storefront', { p: P(t, 1.4, 1.8), font: F.mono(18, 700), fill: C.card }); chip(410, 340, 'acme/api', { p: P(t, 1.6, 2.0), font: F.mono(18, 700), fill: C.card });
      thief(980, 260, 1.0, { p: P(t, 2.2, 2.8) });
      magnifier(860, 200, .8, { p: P(t, 2.6, 3.0) });
      bubble(1010, 70, 230, 76, { p: P(t, 3.2, 3.7), tail: [1000, 190], text: 'what’s exposed?', size: 30 });
      text('someone is already looking', 980, 520, { font: F.hand(34), align: 'center', c: C.ink2, p: P(t, 4.0, 4.8, E.lin) });
      caption('Domains, subdomains and repositories pile up. Attackers notice.', t, 1.0, 8.0, { hl: 'Attackers notice.', size: 30 });
    } },
    { d: 8.6, draw(t) {
      chip(260, 170, 'acme.dev', { p: P(t, .1, .5), align: 'center', size: 34, font: F.mono(32, 700), fill: C.card });
      doc(110, 240, 300, 170, { p: P(t, .5, 1.0), title: 'DNS · TXT', lines: 0 });
      text('hackly-verify=8f3a…', 130, 330, { font: F.mono(19, 700), c: C.limeInk, p: P(t, 1.2, 1.9, E.lin) });
      arrow(430, 320, 600, 320, { p: P(t, 2.0, 2.6), bend: -.15 });
      const ok = t > 3.6;
      bricks(640, 120, 170, 400, { p: P(t, .8, 1.4), doors: [{ y: 250, h: 120, label: ok ? 'verified' : '', closed: !ok }] });
      check(870, 310, 1.2, { p: P(t, 3.6, 4.0) });
      text('No DNS record,', 1040, 250, { font: F.title(40, 800), align: 'center', p: P(t, 4.2, 4.8) });
      text('no scan.', 1040, 305, { font: F.title(40, 800), align: 'center', p: P(t, 4.6, 5.2) });
      text('repositories: only with a token that can read them', 1000, 400, { font: F.hand(28), align: 'center', c: C.ink2, p: P(t, 5.4, 6.2, E.lin) });
      caption('Ownership first: you prove a domain is yours before Hackly scans it.', t, 1.0, 8.6, { hl: 'Ownership first:', size: 29 });
    } },
    { d: 9.0, draw(t) {
      radar(330, 310, 190, { p: P(t, .1, .7), blips: [[.6, .5, C.red], [2.2, .72, C.amber], [3.9, .35, C.red], [5.1, .8, C.amber], [1.4, .25, C.limeB]], blipP: P(t, .8, 4.0, E.lin) });
      const tools = ['nmap', 'Nuclei', 'OWASP ZAP', 'Nikto', 'WPScan', 'Semgrep', 'Trivy', 'Gitleaks', 'Checkov', 'Composer audit', 'Checkpoint'];
      tools.forEach((l, i) => chip(640 + (i % 3) * 200, 150 + Math.floor(i / 3) * 72, l, { p: P(t, .8 + i * .2, 1.2 + i * .2), size: 21, fill: l === 'Checkpoint' ? C.limeSoft : C.card }));
      text('domains: DAST & attack surface · code: SAST, SCA, secrets', 840, 470, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 3.6, 4.6, E.lin) });
      moon(1150, 540, .55, { p: P(t, 5.0, 5.4) });
      text('gentle: rate limits, quiet hours', 930, 555, { font: F.hand(28), align: 'center', p: P(t, 5.2, 6.0, E.lin) });
      caption('A dozen open-source scanners, orchestrated for you.', t, 1.0, 9.0, { hl: 'orchestrated', size: 31 });
    } },
    { d: 8.8, draw(t) {
      for (let i = 0; i < 6; i++) doc(40 + i * 20, 150 + i * 14, 160, 200, { p: P(t, .1 + i * .1, .4 + i * .1), lines: 5 });
      arrow(320, 260, 480, 260, { p: P(t, .9, 1.4), bend: -.15 });
      text('deduplicated, ranked', 390, 200, { font: F.hand(28), align: 'center', p: P(t, 1.2, 1.8, E.lin) });
      const rows = [['Critical', 'SQL injection · /search', C.redSoft], ['High', 'Exposed .git · old-blog', C.redSoft], ['Medium', 'Missing CSP header', C.amberSoft], ['Low', 'Server banner', C.paper2]];
      rows.forEach(([s, l, f], i) => { card(500, 110 + i * 92, 460, 76, { p: P(t, 1.5 + i * .3, 1.9 + i * .3), title: l, size: 20, badge: [s, f] }); });
      const st = ['Acknowledged', 'Fixed', 'Dismissed'];
      st.forEach((l, i) => chip(1100, 170 + i * 80, l, { p: P(t, 3.4 + i * .3, 3.8 + i * .3), align: 'center', size: 22, fill: i === 1 ? C.limeSoft : C.card }));
      text('decisions survive the next scan;', 1080, 460, { font: F.hand(28), align: 'center', c: C.ink2, p: P(t, 4.8, 5.5, E.lin) });
      text('a regression reopens itself', 1080, 498, { font: F.hand(28), align: 'center', c: C.ink2, p: P(t, 5.2, 5.9, E.lin) });
      caption('One list from every tool: triage what matters, not noise.', t, 1.0, 8.8, { hl: 'what matters', size: 31 });
    } },
    { d: 8.4, draw(t) {
      shape(SH.ellipse(260, 300, 140, 140), { p: P(t, .1, .7), fill: C.limeSoft, w: 4, double: true });
      text('B+', 260, 330, { font: F.title(96, 800), align: 'center', p: P(t, .8, 1.3), mode: 'fade' });
      text('posture grade', 260, 490, { font: F.hand(34), align: 'center', p: P(t, 1.2, 1.8, E.lin) });
      const packs = ['ISO 27001', 'SOC 2', 'NIS2', 'DORA', 'PCI DSS', 'GDPR'];
      packs.forEach((l, i) => card(480 + (i % 3) * 250, 140 + Math.floor(i / 3) * 150, 230, 120, { p: P(t, 1.4 + i * .3, 1.8 + i * .3), title: l, size: 22, lines: 2, badge: [['82%', '74%', '91%', '68%', '77%', '88%'][i], C.limeSoft] }));
      text('a worksheet for the auditor, scored from scans you already ran', 840, 500, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 3.6, 4.6, E.lin) });
      caption('Evidence for the auditor: twelve compliance packs.', t, 1.0, 8.4, { hl: 'Evidence', size: 31 });
    } },
    { d: 6.2, draw(t) { endCard(t, 'Scan what you own. Fix what matters.', 'free and open source · self-hosted · built for Laravel teams', { size: 50, ul: 'Fix what matters.' }); } },
  ],
});
