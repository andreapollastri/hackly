/* Product demo: the real panel, from a new domain to evidence for the auditor */
bootDemo({
  "kicker": "Demo · Web panel",
  "title": "Verify, scan, triage, comply",
  "sub": "The real panel, on the demo workspace: about a minute.",
  "cta": "hackly.web.ap.it/docs/quickstart",
  "points": ["Ownership proven before any scan", "One ranked list from a dozen scanners", "Compliance packs from the scans you ran"],
  "chapters": [
    { "clip": "verify", "label": "Prove it is yours", "sub": "One TXT record unlocks a domain", "short": "Verify", "pick": [1, 3, 4, 5],
      "caps": ["Add a domain to scan.", "Hackly gives you one TXT record to publish, with copy buttons.", "And the IP the scanner comes from, so the host can allowlist it.", "Check DNS: once the record is found, the domain is unlocked."] },
    { "clip": "scan", "label": "Scan it", "sub": "Quick, Standard or Deep", "short": "Scan", "pick": [2, 4, 5, 6],
      "caps": ["Pick a profile: each one lists the scanners it runs.", "Every scanner is a job of its own, followed live.", "Rate limits and spacing keep production calm.", "Done: run it again, or export the report."] },
    { "clip": "triage", "label": "Triage, not noise", "sub": "One list from every tool", "short": "Triage", "pick": [0, 2, 3, 6],
      "caps": ["Every scanner reports into one list, High first.", "A finding opens beside the list.", "Where it lives, which scan saw it, and whether your PHP code reaches it.", "A false positive needs a note — and stays dismissed next time."] },
    { "clip": "comply", "label": "Show the auditor", "sub": "Posture and compliance packs", "short": "Comply", "pick": [2, 3, 5],
      "caps": ["A posture grade, with the method behind it.", "Twelve packs — NIS2, ISO 27001, SOC 2, DORA, GDPR and more — control by control.", "Download the posture or a pack as PDF or Markdown."] }
  ]
});
