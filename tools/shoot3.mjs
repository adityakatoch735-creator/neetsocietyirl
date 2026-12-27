/** Capture the answer-review screen directly (submit through the API, then open ?review=1). */
import { chromium } from 'playwright';
const BASE = process.argv[2] || 'http://127.0.0.1:8080';
const b = await chromium.launch();
const ctx = await b.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true });
const p = await ctx.newPage();
const email = `shoot3${Math.floor(Math.random() * 1e6)}@gmail.com`;
await p.goto(`${BASE}/portal/signup.php`, { waitUntil: 'networkidle' });
await p.fill('input[name="name"]', 'Ananya Rao');
await p.fill('input[name="email"]', email);
await p.fill('input[name="password"]', 'student1234');
await p.click('button[type="submit"]');
await p.waitForURL('**/roadmap.php', { timeout: 15000 });

// pick a chapter with questions
await p.goto(`${BASE}/portal/practice.php`, { waitUntil: 'networkidle' });
const href = await p.evaluate(() => {
  const a = [...document.querySelectorAll('a[href*="quiz.php"]')].map((x) => x.href).find((h) => /chapter=\d+/.test(h));
  return a || null;
});
const cid = (href.match(/chapter=(\d+)/) || [])[1];
await p.goto(`${BASE}/portal/quiz.php?chapter=${cid}`, { waitUntil: 'networkidle' });
const csrf = await p.evaluate(() => window.CSRF);
const ids = await p.getAttribute('.quiz-wrap [data-ids], [data-ids]', 'data-ids');
const list = JSON.parse(ids);
// answer: first option for half, correct-looking spread for the rest -> produces right AND wrong
const answers = {};
list.forEach((_, i) => { answers[i] = i % 2; });
await p.evaluate(async ([csrf, cid, ids, answers]) => {
  const fd = new FormData();
  fd.append('csrf', csrf); fd.append('chapter_id', cid);
  fd.append('ids', JSON.stringify(ids)); fd.append('answers', JSON.stringify(answers)); fd.append('seconds', '95');
  await fetch('api.php?do=submit-attempt', { method: 'POST', body: fd });
}, [csrf, cid, list, answers]);
await p.goto(`${BASE}/portal/quiz.php?chapter=${cid}&review=1`, { waitUntil: 'networkidle' });
await p.waitForTimeout(400);
await p.screenshot({ path: 'shots/40-review-score.png' });
await p.evaluate(() => window.scrollTo(0, 620));
await p.waitForTimeout(250);
await p.screenshot({ path: 'shots/41-review-detail.png' });
await b.close();
console.log('review captured for chapter', cid);
