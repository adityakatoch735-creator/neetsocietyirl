<?php
/** Configuration for the generic content manager (portal/admin/manage.php). */
require_once __DIR__ . '/content.php';

function admin_types(): array
{
    $subjectOpts = [];
    foreach (get_subjects(false) as $s) { $subjectOpts[(string) $s['id']] = $s['name']; }
    $unitOpts = [];
    foreach (q_all('SELECT u.id, u.name, s.name sname FROM units u JOIN subjects s ON s.id = u.subject_id ORDER BY s.sort_order, u.sort_order') as $u) {
        $unitOpts[(string) $u['id']] = $u['sname'] . ' → ' . $u['name'];
    }
    $chapOpts = [];
    foreach (q_all('SELECT c.id, c.code, c.name, s.name sname FROM chapters c JOIN subjects s ON s.id = c.subject_id ORDER BY s.sort_order, c.sort_order') as $c) {
        $chapOpts[(string) $c['id']] = $c['sname'] . ' ' . $c['code'] . ' — ' . $c['name'];
    }

    return [
        'cbt' => ['title' => 'CBT Examinations', 'desc' => 'Publish timed examinations and review student attempts and integrity signals.'],
        'subjects' => [
            'table' => 'subjects', 'title' => 'Subjects', 'single' => 'subject', 'icon' => 'layers', 'desc' => 'The roadmap cards on the student home page.',
            'order' => 'sort_order, id',
            'list'  => ['name' => 'Name', 'slug' => 'Slug', 'blurb' => 'Card text', 'sort_order' => 'Order', 'is_active' => 'Live'],
            'fields' => [
                'name' => ['label' => 'Subject name', 'required' => 1, 'pair' => 1, 'max' => 60],
                'slug' => ['label' => 'Slug (url)', 'required' => 1, 'pair' => 1, 'hint' => 'lowercase, e.g. physics', 'max' => 60],
                'icon' => ['label' => 'Icon', 'type' => 'select', 'pair' => 1, 'options' => ['atom' => 'Atom', 'flask' => 'Flask', 'leaf' => 'Leaf', 'dna' => 'DNA', 'heart' => 'Heart', 'book' => 'Book', 'target' => 'Target']],
                'color' => ['label' => 'Colour (hex)', 'pair' => 1, 'placeholder' => '#b91c1c', 'hint' => 'dots, bar, buttons'],
                'tint' => ['label' => 'Tint (hex)', 'pair' => 1, 'placeholder' => '#fdeaea', 'hint' => 'icon background'],
                'exam_tag' => ['label' => 'Exam line', 'pair' => 1, 'placeholder' => '45 questions · 180 marks'],
                'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'pair' => 1, 'default' => 1],
                'is_active' => ['label' => 'Show to students', 'type' => 'checkbox', 'pair' => 1, 'default' => 1],
                'blurb' => ['label' => 'Card blurb', 'type' => 'textarea', 'placeholder' => 'Forces, fields, light and the quantum world.'],
            ],
        ],
        'units' => [
            'table' => 'units', 'title' => 'Units', 'single' => 'unit', 'icon' => 'target', 'desc' => 'Groups of chapters — one dot per unit on the roadmap card.',
            'order' => 'subject_id, sort_order, id',
            'filter' => ['subject_id' => $subjectOpts],
            'list'  => ['name' => 'Unit', 'code' => 'Code', 'sort_order' => 'Order'],
            'count' => ['chapters' => 'unit_id'],
            'fields' => [
                'subject_id' => ['label' => 'Subject', 'type' => 'select', 'required' => 1, 'options' => $subjectOpts, 'pair' => 1],
                'code' => ['label' => 'Unit code', 'pair' => 1, 'placeholder' => 'ME-01', 'max' => 24],
                'name' => ['label' => 'Unit name', 'required' => 1, 'max' => 160],
                'sort_order' => ['label' => 'Sort order', 'type' => 'int', 'pair' => 1, 'default' => 1],
            ],
        ],
        'chapters' => [
            'table' => 'chapters', 'title' => 'Chapters', 'single' => 'chapter', 'icon' => 'book', 'desc' => 'The unit of progress. Weightage drives the "do this next" list.',
            'order' => 'subject_id, sort_order, id',
            'filter' => ['subject_id' => $subjectOpts, 'unit_id' => $unitOpts],
            'list'  => ['code' => 'Code', 'name' => 'Chapter', 'weightage' => 'Weight %', 'difficulty' => 'Level', 'is_premium' => 'Locked'],
            'count' => ['lectures' => 'chapter_id', 'questions' => 'chapter_id'],
            'fields' => [
                'subject_id' => ['label' => 'Subject', 'type' => 'select', 'required' => 1, 'options' => $subjectOpts, 'pair' => 1],
                'unit_id' => ['label' => 'Unit', 'type' => 'select', 'required' => 1, 'options' => $unitOpts, 'pair' => 1],
                'code' => ['label' => 'Code', 'required' => 1, 'pair' => 1, 'placeholder' => 'P4', 'max' => 24],
                'sort_order' => ['label' => 'Order in unit', 'type' => 'int', 'pair' => 1, 'default' => 1],
                'name' => ['label' => 'Chapter name', 'required' => 1, 'max' => 180],
                'summary' => ['label' => 'One-line summary', 'type' => 'textarea', 'placeholder' => 'What the chapter contains.'],
                'weightage' => ['label' => 'Weightage % (of subject)', 'type' => 'float', 'pair' => 1, 'default' => 2],
                'difficulty' => ['label' => 'Difficulty', 'type' => 'select', 'pair' => 1, 'options' => ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'], 'default' => 'medium'],
                'ncert_pages' => ['label' => 'NCERT chapter / pages', 'pair' => 1, 'placeholder' => '6', 'max' => 40],
                'est_minutes' => ['label' => 'Ideal time (min)', 'type' => 'int', 'pair' => 1, 'default' => 60],
                'is_premium' => ['label' => 'Mark as premium (locked)', 'type' => 'checkbox', 'default' => 0],
            ],
        ],
        'lectures' => [
            'table' => 'lectures', 'title' => 'Lectures', 'single' => 'lecture', 'icon' => 'play', 'desc' => 'Videos shown inside the chapter sheet.',
            'order' => 'chapter_id, sort_order, id',
            'filter' => ['chapter_id' => $chapOpts],
            'list'  => ['title' => 'Title', 'type' => 'Type', 'provider' => 'Channel', 'duration' => 'Length', 'is_premium' => 'Locked'],
            'fields' => [
                'chapter_id' => ['label' => 'Chapter', 'type' => 'select', 'required' => 1, 'options' => $chapOpts, 'pair' => 1],
                'sort_order' => ['label' => 'Order', 'type' => 'int', 'pair' => 1, 'default' => 1],
                'title' => ['label' => 'Lecture title', 'required' => 1, 'max' => 180],
                'url' => ['label' => 'Video URL', 'type' => 'url', 'required' => 1, 'hint' => 'Paste any YouTube watch link — the thumbnail is read from it automatically.'],
                'provider' => ['label' => 'Channel / teacher', 'pair' => 1, 'placeholder' => 'Competition Wallah', 'max' => 80],
                'duration' => ['label' => 'Length', 'pair' => 1, 'placeholder' => '4:12:33', 'max' => 24],
                'type' => ['label' => 'Kind', 'type' => 'select', 'pair' => 1, 'options' => ['one_shot' => 'One shot', 'ncert' => 'NCERT line by line', 'pyq' => 'PYQ marathon', 'concept' => 'Concept intro', 'lecture' => 'Lecture'], 'default' => 'lecture'],
                'is_premium' => ['label' => 'Mark as premium', 'type' => 'checkbox', 'default' => 0],
            ],
        ],
        'notes' => [
            'table' => 'notes', 'title' => 'Short notes', 'single' => 'note', 'icon' => 'doc', 'desc' => 'Written notes and PDF links per chapter.',
            'order' => 'chapter_id, sort_order, id',
            'filter' => ['chapter_id' => $chapOpts],
            'list'  => ['title' => 'Title', 'kind' => 'Kind', 'url' => 'Link'],
            'fields' => [
                'chapter_id' => ['label' => 'Chapter', 'type' => 'select', 'required' => 1, 'options' => $chapOpts, 'pair' => 1],
                'kind' => ['label' => 'Kind', 'type' => 'select', 'pair' => 1, 'options' => ['short' => 'Short notes', 'formula' => 'Formula sheet', 'pyq' => 'PYQ sheet', 'revision' => 'Revision'], 'default' => 'short'],
                'title' => ['label' => 'Title', 'required' => 1, 'max' => 180],
                'url' => ['label' => 'PDF / page link (optional)', 'type' => 'url', 'hint' => 'Upload the file to assets/uploads/ and link it here.'],
                'body' => ['label' => 'Note text', 'type' => 'textarea', 'placeholder' => 'Write the notes here. Line breaks are preserved.'],
                'is_premium' => ['label' => 'Mark as premium', 'type' => 'checkbox', 'default' => 0],
            ],
        ],
        'questions' => [
            'table' => 'questions', 'title' => 'Practice questions', 'single' => 'question', 'icon' => 'target', 'desc' => 'The MCQ bank. Chapters with questions get a practice set.',
            'order' => 'chapter_id, id',
            'filter' => ['chapter_id' => $chapOpts],
            'list'  => ['question' => 'Question', 'correct_option' => 'Key', 'pyq_year' => 'Source', 'difficulty' => 'Difficulty', 'importance' => 'Importance', 'verification_status' => 'Answer check', 'is_active' => 'Live'],
            'fields' => [
                'chapter_id' => ['label' => 'Chapter', 'type' => 'select', 'required' => 1, 'options' => $chapOpts, 'pair' => 1],
                'difficulty' => ['label' => 'Difficulty', 'type' => 'select', 'pair' => 1, 'options' => ['Easy' => 'Easy', 'Intermediate' => 'Intermediate', 'Difficult' => 'Difficult'], 'default' => 'Intermediate'],
                'importance' => ['label' => 'Importance', 'type' => 'select', 'pair' => 1, 'options' => ['Standard' => 'Standard', 'Medium' => 'Medium', 'High' => 'High'], 'default' => 'Standard'],
                'verification_status' => ['label' => 'Answer verification', 'type' => 'select', 'pair' => 1, 'options' => ['Unverified' => 'Unverified', 'Cross-checked' => 'Cross-checked', 'Official key' => 'Official key'], 'default' => 'Unverified'],
                'source_url' => ['label' => 'Original source URL', 'type' => 'url', 'hint' => 'Link to the official paper or answer-key page where available.'],
                'question' => ['label' => 'Question', 'type' => 'textarea', 'required' => 1],
                'option_a' => ['label' => 'Option A', 'required' => 1, 'pair' => 'o1', 'max' => 400],
                'option_b' => ['label' => 'Option B', 'required' => 1, 'pair' => 'o1', 'max' => 400],
                'option_c' => ['label' => 'Option C', 'required' => 1, 'pair' => 'o2', 'max' => 400],
                'option_d' => ['label' => 'Option D', 'required' => 1, 'pair' => 'o2', 'max' => 400],
                'correct_option' => ['label' => 'Correct answer', 'type' => 'select', 'pair' => 1, 'options' => [0 => 'A', 1 => 'B', 2 => 'C', 3 => 'D'], 'default' => 0],
                'pyq_year' => ['label' => 'Source / year', 'pair' => 1, 'placeholder' => 'NEET 2019', 'max' => 12],
                'explanation' => ['label' => 'Explanation (shown after submit)', 'type' => 'textarea'],
                'is_active' => ['label' => 'Use this question', 'type' => 'checkbox', 'default' => 1],
            ],
        ],
        'announcements' => [
            'table' => 'announcements', 'title' => 'Announcements', 'single' => 'announcement', 'icon' => 'flag', 'desc' => 'Banner cards on the student roadmap.',
            'order' => 'created_at DESC, id DESC',
            'list'  => ['title' => 'Title', 'kind' => 'Kind', 'is_public' => 'Live', 'created_at' => 'Posted'],
            'fields' => [
                'title' => ['label' => 'Title', 'required' => 1, 'max' => 160],
                'kind' => ['label' => 'Kind', 'type' => 'select', 'pair' => 1, 'options' => ['tip' => 'Tip (bulb)', 'win' => 'Milestone (flag)', 'warn' => 'Warning (lock)'], 'default' => 'tip', 'pair' => 'x'],
                'is_public' => ['label' => 'Show to students', 'type' => 'checkbox', 'default' => 1],
                'body' => ['label' => 'Message', 'type' => 'textarea', 'required' => 1],
            ],
        ],
        'guardian' => ['title' => 'AI Website Guardian', 'desc' => 'Read-only checks for chapter coverage and resource-link quality.'],
    ];
}
