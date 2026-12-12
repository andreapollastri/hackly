/* Hackly and the most sensitive document a company owns: its list of vulnerabilities. */
boot({
  scenes: [
    { d: 4.6, draw(t) {
      titleCard(t, 'Security · GDPR · ownership', 'Who has a copy of your weak spots?', { sub: 'a list of vulnerabilities is a map for attackers', ul: 'weak spots?', size: 60 });
    } },
    { d: 8.4, draw(t) {
      doc(110, 100, 420, 440, { p: P(t, .1, .5), title: 'findings.md', lines: 0 });
      const f = ['SQLi · /search', 'exposed .env · old-blog', 'Stripe key in Git', 'MySQL port open', 'outdated Laravel'];
      f.forEach((l, i) => { text('✗', 140, 190 + i * 64, { font: F.title(24, 800), c: C.red, p: P(t, .5 + i * .3, .7 + i * .3) }); text(l, 175, 190 + i * 64, { font: F.mono(19, 700), p: P(t, .6 + i * .3, 1.1 + i * .3, E.lin) }); });
      stroke(SH.quad([620, 420], [820, 250], [1000, 380]), { dash: [10, 10], w: 3, p: P(t, 2.4, 3.4) });
      text('X', 1030, 400, { font: F.marker(70), c: C.red, p: P(t, 3.3, 3.6), mode: 'fade' });
      text('to you: a to-do list.', 900, 170, { font: F.hand(40), align: 'center', p: P(t, 3.8, 4.4, E.lin) });
      text('to an attacker: a map.', 900, 220, { font: F.hand(40), align: 'center', c: C.red, p: P(t, 4.4, 5.0, E.lin) });
      caption('Your list of vulnerabilities is the most sensitive file you own.', t, .9, 8.4, { hl: 'most sensitive file', size: 31 });
    } },
    { d: 7.8, draw(t) {
      cloud(380, 230, 1.6, { p: P(t, .1, .6), label: 'a scanning SaaS', font: F.hand(36) });
      for (let i = 0; i < 4; i++) person(180 + i * 140, 420, .5, { p: P(t, .8 + i * .2, 1.2 + i * .2), hair: ['short', 'long', 'curly', 'bun'][i], shirt: [C.amber, C.pink, C.cyan, C.blue][i], mood: 'flat' });
      text('their staff, their backups,', 900, 230, { font: F.hand(36), align: 'center', p: P(t, 2.0, 2.7, E.lin) });
      text('their next breach', 900, 280, { font: F.hand(36), align: 'center', c: C.red, p: P(t, 2.6, 3.3, E.lin) });
      text('and your GitHub tokens, too', 900, 360, { font: F.hand(32), align: 'center', c: C.ink2, p: P(t, 3.4, 4.1, E.lin) });
      caption('A hosted scanner keeps a copy — and your tokens.', t, .9, 7.8, { hl: 'keeps a copy', size: 32 });
    } },
    { d: 8.6, draw(t) {
      safe(280, 300, 1.2, { p: P(t, .1, .6), label: 'your server' });
      brandMark(280, 145, .7, { p: P(t, .5, .9) });
      const it = [['findings and raw output', 'in your database'], ['GitHub tokens', 'encrypted at rest, read-only is enough'], ['code clones', 'shallow, and deleted after the scan'], ['every decision', 'on the audit log']];
      it.forEach(([h, s], i) => { check(560, 150 + i * 100, .9, { p: P(t, .5 + i * .5, .8 + i * .5) }); text(h, 600, 160 + i * 100, { font: F.title(30, 800), p: P(t, .6 + i * .5, 1.1 + i * .5) }); text(s, 600, 196 + i * 100, { font: F.hand(30), c: C.ink2, p: P(t, .8 + i * .5, 1.5 + i * .5, E.lin) }); });
      caption('Hackly keeps the findings, the output and the tokens on your server.', t, .9, 8.6, { hl: 'on your server.', size: 30 });
    } },
    { d: 8.4, draw(t) {
      shield(210, 300, 1.5, { p: P(t, .1, .7), hatch: true });
      const it = [['a DNS gate', 'no proof of ownership, no scan'], ['a known scanner IP', 'for the host to allowlist'], ['quiet hours, cooldowns', 'production stays calm'], ['GDPR and NIS2 packs', 'evidence from scans you ran']];
      it.forEach(([h, s], i) => { const x = 440 + (i % 2) * 400, y = 190 + Math.floor(i / 2) * 170; card(x, y - 60, 370, 130, { p: P(t, .6 + i * .45, 1.0 + i * .45), title: h, sub: s }); });
      caption('Safe to run, safe to show: scanning that protects you too.', t, .9, 8.4, { hl: 'protects you too.', size: 31 });
    } },
    { d: 5.6, draw(t) { endCard(t, 'Your weak spots stay home.', 'open source · MIT · self-hosted', { size: 54, ul: 'stay home.' }); } },
  ],
});
