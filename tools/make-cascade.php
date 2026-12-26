<?php
/** Scratch content tree used only by the smoke suite's cascade test. */
require __DIR__ . '/../includes/bootstrap.php';
$sid = (int) q_val("SELECT id FROM subjects WHERE slug = 'casc-smoke'");
if (!$sid) {
    $sid = db_insert('subjects', ['name' => 'Cascade Smoke', 'slug' => 'casc-smoke', 'blurb' => 'x',
        'icon' => 'book', 'color' => '#000', 'tint' => '#eee', 'exam_tag' => '', 'sort_order' => 97, 'is_active' => 1]);
}
$uid = db_insert('units', ['subject_id' => $sid, 'name' => 'Cascade Unit', 'short_name' => 'CU', 'code' => 'CSMU', 'sort_order' => 1]);
$cid = db_insert('chapters', ['subject_id' => $sid, 'unit_id' => $uid, 'code' => 'CSMC', 'name' => 'Cascade Chapter',
    'summary' => 'x', 'weightage' => 10, 'difficulty' => 'easy', 'ncert_pages' => '1', 'est_minutes' => 10, 'is_premium' => 0, 'sort_order' => 1]);
db_insert('lectures', ['chapter_id' => $cid, 'title' => 'Cascade Lecture', 'type' => 'lecture', 'provider' => 'p',
    'url' => 'https://example.com', 'video_id' => '', 'duration' => '1:00', 'is_premium' => 0, 'sort_order' => 1]);
db_insert('notes', ['chapter_id' => $cid, 'title' => 'Cascade Note', 'kind' => 'short', 'body' => 'x', 'url' => '', 'is_premium' => 0, 'sort_order' => 1]);
db_insert('questions', ['chapter_id' => $cid, 'subject_id' => $sid, 'question' => 'Cascade question?', 'option_a' => 'a',
    'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd', 'correct_option' => 1, 'explanation' => '', 'pyq_year' => '',
    'pyq_code' => '', 'difficulty' => 'easy', 'is_active' => 1, 'created_at' => now()]);
echo "made subject=$sid unit=$uid chapter=$cid\n";
