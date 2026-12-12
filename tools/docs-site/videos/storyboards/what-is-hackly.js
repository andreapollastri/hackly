/* What is Hackly? The subdomain everybody forgot, and how it gets found first by you. */
const S = (n) => '/docs/img/shots/' + n + '.webp';
boot({
  scenes: [
    { d: 5.2, draw(t) {
      brandMark(640, 230, 2.2, { p: P(t, .2, 1.0, E.lin) });
      heading('Meet Hackly.', 640, 420, t, .9, { size: 92 });
      text('find what an attacker would find — first, and on your own server', 640, 492, { font: F.hand(40), align: 'center', c: C.ink2, p: P(t, 1.8, 3.0, E.lin) });
    } },
    { d: 8.2, draw(t) {
      const subs = ['acme.dev', 'shop.acme.dev', 'api.acme.dev', 'mail.acme.dev', 'staging.acme.dev', 'old-blog.acme.dev'];
      subs.forEach((d, i) => chip(110, 110 + i * 70, d, { p: P(t, .2 + i * .2, .5 + i * .2), font: F.mono(19, 700), fill: i === 5 ? C.amberSoft : C.card }));
      if (t > 2.0) ring(230, 460, 170, 34, { p: P(t, 2.0, 2.7), c: C.red });
      text('launched in 2019, forgotten in 2020', 520, 470, { font: F.hand(30), c: C.ink2, p: P(t, 2.4, 3.2, E.lin) });
      browser(540, 110, 400, 220, { p: P(t, 3.0, 3.5), url: 'old-blog.acme.dev/.env' });
      text('DB_PASSWORD=…', 740, 230, { font: F.mono(20, 700), align: 'center', c: C.red, p: P(t, 3.6, 4.2, E.lin) });
      thief(1080, 250, .95, { p: P(t, 4.2, 4.8) });
      bubble(980, 80, 240, 70, { p: P(t, 4.8, 5.2), tail: [1060, 170], text: 'found one.', size: 32 });
      caption('Every company forgets a subdomain. Attackers don’t.', t, .9, 8.2, { hl: 'Attackers don’t.' });
    } },
    { d: 8.6, draw(t) {
      const map = screen(60, 70, 740, 480, { p: P(t, .1, .5), img: S('target-verification'), url: 'hackly.acme.dev/targets/staging', focus: [.42, .42, 1.6], k: P(t, 1.0, 2.2) });
      if (t > 2.4) { const [x, y] = map(.45, .5); ring(x, y, 250, 30, { p: P(t, 2.4, 3.1), c: C.limeInk }); }
      text('No DNS record,', 1030, 220, { font: F.title(44, 800), align: 'center', p: P(t, 3.0, 3.5) });
      text('no scan.', 1030, 280, { font: F.title(44, 800), align: 'center', p: P(t, 3.4, 3.9) });
      text('you scan what you own —', 1030, 370, { font: F.hand(32), align: 'center', c: C.ink2, p: P(t, 4.2, 4.9, E.lin) });
      text('and nobody else’s', 1030, 410, { font: F.hand(32), align: 'center', c: C.ink2, p: P(t, 4.6, 5.3, E.lin) });
      caption('First, prove the domain is yours: one TXT record.', t, .9, 8.6, { hl: 'prove the domain is yours' });
    } },
    { d: 8.4, draw(t) {
      radar(330, 310, 200, { p: P(t, .1, .6), blips: [[.6, .5, C.red], [2.2, .72, C.amber], [3.9, .35, C.red], [5.1, .8, C.amber]], blipP: P(t, .8, 4.0, E.lin) });
      const tools = [['nmap', 'ports'], ['Nuclei', 'known flaws'], ['OWASP ZAP', 'the web app'], ['Gitleaks', 'secrets in Git'], ['Trivy · Semgrep', 'the code'], ['Checkpoint', 'Laravel checks']];
      tools.forEach(([l, s], i) => { const x = 700 + (i % 2) * 280, y = 150 + Math.floor(i / 2) * 110; chip(x, y, l, { p: P(t, .9 + i * .3, 1.3 + i * .3), size: 22, fill: C.card }); text(s, x + 6, y + 42, { font: F.hand(26), c: C.ink2, p: P(t, 1.1 + i * .3, 1.7 + i * .3, E.lin) }); });
      moon(1180, 520, .45, { p: P(t, 3.6, 4.0) });
      text('rate limits, quiet hours: kind to production', 900, 530, { font: F.hand(28), align: 'center', p: P(t, 3.8, 4.6, E.lin) });
      caption('A dozen open-source scanners, run for you — gently.', t, .9, 8.4, { hl: 'run for you' });
    } },
    { d: 8.8, draw(t) {
      const map = screen(60, 70, 760, 490, { p: P(t, .1, .5), img: S('findings'), url: 'hackly.acme.dev/findings', focus: [.45, .62, 1.45], k: P(t, .9, 2.1) });
      if (t > 2.3) { const [x, y] = map(.33, .57); ring(x, y, 150, 26, { p: P(t, 2.3, 3.0), c: C.red }); }
      if (t > 3.1) { const [x, y] = map(.33, .5); ring(x, y, 150, 24, { p: P(t, 3.1, 3.8), c: C.red }); }
      note(860, 120, 360, 110, ['a live Stripe key,', 'committed last week'], { p: P(t, 2.6, 3.1), rot: .03 });
      note(870, 270, 340, 110, ['a .env file,', 'committed to a repo'], { p: P(t, 3.4, 3.9), rot: -.03 });
      note(860, 420, 360, 110, ['one list, ranked —', 'not twelve reports'], { p: P(t, 4.4, 4.9), rot: .02, fill: C.limeSoft });
      caption('Every tool reports into one list, the worst first.', t, .9, 8.8, { hl: 'the worst first.' });
    } },
    { d: 8.4, draw(t) {
      const map = screen(60, 70, 700, 470, { p: P(t, .1, .5), img: S('finding-detail'), url: 'hackly.acme.dev/findings/…', focus: [.42, .62, 1.7], k: P(t, .8, 2.0) });
      if (t > 2.2) { const [x, y] = map(.3, .625); ring(x, y, 90, 26, { p: P(t, 2.2, 2.8), c: C.red }); }
      const st = [['Acknowledged', C.card], ['Fixed', C.limeSoft], ['False positive, with a note', C.card]];
      st.forEach(([l, f], i) => chip(1010, 170 + i * 80, l, { p: P(t, 2.8 + i * .3, 3.2 + i * .3), align: 'center', size: 22, fill: f }));
      text('decisions survive the next scan;', 1010, 440, { font: F.hand(30), align: 'center', p: P(t, 4.0, 4.7, E.lin) });
      text('a regression reopens itself', 1010, 480, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 4.4, 5.1, E.lin) });
      caption('Is it reachable from your code? Decide once, and it stays decided.', t, .9, 8.4, { hl: 'stays decided.', size: 30 });
    } },
    { d: 8.0, draw(t) {
      const map = screen(60, 70, 720, 470, { p: P(t, .1, .5), img: S('compliance'), url: 'hackly.acme.dev/compliance', focus: [.6, .72, 1.3], k: P(t, .8, 2.0) });
      person(980, 230, .9, { p: P(t, 1.8, 2.3), hair: 'bun', shirt: C.cyan, mood: 'happy', glasses: true });
      bubble(880, 60, 300, 76, { p: P(t, 2.5, 2.9), tail: [960, 160], text: 'NIS2 evidence?', size: 32 });
      chip(1000, 470, 'PDF · Markdown', { p: P(t, 3.6, 4.0), align: 'center', size: 24, fill: C.limeSoft, icon: 'check' });
      caption('Show the auditor: NIS2, ISO 27001, SOC 2, DORA — from scans you already ran.', t, .9, 8.0, { hl: 'from scans you already ran.', size: 28 });
    } },
    { d: 6.8, draw(t) {
      const cols = [['on your server', () => house(250, 260, 1.4, { p: P(t, .2, .7), roof: C.lime }), 'findings never leave it'], ['open source', () => doc(570, 160, 140, 180, { p: P(t, .6, 1.1), title: 'MIT', lines: 6 }), 'scanners you already trust'], ['only what you own', () => lock(1030, 270, 1.4, { p: P(t, 1.0, 1.5) }), 'a gate, not a permission']];
      cols.forEach(([h, draw, sub], i) => { draw(); text(h, 250 + i * 390, 420, { font: F.title(32, 800), align: 'center', p: P(t, .5 + i * .4, 1.0 + i * .4) }); text(sub, 250 + i * 390, 465, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, .9 + i * .4, 1.6 + i * .4, E.lin) }); });
      caption('Self-hosted, open source, and it only scans what you own.', t, .9, 6.8, { hl: 'only scans what you own.', size: 31 });
    } },
    { d: 5.6, draw(t) { endCard(t, 'Scan what you own. Fix what matters.', 'free and open source · self-hosted · built for Laravel teams', { size: 50, ul: 'Fix what matters.' }); } },
  ],
}, [S('target-verification'), S('findings'), S('finding-detail'), S('compliance')]);
