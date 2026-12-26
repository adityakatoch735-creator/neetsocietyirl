#!/usr/bin/env node
/**
 * Fetches real, top-ranked YouTube lectures for every chapter in the NEET syllabus
 * and writes tools/lectures.json, which tools/seed.php consumes.
 *
 *   node tools/fetch-lectures.mjs            # all chapters
 *   node tools/fetch-lectures.mjs P1 P4      # only those chapter codes
 *
 * Re-running refreshes the file; nothing is written to the database directly.
 */
import { writeFileSync, existsSync, readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const here = path.dirname(fileURLToPath(import.meta.url));
const only = process.argv.slice(2).filter((a) => !a.startsWith('--'));
const CONC = Number(process.env.CONC || 5);
const OUT = path.join(here, 'lectures.json');

/* ---- 1. pull the chapter list straight from the PHP syllabus source ---- */
const phpDump = execFileSync('/home/user/tools/php', [
  '-r',
  `require_once '${path.join(here, '..', 'includes', 'seed-syllabus.php')}';
   $p = ['physics'=>'P','chemistry'=>'C','botany'=>'B','zoology'=>'Z'];
   $rows = [];
   foreach (syllabus_subjects() as $s) {
     $n = 0;
     foreach ($s['units'] as $u) { foreach ($u[2] as $c) { $n++; $rows[] = ['code'=>$p[$s['slug']].$n, 'name'=>$c[0], 'subject'=>$s['name']]; } }
   }
   echo json_encode($rows);`,
]).toString();
const chapters = JSON.parse(phpDump).filter(
  (c) => !only.length || only.includes(c.code)
);
console.log(`chapters to fetch: ${chapters.length}`);

/* ---- 2. helpers ---- */
function findAll(obj, key, acc = []) {
  if (!obj || typeof obj !== 'object') return acc;
  for (const [k, v] of Object.entries(obj)) {
    if (k === key && v && typeof v === 'object') acc.push(v);
    else if (v && typeof v === 'object') findAll(v, key, acc);
  }
  return acc;
}
const clean = (s) =>
  String(s)
    .replace(/\\u([0-9a-f]{4})/gi, (_, h) => String.fromCharCode(parseInt(h, 16)))
    .replace(/\s+/g, ' ')
    .trim();

function extractVideos(html) {
  const m = html.match(/ytInitialData\s*=\s*(\{.+?\});\s*<\/script>/s);
  if (!m) return [];
  let data;
  try {
    data = JSON.parse(m[1]);
  } catch {
    return [];
  }
  return findAll(data, 'videoRenderer')
    .filter((v) => v?.videoId)
    .map((v) => ({
      video_id: v.videoId,
      title: clean(v.title?.runs?.map((r) => r.text).join('') ?? ''),
      channel: clean(v.ownerText?.runs?.map((r) => r.text).join('') ?? ''),
      duration: clean(v.lengthText?.simpleText ?? ''),
      views: clean(v.viewCountText?.simpleText ?? v.shortViewCountText?.simpleText ?? ''),
      published: clean(v.publishedTimeText?.simpleText ?? ''),
      url: `https://www.youtube.com/watch?v=${v.videoId}`,
    }));
}

async function search(query, tries = 3) {
  const url = 'https://www.youtube.com/results?search_query=' + encodeURIComponent(query);
  for (let i = 0; i < tries; i++) {
    try {
      const res = await fetch(url, {
        headers: {
          'user-agent':
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
          'accept-language': 'en-US,en;q=0.9',
        },
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const html = await res.text();
      const vids = extractVideos(html);
      if (vids.length) return vids;
      throw new Error('no videos parsed');
    } catch (e) {
      if (i === tries - 1) return [];
      await new Promise((r) => setTimeout(r, 700 * (i + 1)));
    }
  }
  return [];
}

/* ---- 3. score & pick ---- */
function score(v, chapterName, kind) {
  const t = (v.title + ' ' + v.channel).toLowerCase();
  const c = chapterName.toLowerCase();
  let s = 0;
  if (t.includes(c.split(',')[0].split(':')[0].trim())) s += 4;
  if (kind === 'one_shot') {
    if (t.includes('one shot') || t.includes('oneshot') || t.includes('one-shot')) s += 5;
    if (t.includes('neet')) s += 2;
  }
  if (kind === 'ncert') {
    if (t.includes('ncert')) s += 5;
    if (t.includes('line by line') || t.includes('lbl')) s += 3;
    if (t.includes('neet')) s += 2;
  }
  if (kind === 'pyq') {
    if (t.includes('pyq') || t.includes('previous year')) s += 5;
    if (t.includes('neet')) s += 2;
  }
  // prefer sensible lecture lengths (15 min - 5 h)
  const d = v.duration || '';
  const mm = d.match(/^(\d+):(\d+)$/) ? 1 : d.match(/^(\d+):(\d+):(\d+)$/) ? 2 : 0;
  if (kind !== 'pyq' && mm === 0) s -= 4;
  if (mm === 1) s -= 1; // very short videos are usually clips
  if (/\|/.test(v.title)) s += 1;
  return s;
}

function durMinutes(d) {
  const p = String(d || '').split(':').map(Number);
  if (p.length === 2) return p[0] + p[1] / 60;
  if (p.length === 3) return p[0] * 60 + p[1] + p[2] / 60;
  return 0;
}

const KINDS = [
  ['one_shot', 'one shot neet'],
  ['ncert', 'ncert line by line neet'],
  ['pyq', 'neet previous year questions discussion'],
];

const out = existsSync(OUT) ? JSON.parse(readFileSync(OUT, 'utf8')) : {};

let done = 0;
async function worker(list) {
  for (const ch of list) {
    const rec = [];
    for (const [kind, suffix] of KINDS) {
      const vids = await search(`${ch.name} ${suffix}`);
      const ranked = vids
        .slice(0, 12)
        .map((v) => ({ v, s: score(v, ch.name, kind) }))
        .sort((a, b) => b.s - a.s);
      let pick = ranked[0];
      if (!pick || pick.s < 3) {
        // fallback: the longest genuine lecture on the chapter
        pick = ranked.find((r) => durMinutes(r.v.duration) >= (kind === 'pyq' ? 10 : 20)) || pick;
      }
      if (pick && (pick.s >= 3 || durMinutes(pick.v.duration) >= (kind === 'pyq' ? 10 : 20))) {
        rec.push({ kind, ...pick.v });
      }
    }
    out[ch.code] = rec;
    done++;
    if (done % 8 === 0) console.log(`  ${done}/${chapters.length} chapters`);
  }
}

const buckets = Array.from({ length: CONC }, () => []);
chapters.forEach((c, i) => buckets[i % CONC].push(c));
await Promise.all(buckets.map(worker));

writeFileSync(OUT, JSON.stringify(out, null, 1));
const total = Object.values(out).reduce((a, b) => a + b.length, 0);
console.log(`\nlectures resolved: ${total} -> ${OUT}`);
const empty = Object.entries(out).filter(([, v]) => v.length === 0).map(([k]) => k);
if (empty.length) console.log('chapters with no good match (seed will use a search link):', empty.join(' '));
