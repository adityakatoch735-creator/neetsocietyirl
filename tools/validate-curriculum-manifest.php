<?php
declare(strict_types=1);

/**
 * Read-only validator for the source-controlled NEET curriculum manifest.
 * It does not connect to a database and cannot change production data.
 *
 * Usage: php tools/validate-curriculum-manifest.php
 */

$root = dirname(__DIR__);
$path = $root . '/content/curriculum/neet-ug-2027-manifest.json';

if (!is_file($path)) {
    fwrite(STDERR, "ERROR: curriculum manifest not found: {$path}\n");
    exit(2);
}

$raw = file_get_contents($path);
$data = json_decode($raw === false ? '' : $raw, true);

if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
    fwrite(STDERR, "ERROR: invalid JSON: " . json_last_error_msg() . "\n");
    exit(2);
}

$errors = [];
$requiredTop = ['schema_version', 'syllabus_version', 'status', 'researched_on', 'authority', 'sources', 'app_subjects', 'official_units'];
foreach ($requiredTop as $key) {
    if (!array_key_exists($key, $data)) {
        $errors[] = "Missing top-level field: {$key}";
    }
}

$allowedAppSubjects = ['physics', 'chemistry', 'botany', 'zoology'];
$seenKeys = [];
$seenOfficialUnits = [];
$counts = ['Physics' => 0, 'Chemistry' => 0, 'Biology' => 0];

foreach (($data['official_units'] ?? []) as $index => $unit) {
    $label = 'official_units[' . $index . ']';
    if (!is_array($unit)) {
        $errors[] = "{$label} must be an object";
        continue;
    }

    foreach (['key', 'official_subject', 'official_unit_number', 'official_unit_name', 'app_subjects'] as $field) {
        if (!array_key_exists($field, $unit)) {
            $errors[] = "{$label} missing {$field}";
        }
    }

    $key = (string) ($unit['key'] ?? '');
    $subject = (string) ($unit['official_subject'] ?? '');
    $number = (int) ($unit['official_unit_number'] ?? 0);
    $name = trim((string) ($unit['official_unit_name'] ?? ''));

    if ($key === '' || isset($seenKeys[$key])) {
        $errors[] = "{$label} has an empty or duplicate key: {$key}";
    }
    $seenKeys[$key] = true;

    if (!isset($counts[$subject])) {
        $errors[] = "{$label} has unknown official subject: {$subject}";
    } else {
        $identity = $subject . ':' . $number;
        if ($number < 1 || isset($seenOfficialUnits[$identity])) {
            $errors[] = "{$label} has invalid or duplicate official unit number: {$identity}";
        }
        $seenOfficialUnits[$identity] = true;
        $counts[$subject]++;
    }

    if ($name === '') {
        $errors[] = "{$label} has an empty official unit name";
    }

    $appSubjects = $unit['app_subjects'] ?? null;
    if (!is_array($appSubjects) || $appSubjects === []) {
        $errors[] = "{$label} app_subjects must be a non-empty array";
    } else {
        foreach ($appSubjects as $appSubject) {
            if (!in_array($appSubject, $allowedAppSubjects, true)) {
                $errors[] = "{$label} contains unsupported app subject: " . (string) $appSubject;
            }
        }
    }

    if ($subject === 'Physics' && $appSubjects !== ['physics']) {
        $errors[] = "{$label} Physics must map only to app subject physics";
    }
    if ($subject === 'Chemistry' && $appSubjects !== ['chemistry']) {
        $errors[] = "{$label} Chemistry must map only to app subject chemistry";
    }
    if ($subject === 'Biology' && is_array($appSubjects)) {
        foreach ($appSubjects as $appSubject) {
            if (!in_array($appSubject, ['botany', 'zoology'], true)) {
                $errors[] = "{$label} Biology may map only to botany/zoology";
            }
        }
    }
}

$seenAppChapterKeys = [];
$appChapterCounts = ['physics' => 0, 'chemistry' => 0, 'botany' => 0, 'zoology' => 0];
foreach (($data['official_units'] ?? []) as $unitIndex => $unit) {
    $chapters = $unit['app_chapters'] ?? [];
    if (!is_array($chapters)) { $errors[] = 'official_units[' . $unitIndex . '] app_chapters must be an array'; continue; }
    foreach ($chapters as $chapterIndex => $chapter) {
        $label = 'official_units[' . $unitIndex . '].app_chapters[' . $chapterIndex . ']';
        if (!is_array($chapter)) { $errors[] = $label . ' must be an object'; continue; }
        $chapterKey = (string) ($chapter['key'] ?? '');
        if ($chapterKey === '' || isset($seenAppChapterKeys[$chapterKey])) { $errors[] = $label . ' has an empty or duplicate key: ' . $chapterKey; }
        $seenAppChapterKeys[$chapterKey] = true;
        if (trim((string) ($chapter['name'] ?? '')) === '') { $errors[] = $label . ' has an empty name'; }
        $owners = $chapter['app_subjects'] ?? null;
        if (!is_array($owners) || $owners === []) { $errors[] = $label . ' app_subjects must be a non-empty array'; }
        else { foreach ($owners as $owner) { if (!isset($appChapterCounts[$owner])) { $errors[] = $label . ' has unsupported app subject: ' . (string) $owner; } else { $appChapterCounts[$owner]++; } } }
        $topics = $chapter['topics'] ?? null;
        if (!is_array($topics) || $topics === []) { $errors[] = $label . ' topics must be a non-empty array'; }
    }
}
$expected = ['Physics' => 20, 'Chemistry' => 20, 'Biology' => 10];
foreach ($expected as $subject => $count) {
    if (($counts[$subject] ?? 0) !== $count) {
        $errors[] = "{$subject} expected {$count} official units; found " . ($counts[$subject] ?? 0);
    }
}

if (($data['status'] ?? '') !== 'provisional_not_official_for_2027') {
    $errors[] = 'Manifest must remain explicitly provisional until an official 2027 notice is verified';
}

if ($errors !== []) {
    fwrite(STDERR, "Curriculum manifest validation FAILED:\n - " . implode("\n - ", $errors) . "\n");
    exit(1);
}

echo "Curriculum manifest validation PASSED\n";
echo "Physics: {$counts['Physics']} units\n";
echo "Chemistry: {$counts['Chemistry']} units\n";
echo "Biology: {$counts['Biology']} units (mapped to Botany/Zoology in app)\n";
echo "Total official units: " . array_sum($counts) . "\n";
echo "App chapters by view: " . json_encode($appChapterCounts) . "\n";
echo "Read-only check; no database connection or writes performed.\n";
