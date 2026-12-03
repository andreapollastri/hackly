// The screenshots of the docs site and the README: every screen of Hackly, light and dark, 1440×900 at 2x,
// from the fictional demo workspace (php artisan db:seed --class=DemoSeeder). They land in out/ (not committed);
// tools/docs-site/media.mjs turns them into the WebP files the site and the README show.
//
//   php artisan migrate:fresh --seed && php artisan db:seed --class=DemoSeeder
//   php artisan serve --port=8765
//   cd tools/screenshots && npm install && node shots.mjs [--base=http://127.0.0.1:8765] [--chrome=/path/to/chrome] [--only=dashboard,targets]
//
// Sign-in: admin@hackly.test / password, the seeded administrator.

import { mkdir } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const arg = (name, fallback) => process.argv.find((a) => a.startsWith(`--${name}=`))?.slice(name.length + 3) ?? fallback;
const base = arg('base', 'http://127.0.0.1:8765');
const chrome = arg('chrome');
const only = arg('only')?.split(',');
const themes = arg('themes', 'light,dark').split(',');
const out = join(dirname(fileURLToPath(import.meta.url)), 'out');
await mkdir(out, { recursive: true });

const browser = await chromium.launch(chrome ? { executablePath: chrome, args: ['--no-sandbox'] } : {});

for (const theme of themes) {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2, colorScheme: theme });
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (err) => errors.push(err.message));
    const shot = async (name) => {
        if (only && !only.includes(name)) return;
        await page.waitForTimeout(500);
        await page.screenshot({ path: join(out, theme === 'light' ? `${name}.png` : `${name}-${theme}.png`) });
        process.stdout.write(`${name} `);
    };
    const visit = async (path) => {
        await page.goto(`${base}${path}`, { waitUntil: 'networkidle' });
        await page.waitForTimeout(300);
    };
    const xsrf = async () => decodeURIComponent((await context.cookies()).find((c) => c.name === 'XSRF-TOKEN')?.value ?? '');

    await visit('/login');
    await shot('login');
    await page.fill('#email', 'admin@hackly.test');
    await page.fill('#password', 'password');
    await page.click('button[type=submit]');
    await page.waitForURL(`${base}/`);
    await page.waitForLoadState('networkidle');
    await shot('dashboard');

    await visit('/targets');
    await shot('targets');
    await page.click('button:has-text("Add target") >> nth=0');
    await page.waitForTimeout(300);
    await page.fill('[role=dialog] input >> nth=0', 'shop.acme.dev');
    await shot('target-add');
    await page.keyboard.press('Escape');

    // an unverified target: the guided DNS verification
    await page.click('text=staging.acme.dev');
    await page.waitForLoadState('networkidle');
    await shot('target-verification');

    await visit('/targets');
    await page.click('text=acme.dev >> nth=0');
    await page.waitForLoadState('networkidle');
    await shot('target');
    await page.click('button:has-text("Start scan")');
    await shot('new-scan');
    await page.keyboard.press('Escape');

    await visit('/repositories');
    await shot('repositories');
    await page.click('text=acme/storefront');
    await page.waitForLoadState('networkidle');
    await shot('repository');

    await visit('/scans');
    await shot('scans');
    await page.click('tbody tr:has-text("Running")');
    await page.waitForLoadState('networkidle');
    await shot('scan-running');
    await visit('/scans');
    await page.click('tbody tr:has-text("Completed") >> nth=0');
    await page.waitForLoadState('networkidle');
    await shot('scan-report');

    await visit('/findings');
    await shot('findings');
    await page.click('tbody tr >> nth=0');
    await page.waitForTimeout(900);
    await shot('finding-detail');
    await page.keyboard.press('Escape');

    await visit('/penetration-tests');
    await shot('pentests');
    await page.click('tbody tr >> nth=0');
    await page.waitForLoadState('networkidle');
    await shot('pentest');
    await visit('/penetration-tests/create');
    await shot('pentest-new');

    await visit('/compliance');
    await shot('compliance');

    await visit('/scanner-health');
    await shot('scanner-health');

    await visit('/updates');
    await shot('updates');

    await visit('/github-tokens');
    await shot('github-tokens');

    await visit('/users');
    await shot('users');

    await visit('/profile');
    await page.click('button:has-text("Set up") >> nth=0');
    await page.waitForLoadState('networkidle');
    await page.locator('#two-factor').scrollIntoViewIfNeeded();
    await page.evaluate(() => window.scrollBy(0, -80));
    await shot('two-factor');
    await page.request.delete(`${base}/profile/two-factor/app/setup`, { headers: { 'X-XSRF-TOKEN': await xsrf() } });

    await visit('/');
    await page.click('button[aria-label="Notifications"]');
    await page.waitForTimeout(800);
    await shot('notifications');
    await page.keyboard.press('Escape');

    await page.keyboard.press('Control+k');
    await page.waitForTimeout(300);
    await page.keyboard.type('acme');
    await page.waitForTimeout(900);
    await shot('command');

    console.log(`\n${theme}: ${errors.length ? errors.join('\n') : 'no errors'}`);
    await context.close();
}

await browser.close();
