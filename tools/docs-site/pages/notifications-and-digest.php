<?php

return [
    'path' => '/docs/notifications-and-digest/',
    'title' => 'Notifications & digest',
    'nav' => 'Notifications & digest',
    'h1' => 'Notifications, and the week by email',
    'description' => 'Hackly notifications: a scan that completes or fails, the bell and the notifications page; the weekly digest by email every Sunday — grade, open findings, what is new, fixed or dismissed, failed scans and stale assets — and hackly:digest.',
    'lead' => 'Hackly tells you when a scan ends, in the panel, and sums up the week by email on Sunday morning. It does not page anyone at night.',
    'og' => ['title' => 'Notifications, and {the week by email}', 'kicker' => 'Docs · Operate'],
    'body' => function () { ?>

<h2 id="bell">The bell</h2>
<?= shot('notifications', 'The notifications popover: two scans completed with their counts, and the weekly digest') ?>
<p>Every user gets a notification when a scan of a target or a repository <strong>completes</strong> — with its High, Medium and Low — or <strong>fails</strong>, with the reason, and one when the weekly digest is ready. The bell counts the unread ones; a click opens the scan. <strong>Mark all read</strong> clears the count, and the bin beside it clears the list.</p>

<h2 id="weekly-digest">The weekly digest</h2>
<p>Every Sunday at 08:00 — <code>HACKLY_DIGEST_TIME</code>, in <code>HACKLY_DIGEST_TIMEZONE</code> or else the application’s timezone — every user receives the last seven days by email:</p>
<ul>
  <li>the posture grade and score;</li>
  <li>open findings by severity, and what is new this week;</li>
  <li>what was fixed, and what was dismissed as a false positive — with its note;</li>
  <li>scans that failed;</li>
  <li>what needs a look: targets not verified, paused assets, and anything without a completed scan in 30 days.</li>
</ul>
<p>The same snapshot is in the bell, and at <code>GET /api/v1/digest</code>. <code>HACKLY_DIGEST_ENABLED=false</code> turns it off.</p>
<?= code('php artisan hackly:digest --dry-run    # print it, send nothing
php artisan hackly:digest              # send it now', 'bash') ?>
<p>The scheduler has to run for the digest to go out, and the mailer has to be real — <code>MAIL_MAILER=log</code> only writes it to the log. See <a href="/docs/production/">In production</a>.</p>
<?php },
];
