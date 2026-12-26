/** Proves the CSS is really applied — the reported bug was a fully unstyled page. */
import { chromium } from 'playwright';
const BASE = process.argv[2] || 'http://127.0.0.1:8080';
const b = await chromium.launch();
const cases = [
  ['landing', '/', () => {
    const h1 = document.querySelector('h1');
    return { bodyBg: getComputedStyle(document.body).backgroundColor,
             h1Font: getComputedStyle(h1).fontFamily.slice(0, 18), h1Size: getComputedStyle(h1).fontSize,
             styled: getComputedStyle(h1).fontSize !== '32px' || getComputedStyle(document.body).backgroundColor !== 'rgb(255, 255, 255)' };
  }],
  ['login', '/portal/login.php', () => {
    const f = document.querySelector('.field'); const bt = document.querySelector('button[type=submit]');
    return { inputRadius: f ? getComputedStyle(f).borderRadius : 'NONE',
             buttonBg: bt ? getComputedStyle(bt).backgroundColor : 'NONE' };
  }],
  ['signup', '/portal/signup.php', () => {
    const bt = document.querySelector('button[type=submit]');
    return { buttonBg: bt ? getComputedStyle(bt).backgroundColor : 'NONE',
             buttonRadius: bt ? getComputedStyle(bt).borderRadius : 'NONE' };
  }],
];
let problems = 0;
for (const [label, path, probe] of cases) {
  const ctx = await b.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2 });
  const p = await ctx.newPage();
  const bad = [];
  p.on('requestfailed', (r) => bad.push(r.url().split('/').slice(-2).join('/') + ' :: ' + (r.failure()?.errorText || '')));
  await p.goto(BASE + path, { waitUntil: 'networkidle' });
  const localBlocked = bad.filter((x) => !/fonts.g|googleapis|gstatic/.test(x));
  const res = await p.evaluate(probe);
  console.log(label.padEnd(8), JSON.stringify(res), localBlocked.length ? 'BLOCKED:' + localBlocked.join(',') : 'css loaded ok');
  problems += localBlocked.length;
  await ctx.close();
}
await b.close();
console.log(problems ? 'PROBLEMS: ' + problems : 'all local subresources load on every page');
