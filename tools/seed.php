<?php
/**
 * Seeds subjects / units / chapters / lectures / notes / settings / announcements
 * from includes/seed-syllabus.php. Idempotent: re-running updates counts and skips
 * anything that already exists, so it never wipes your admin edits.
 *
 * CLI:  php tools/seed.php            (dry summary + insert)
 *       php tools/seed.php --recount  (just renumber codes)
 */
require_once __DIR__ . '/../includes/content.php';
require_once __DIR__ . '/../includes/seed-syllabus.php';

/**
 * @param bool $dry     just count, write nothing
 * @param array $out    receives log lines (by reference)
 */
function seed_syllabus(bool $dry = false, array &$out = []): array
{
$DRY = $dry;
$RECOUNT = false;

$prefix = ['physics' => 'P', 'chemistry' => 'C', 'botany' => 'B', 'zoology' => 'Z'];
$stats = ['subjects' => 0, 'units' => 0, 'chapters' => 0, 'lectures' => 0, 'notes' => 0];

/* ---- youtube lookup produced by tools/fetch-lectures.mjs ---- */
$vids = [];
$vidFile = dirname(__DIR__) . '/tools/lectures.json';
if (is_file($vidFile)) {
    $vids = json_decode((string) file_get_contents($vidFile), true) ?: [];
}

function pick_lecture(array $vids, string $code, string $kind): ?array
{
    foreach ($vids[$code] ?? [] as $v) {
        if (($v['kind'] ?? '') === $kind) {
            return $v;
        }
    }
    return null;
}

foreach (syllabus_subjects() as $i => $subj) {
    $slug = $subj['slug'];
    $row = q_one('SELECT * FROM subjects WHERE slug = ?', [$slug]);
    if (!$row) {
        $sid = $DRY ? 0 : db_insert('subjects', [
            'name' => $subj['name'], 'slug' => $slug, 'icon' => $subj['icon'],
            'blurb' => $subj['blurb'], 'color' => $subj['color'], 'tint' => $subj['tint'],
            'exam_tag' => $subj['exam_tag'], 'sort_order' => $i + 1, 'is_active' => 1,
        ]);
        $stats['subjects']++;
    } else {
        $sid = (int) $row['id'];
        if (!$DRY) {
            db_update('subjects', $sid, [
                'name' => $subj['name'], 'blurb' => $subj['blurb'], 'color' => $subj['color'],
                'tint' => $subj['tint'], 'exam_tag' => $subj['exam_tag'], 'icon' => $subj['icon'],
            ]);
        }
    }
    $out[] = "{$subj['name']} (subject #{$sid})";

    $cnum = 0;
    // relative weightage is normalised so the subject totals exactly 100%
    $wSum = 0.0;
    foreach ($subj['units'] as $u) { foreach ($u[2] as $c) { $wSum += (float) $c[2]; } }
    foreach ($subj['units'] as $ui => [$unitName, $unitCode, $chapters]) {
        $urow = q_one('SELECT * FROM units WHERE subject_id = ? AND name = ?', [$sid, $unitName]);
        if (!$urow) {
            $uid = $DRY ? 0 : db_insert('units', [
                'subject_id' => $sid, 'name' => $unitName, 'short_name' => $unitName,
                'code' => $unitCode, 'sort_order' => $ui + 1,
            ]);
            $stats['units']++;
        } else {
            $uid = (int) $urow['id'];
            if (!$DRY) {
                db_update('units', $uid, ['code' => $unitCode, 'sort_order' => $ui + 1]);
            }
        }
        $out[] = "   unit: {$unitName} — " . count($chapters) . " chapters";

        foreach ($chapters as $ci => [$cname, $csum, $wRaw, $diff, $pages]) {
            $w = $wSum > 0 ? round($wRaw / $wSum * 100, 1) : 0;
            $cnum++;
            $code = $prefix[$slug] . $cnum;
            $exists = q_one('SELECT * FROM chapters WHERE code = ?', [$code]);
            if ($exists && !$RECOUNT) {
                if (!$DRY) {
                    db_update('chapters', (int) $exists['id'], [
                        'name' => $cname, 'summary' => $csum, 'weightage' => $w,
                        'difficulty' => $diff, 'ncert_pages' => $pages, 'unit_id' => $uid,
                        'subject_id' => $sid, 'sort_order' => $cnum,
                    ]);
                }
                $cid = (int) $exists['id'];
            } elseif (!$DRY) {
                $cid = db_insert('chapters', [
                    'unit_id' => $uid, 'subject_id' => $sid, 'code' => $code, 'name' => $cname,
                    'summary' => $csum, 'weightage' => $w, 'difficulty' => $diff,
                    'ncert_pages' => $pages, 'is_premium' => 0,
                    'est_minutes' => (int) round(35 + $w * 6), 'sort_order' => $cnum,
                ]);
                $stats['chapters']++;
            } else {
                $cid = 0;
                $stats['chapters']++;
            }

            /* lectures ------------------------------------------------ */
            $types = [
                ['one_shot', 'One Shot Lecture', 'one shot neet', 1],
                ['ncert',    'NCERT Line by Line', 'ncert line by line neet', 2],
                ['pyq',      'PYQ Marathon', 'neet previous year questions discussion', 3],
            ];
            foreach ($types as $t) {
                [$key, $label, $suffix, $order] = $t;
                $found = pick_lecture($vids, $code, $key);
                $title = $found['title'] ?? ($cname . ' — ' . $label);
                $url   = $found['url'] ?? ('https://www.youtube.com/results?search_query=' . rawurlencode($cname . ' ' . $suffix));
                $vid   = $found['video_id'] ?? '';
                $prov  = $found['channel'] ?? 'YouTube · best match';
                $dur   = $found['duration'] ?? '';
                $lrow = q_one('SELECT * FROM lectures WHERE chapter_id = ? AND type = ?', [$cid, $key]);
                if (!$lrow && !$DRY) {
                    db_insert('lectures', [
                        'chapter_id' => $cid, 'title' => mb_substr($title, 0, 175), 'type' => $key,
                        'provider' => mb_substr($prov, 0, 78), 'url' => $url, 'video_id' => $vid,
                        'duration' => $dur, 'is_premium' => 0, 'sort_order' => $order,
                    ]);
                    $stats['lectures']++;
                } elseif ($lrow && !$DRY) {
                    db_update('lectures', (int) $lrow['id'], [
                        'title' => mb_substr($title, 0, 175), 'url' => $url, 'video_id' => $vid,
                        'provider' => mb_substr($prov, 0, 78), 'duration' => $dur,
                    ]);
                }
            }

            /* notes --------------------------------------------------- */
            $nrow = q_one('SELECT * FROM notes WHERE chapter_id = ? AND kind = ?', [$cid, 'short']);
            if (!$nrow && !$DRY) {
                db_insert('notes', [
                    'chapter_id' => $cid, 'title' => 'Short notes — ' . $cname, 'kind' => 'short',
                    'body' => chapter_note_stub($cname, $csum), 'url' => '', 'is_premium' => 0, 'sort_order' => 1,
                ]);
                $stats['notes']++;
            }
        }
    }
    $out[] = "   = " . $cnum . " chapters";
}

/* settings + announcements ------------------------------------------ */
if (!$DRY) {
    $defaults = [
        'hero_title'   => "Start your journey\nto become a Doctor",
        'hero_sub'     => 'Pick a subject and clear it chapter by chapter. Every chapter you finish moves the whole NEET syllabus forward.',
        'landing_h1'   => "NEET is the\nsimplest exam.",
        'landing_sub'  => 'A complete, free roadmap system for NEET aspirants — chapter-wise one-shots, short notes and PYQ practice.',
        'price_tag'    => 'FREE FOREVER',
        'cta_note'     => 'No fees. No upsell. Just the syllabus, finished.',
        'batch_label'  => 'NEET 2027 · Free Batch',
    ];
    foreach ($defaults as $k => $v) {
        if (!q_one('SELECT key_name FROM settings WHERE key_name = ?', [$k])) {
            db_insert('settings', ['key_name' => $k, 'value' => $v]);
        }
    }
    if (!q_one('SELECT id FROM announcements LIMIT 1')) {
        db_insert('announcements', [
            'title' => 'Every lecture on this portal is free',
            'body'  => 'We removed the paywall. Chapter-wise one-shots, short notes and PYQ practice sets are open to every student. Start with Biology if your 11th is weak — it is 50% of the paper and the most scoring half.',
            'kind'  => 'win', 'is_public' => 1, 'created_at' => now(),
        ]);
        db_insert('announcements', [
            'title' => 'Order that works for most toppers',
            'body'  => 'Biology NCERT first (it carries 360 marks), then Chemistry organic + physical, then Physics high-weightage chapters. Do not start Physics with Rotational Motion.',
            'kind'  => 'tip', 'is_public' => 1, 'created_at' => now(),
        ]);
    }
}

$out[] = 'seeded ' . json_encode($stats);
$out[] = 'chapters total: ' . ($DRY ? 'n/a' : (string) (int) q_val('SELECT COUNT(*) FROM chapters'));
return $stats;
}

/* ---- CLI ---- */
if (PHP_SAPI === 'cli') {
    if (!table_exists('chapters')) {
        foreach (install_schema() as $l) { echo $l, "\n"; }
    }
    $log = [];
    $stats = seed_syllabus(in_array('--dry', $argv, true), $log);
    foreach ($log as $l) {
        echo $l, "\n";
    }
    echo json_encode($stats), "\n";
}
