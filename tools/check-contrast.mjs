/**
 * Walks every page and flags visible text whose colour is too close to the
 * colour actually painted behind it (the bug class behind "the layout looks broken").
 * Usage: node tools/check-contrast.mjs [base-url]
 */
import { adminCreds } from './creds.mjs';
import { chromium } from 'playwright';
const BASE = process.argv[2] || 'http://127.0.0.1:8080';
const b = await chromium.launch();
const ctx = await b.newContext({ viewport: { width: 390, height: 900 } });
const p = await ctx.newPage();

/* sign in so the app pages render */
const email = `contrast${Math.floor(Math.random() * 1e6)}@gmail.com`;
await p.goto(`${BASE}/portal/signup.php`, { waitUntil: 'networkidle' });
await p.fill('input[name="name"]', 'Contrast Probe');
await p.fill('input[name="email"]', email);
await p.fill('input[name="password"]', 'student1234');
await p.click('button[type="submit"]');
await p.waitForURL('**/roadmap.php', { timeout: 15000 }).catch(() => {});

const PROBE = () => {
  const parse = (c) => { const m = (c || '').match(/[\d.]+/g); return m ? m.slice(0, 4).map(Number) : null; };
  const alpha = (a) => {
    if (a === undefined) return 1;
    return a <= 1 ? a : a / 255;          // CSS rgba() writes 0..1, some tools write 0..255
  };
  /* composite fg (possibly rgba) over an opaque bg */
  const over = (fg, bg) => {
    const a = alpha(fg[3]);
    return a >= 1 ? fg.slice(0, 3) : fg.slice(0, 3).map((v, i) => v * a + bg[i] * (1 - a));
  };
  const lin = (v) => { const s = v / 255; return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4); };
  const L = (rgb) => 0.2126 * lin(rgb[0]) + 0.7152 * lin(rgb[1]) + 0.0722 * lin(rgb[2]);
  const ratio = (a, b) => { const l1 = L(a), l2 = L(b); return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05); };

  /* the real painted backdrop: first opaque ancestor background, gradients sampled */
  const backdrop = (el) => {
    for (let n = el; n; n = n.parentElement) {
      const cs = getComputedStyle(n);
      const rgb = parse(cs.backgroundColor);
      if (rgb && alpha(rgb[3]) > 0.9) return rgb.slice(0, 3);
      /* gradients: use the darkest stop, which is what most of the band looks like */
      const gi = cs.backgroundImage;
      if (gi && gi !== 'none' && /gradient/.test(gi)) {
        const nums = gi.match(/[\d.]+/g);
        let best = null;
        for (let i = 0; i + 2 < Math.min(nums.length, 12); i += 3) {
          const c = [Number(nums[i]), Number(nums[i + 1]), Number(nums[i + 2])];
          if (best === null || L(c) < L(best)) best = c;
        }
        if (best) return best;
      }
    }
    return [255, 255, 255];
  };

  const out = [];
  document.querySelectorAll('h1,h2,h3,h4,b,p,a,span,td,label,li,div').forEach((el) => {
    if (el.offsetParent === null && getComputedStyle(el).position !== 'fixed') return;
    const txt = (el.textContent || '').trim();
    if (txt.length < 3 || el.children.length) return;          // leaf text nodes only
    const cs = getComputedStyle(el);
    const fg = parse(cs.color), bg = backdrop(el);
    if (!fg) return;
    const r = ratio(over(fg, bg), bg);
    const size = parseFloat(cs.fontSize), weight = parseInt(cs.fontWeight, 10) || 400;
    const large = size >= 24 || (size >= 18.66 && weight >= 700);
    if (r < (large ? 3 : 4.5) - 0.02) {
      out.push({ text: txt.slice(0, 40), color: cs.color, bg: 'rgb(' + bg.map(Math.round).join(',') + ')',
                 ratio: +r.toFixed(2), need: large ? 3 : 4.5, size: Math.round(size) });
    }
  });
  return out;
};

const pages = ['/', '/portal/roadmap.php', '/portal/subject.php?slug=physics', '/portal/practice.php',
               '/portal/dashboard.php', '/portal/notes.php', '/portal/profile.php', '/portal/login.php'];
let total = 0;
for (const path of pages) {
  await p.goto(BASE + path, { waitUntil: 'networkidle' });
  await p.evaluate(() => window.scrollTo(0, 1200)).catch(() => {});
  const hits = await p.evaluate(PROBE);
  total += hits.length;
  console.log((path + '                                   ').slice(0, 38), hits.length ? '' : 'ok');
  hits.slice(0, 6).forEach((h) => console.log('    LOW  "' + h.text + '"  fg=' + h.color + ' bg=' + h.bg + ' ratio=' + h.ratio));
}

/* admin panel uses the same palette but its own layouts */
const actx = await b.newContext({ viewport: { width: 1360, height: 900 } });
const ap = await actx.newPage();
await ap.goto(`${BASE}/portal/login.php`, { waitUntil: 'networkidle' });
await ap.fill('input[name="email"]', adminCreds().email);
await ap.fill('input[name="password"]', adminCreds().pass);
await ap.click('button[type="submit"]');
await ap.waitForTimeout(1200);
for (const path of ['/portal/admin/index.php', '/portal/admin/manage.php?type=chapters',
                    '/portal/admin/manage.php?type=questions', '/portal/admin/manage.php?type=chapters&new=1',
                    '/portal/admin/users.php', '/portal/admin/settings.php', '/portal/admin/bulk.php']) {
  await ap.goto(BASE + path, { waitUntil: 'networkidle' });
  const hits = await ap.evaluate(PROBE);
  total += hits.length;
  console.log((path + '                                   ').slice(0, 46), hits.length ? '' : 'ok');
  hits.slice(0, 4).forEach((h) => console.log('    LOW  "' + h.text + '"  fg=' + h.color + ' bg=' + h.bg + ' ratio=' + h.ratio));
}
await actx.close();

await b.close();
console.log(total ? '\nlow-contrast items: ' + total : '\nno low-contrast text found');
