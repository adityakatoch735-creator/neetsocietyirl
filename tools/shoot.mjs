/**
 * Renders the portal with a real browser so the clone can be checked against the
 * reference screenshots. Usage: node tools/shoot.mjs [base-url]
 * Writes PNGs to shots/ (gitignored).
 */
import { adminCreds } from './creds.mjs';
import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

const BASE = process.argv[2] || 'http://127.0.0.1:8080';
const OUT = path.resolve(process.cwd(), 'shots');
fs.mkdirSync(OUT, { recursive: true });


/** Scroll the whole page so IntersectionObserver reveals every section before capture. */
async function revealAll(page) {
  await page.evaluate(async () => {
    const h = document.body.scrollHeight;
    for (let y = 0; y <= h; y += 260) {
      window.scrollTo(0, y);
      await new Promise((r) => setTimeout(r, 40));
    }
    window.scrollTo(0, 0);
    await new Promise((r) => setTimeout(r, 250));
  });
}

const browser = await chromium.launch();
const errors = [];

async function session(ctxOpts, label) {
  const ctx = await browser.newContext(ctxOpts);
  const page = await ctx.newPage();
  page.on('console', (m) => { if (m.type() === 'error') errors.push(`${label}: ${m.text()}`); });
  page.on('pageerror', (e) => errors.push(`${label}: pageerror ${e.message}`));
  return { ctx, page };
}

/* ---------- student, mobile (matches the reference screenshots) ---------- */
const email = `shoot${Math.floor(Math.random() * 1e6)}@gmail.com`;
const { page } = await session({
  viewport: { width: 390, height: 844 },
  deviceScaleFactor: 2,
  isMobile: true,
  hasTouch: true,
}, 'mobile');

await page.goto(`${BASE}/portal/signup.php`, { waitUntil: 'networkidle' });
await page.fill('input[name="name"]', 'Aarav Sharma');
await page.fill('input[name="email"]', email);
await page.fill('input[name="password"]', 'student1234');
const yr = await page.$('select[name="target_year"]');
if (yr) { await yr.selectOption({ index: 1 }).catch(() => {}); }
await page.click('button[type="submit"]');
await page.waitForURL('**/roadmap.php', { timeout: 15000 });

// a little progress so the bars/dots are not all empty
await page.goto(`${BASE}/portal/roadmap.php`, { waitUntil: 'networkidle' });
await page.waitForTimeout(300);
await revealAll(page);
await page.screenshot({ path: `${OUT}/01-roadmap.png`, fullPage: true });

// mark 3 chapters done from inside the modal, then reshoot the roadmap
await page.goto(`${BASE}/portal/subject.php?slug=physics`, { waitUntil: 'networkidle' });
await page.screenshot({ path: `${OUT}/02-subject.png`, fullPage: true });

await page.click('.chap-row >> nth=0');
await page.waitForTimeout(700);
await page.screenshot({ path: `${OUT}/03-chapter-modal.png`, fullPage: false });

// practice CTA inside the sheet
const practice = await page.$('a:has-text("practice")');
if (practice) {
  await practice.click().catch(() => {});
  await page.waitForTimeout(900);
  await page.screenshot({ path: `${OUT}/04-quiz.png`, fullPage: false });
  const opts = await page.$$('.opt');
  if (opts.length) { await opts[0].click().catch(() => {}); }
  const nxt = await page.$('button:has-text("Next"), a:has-text("Next")');
  if (nxt) { await nxt.click().catch(() => {}); await page.waitForTimeout(400); }
  await page.screenshot({ path: `${OUT}/05-quiz-answered.png`, fullPage: false });
  const sub = await page.$('button:has-text("Submit"), a:has-text("Submit")');
  if (sub) { await sub.click().catch(() => {}); await page.waitForTimeout(1200); }
  await page.screenshot({ path: `${OUT}/06-review.png`, fullPage: true });
}

for (const [name, url] of [['07-dashboard', '/portal/dashboard.php'], ['08-practice', '/portal/practice.php'],
                           ['09-notes', '/portal/notes.php'], ['10-profile', '/portal/profile.php']]) {
  await page.goto(`${BASE}${url}`, { waitUntil: 'networkidle' });
  await page.waitForTimeout(250);
  await page.screenshot({ path: `${OUT}/${name}.png`, fullPage: true });
}

/* ---------- landing + admin, desktop ---------- */
const { page: d } = await session({ viewport: { width: 1360, height: 900 }, deviceScaleFactor: 1 }, 'desktop');
await d.goto(`${BASE}/index.php`, { waitUntil: 'networkidle' });
await d.waitForTimeout(400);
await revealAll(d);
await d.screenshot({ path: `${OUT}/11-landing-top.png`, fullPage: false });
await d.screenshot({ path: `${OUT}/12-landing-full.png`, fullPage: true });

await d.goto(`${BASE}/portal/login.php`, { waitUntil: 'networkidle' });
await d.fill('input[name="email"]', adminCreds().email);
await d.fill('input[name="password"]', adminCreds().pass);
await d.click('button[type="submit"]');
await d.waitForTimeout(1200);
for (const [name, url] of [['13-admin-dash', '/portal/admin/index.php'],
                           ['14-admin-chapters', '/portal/admin/manage.php?type=chapters'],
                           ['15-admin-editor', '/portal/admin/manage.php?type=chapters&new=1'],
                           ['16-admin-questions', '/portal/admin/manage.php?type=questions'],
                           ['17-admin-bulk', '/portal/admin/bulk.php'],
                           ['18-admin-users', '/portal/admin/users.php'],
                           ['19-admin-settings', '/portal/admin/settings.php']]) {
  await d.goto(`${BASE}${url}`, { waitUntil: 'networkidle' });
  await d.waitForTimeout(200);
  await d.screenshot({ path: `${OUT}/${name}.png`, fullPage: url.includes('chapters') && !url.includes('type=chapters&new') });
}
await d.goto(`${BASE}/portal/roadmap.php`, { waitUntil: 'networkidle' });
await d.waitForTimeout(300);
await d.screenshot({ path: `${OUT}/20-roadmap-desktop.png`, fullPage: false });
await d.goto(`${BASE}/portal/dashboard.php`, { waitUntil: 'networkidle' });
await d.screenshot({ path: `${OUT}/21-dashboard-desktop.png`, fullPage: true });

await browser.close();
console.log('shots written to', OUT);
console.log(errors.length ? 'CONSOLE ERRORS:\n' + errors.slice(0, 25).join('\n') : 'no console errors');
