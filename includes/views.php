<?php
/** Small view fragments shared by roadmap / subject / dashboard. */
require_once __DIR__ . '/icons.php';

/** The 6-dot unit indicator used on the roadmap cards. */
function unit_dots(array $units, array $doneMap, string $color): string
{
    $html = '<div class="dots" style="--c:' . e($color) . '">';
    foreach ($units as $i => $u) {
        $uid = (int) $u['id'];
        $st = $doneMap[$uid] ?? ['total' => 1, 'done' => 0];
        $cls = $st['done'] >= $st['total'] && $st['total'] > 0 ? 'done' : ($st['done'] > 0 ? 'half' : '');
        if ($i) {
            $html .= '<span class="seg ' . ($cls === 'done' ? 'done' : '') . '"></span>';
        }
        $html .= '<span class="d ' . $cls . '" title="' . e($u['name']) . ' — ' . (int) $st['done'] . '/' . (int) $st['total'] . ' done"></span>';
        if ($i === count($units) - 1) {
            $html .= '<span class="seg ' . ($cls === 'done' ? 'done' : '') . '"></span>';
        }
    }
    return $html . '</div>';
}

function roadmap_card(array $s, array $doneMap, array $map): string
{
    $units = q_all('SELECT * FROM units WHERE subject_id = ? ORDER BY sort_order, id', [$s['id']]);
    $chs = (int) q_val('SELECT COUNT(*) FROM chapters WHERE subject_id = ?', [$s['id']], 0);
    $done = 0;
    foreach ($doneMap as $m) { $done += $m['done']; }
    $pct = $chs ? (int) round($done / $chs * 100) : 0;
    $next = null;
    foreach (q_all('SELECT id FROM chapters WHERE subject_id = ? ORDER BY sort_order', [$s['id']]) as $r) {
        $p = $map[(int) $r['id']] ?? null;
        if (!$p || $p['status'] !== 'done') { $next = (int) $r['id']; break; }
    }
    $verb = $done ? 'Continue' : 'Start';
    $blurb = $s['blurb'] ?: (count($units) . ' units of NEET ' . $s['name']);

    return '<article class="road-card lx-glass lx-raise" style="--c:' . e($s['color']) . '" data-subject-card="' . (int) $s['id'] . '">'
         . '<span class="pill pill-free free-flag">FREE</span>'
         . '<div class="icon-tile" style="background:' . e($s['tint']) . ';color:' . e($s['color']) . '">' . icon($s['icon'], 32) . '</div>'
         . '<h3>' . e($s['name']) . ' Roadmap</h3>'
         . '<p class="blurb">' . e($blurb) . '</p>'
         . unit_dots($units, $doneMap, $s['color'])
         . '<div class="road-meta"><span class="done-label">' . $done . ' of ' . $chs . ' chapters done</span>'
         . '<b class="pct-label">' . $pct . '%</b></div>'
         . '<div class="bar"><i style="width:' . $pct . '%"></i></div>'
         . '<div class="row">'
         . '<a class="btn btn-blue" href="' . e(url('portal/subject.php?slug=' . $s['slug'])) . '">' . $verb . ' ' . e($s['name']) . ' ' . icon('arrow', 18) . '</a>'
         . ($next ? '<button class="mini-link" data-open-chapter="' . $next . '">Open next chapter</button>' : '<span class="pill pill-green">' . icon('check', 14) . ' Complete</span>')
         . '</div>'
         . '<div class="tiny muted mt-s">' . e($s['exam_tag']) . ' · ' . count($units) . ' units · ' . $chs . ' chapters</div>'
         . '</article>';
}

function chapter_row(array $c, ?array $p): string
{
    $status = $p['status'] ?? 'not_started';
    $dot = $status === 'done'
        ? '<span class="status-dot done">' . icon('check', 15) . '</span>'
        : ($status === 'in_progress'
            ? '<span class="status-dot progress">' . icon('play', 13) . '</span>'
            : '<span class="status-dot"></span>');
    $meta = [];
    if (!empty($c['weightage'])) { $meta[] = round((float) $c['weightage'], 1) . '% weight'; }
    if (!empty($p['attempts'])) { $meta[] = (int) $p['best_score_pct'] . '% best in practice'; }
    $diff = $c['difficulty'] ?? 'medium';
    $diffPill = $diff === 'hard' ? 'pill-red' : ($diff === 'easy' ? 'pill-green' : 'pill-grey');

    return '<button class="chap-row" data-open-chapter="' . (int) $c['id'] . '">'
         . $dot
         . '<span class="code">' . e($c['code']) . '</span>'
         . '<span class="nm"><b>' . e($c['name']) . '</b><span>' . e($c['summary'] ?: 'NCERT chapter for NEET') . '</span></span>'
         . ($meta ? '<span class="weight-tag">' . e(implode(' · ', $meta)) . '</span>' : '')
         . '<span class="pill ' . $diffPill . '">' . e(strtoupper(substr($diff, 0, 4))) . '</span>'
         . '</button>';
}

function announcement_block(array $rows): string
{
    if (!$rows) { return ''; }
    $html = '';
    foreach ($rows as $a) {
        $ic = $a['kind'] === 'warn' ? 'lock' : ($a['kind'] === 'win' ? 'flag' : 'bulb');
        $html .= '<div class="ann"><span class="a-ic">' . icon($ic, 20) . '</span><div><b>' . e($a['title']) . '</b>'
               . '<p>' . nl2br(e($a['body'])) . '</p></div></div>';
    }
    return $html;
}
