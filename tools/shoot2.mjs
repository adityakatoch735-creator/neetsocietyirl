/**
 * Focused captures: quiz, answer review, and the chapter sheet scrolled to the
 * notes + practice block. Viewport shots only, so fixed overlays render correctly.
 * Usage: node tools/shoot2.mjs [base-url]
 */
import { chromium } from 'playwright';
import path from 'node:path';
import fs from 'node:fs';

const BASE = process.argv[2] || 'http://127.0.0.1:8080';
const OUT = path.resolve(process.cwd(), 'shots');
fs.mkdirSync(OUT, { recursive: true });

const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true });
const page = await ctx.newPage();
const errors = [];
page.on('pageerror', (e) => errors.push('pageerror: ' + e.message));
page.on('console', (m) => { if (m.type() === 'error') errors.push('console: ' + m.text()); });

/* sign in as a student with a little history */
const email = `shoot2${Math.floor(Math.random() * 1e6)}@gmail.com`;
await page.goto(`${BASE}/portal/signup.php`, { waitUntil: 'networkidle' });
await page.fill('input[name="name"]', 'Riya Verma');
await page.fill('input[name="email"]', email);
await page.fill('input[name="password"]', 'student1234');
await page.click('button[type="submit"]');
await page.waitForURL('**/roadmap.php', { timeout: 15000 });

/* find a chapter that has questions */
await page.goto(`${BASE}/portal/practice.php`, { waitUntil: 'networkidle' });
const href = await page.evaluate(() => {
  const a = [...document.querySelectorAll('a[href*="quiz.php"]')].map((x) => x.getAttribute('href'))
    .find((h) => /chapter=(\d+)/.test(h));
  return a || null;
});
if (!href) { console.log('no quiz link found on practice page'); }
const quizUrl = href && href.startsWith('http') ? href : `${BASE}/portal/${href ? href.replace(/^\/?portal\//, '') : 'quiz.php?chapter=2'}`;

/* ---------- quiz, unanswered ---------- */
await page.goto(quizUrl, { waitUntil: 'networkidle' });
await page.waitForTimeout(300);
await page.screenshot({ path: `${OUT}/30-quiz-start.png` });

/* answer every question, leaving one wrong on purpose */
const answered = await page.evaluate(() => document.querySelectorAll('.q-card').length);
for (let i = 0; i < answered; i++) {
  const cards = await page.$$('.q-card');
  const opts = await cards[i].$$('.opt');
  if (opts.length) { await opts[i % 2 === 0 ? 0 : 1].click(); }
  await page.waitForTimeout(60);
}
await page.screenshot({ path: `${OUT}/31-quiz-answered.png` });

const submit = await page.$('button:has-text("Submit"), a:has-text("Submit")');
if (submit) { await submit.click(); await page.waitForTimeout(1500); }
await page.screenshot({ path: `${OUT}/32-review-top.png` });
await page.evaluate(() => window.scrollTo(0, 900));
await page.waitForTimeout(250);
await page.screenshot({ path: `${OUT}/33-review-body.png` });

/* ---------- chapter sheet: notes + practice block ---------- */
const cid = (quizUrl.match(/chapter=(\d+)/) || [])[1] || '1';
await page.goto(`${BASE}/portal/subject.php?slug=physics`, { waitUntil: 'networkidle' });
await page.click('.chap-row >> nth=0');
await page.waitForTimeout(700);
await page.evaluate(() => { const s = document.querySelector('.sheet, .sheet-panel, .backdrop .sheet'); if (s) s.scrollTop = 700; });
await page.waitForTimeout(250);
await page.screenshot({ path: `${OUT}/34-sheet-notes.png` });
await page.evaluate(() => { const s = document.querySelector('.sheet, .sheet-panel, .backdrop .sheet'); if (s) s.scrollTop = s.scrollHeight; });
await page.waitForTimeout(250);
await page.screenshot({ path: `${OUT}/35-sheet-practice.png` });

/* dashboard with real numbers now */
await page.goto(`${BASE}/portal/dashboard.php`, { waitUntil: 'networkidle' });
await page.waitForTimeout(300);
await page.screenshot({ path: `${OUT}/36-dashboard.png`, fullPage: true });
await page.goto(`${BASE}/portal/roadmap.php`, { waitUntil: 'networkidle' });
await page.waitForTimeout(300);
await page.screenshot({ path: `${OUT}/37-roadmap-progress.png` });

await browser.close();
console.log('ok: quiz shots written | chapter=' + cid);
console.log(errors.length ? 'ERRORS:\n' + errors.slice(0, 12).join('\n') : 'no console errors');
