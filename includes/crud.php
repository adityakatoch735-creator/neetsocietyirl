<?php
/** Tiny generic CRUD used by the admin screens: define fields once, get insert/update/delete + validation. */
require_once __DIR__ . '/helpers.php';

/**
 * @param string $actionLabel used in the flash message
 * @param array  $fields [name => ['type'=>'text|textarea|number|select|checkbox|url','label'=>..,'required'=>..,'options'=>[..],'default'=>..,'width'=>..]]
 */
function crud_apply(string $table, array $fields, array $post, ?int $id, string $back): array
{
    $data = [];
    $errors = [];
    foreach ($fields as $name => $f) {
        $type = $f['type'] ?? 'text';
        if ($type === 'checkbox') {
            $data[$name] = empty($post[$name]) ? 0 : 1;
            continue;
        }
        if (!array_key_exists($name, $post)) {
            if (!empty($f['required']) && $id === null) { $errors[] = $f['label'] . ' is required'; }
            continue;
        }
        $v = is_array($post[$name]) ? implode(', ', $post[$name]) : trim((string) $post[$name]);
        if (!empty($f['required']) && $v === '') {
            $errors[] = $f['label'] . ' is required';
            continue;
        }
        switch ($type) {
            case 'number':
            case 'int':
                $data[$name] = is_numeric($v) ? $v : ($f['default'] ?? 0);
                break;
            case 'float':
                $data[$name] = is_numeric($v) ? round((float) $v, 2) : 0;
                break;
            case 'url':
                if ($v !== '' && !preg_match('#^https?://#i', $v) && !preg_match('#^mailto:#i', $v)) {
                    $errors[] = $f['label'] . ' must start with http:// or https://';
                }
                $data[$name] = $v;
                break;
            case 'select':
                if (!empty($f['options']) && !array_key_exists($v, $f['options']) && $v !== '') {
                    $errors[] = $f['label'] . ': invalid option';
                }
                $data[$name] = $v;
                break;
            default:
                $data[$name] = $v;
        }
        if (isset($f['max'])) {
            $data[$name] = mb_substr((string) $data[$name], 0, (int) $f['max']);
        }
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors, 'id' => $id];
    }
    if (in_array('updated_at', array_keys(schema_tables()[$table]['columns'] ?? []), true)) {
        $data['updated_at'] = now();
    }
    $uniq = schema_tables()[$table]['unique'] ?? [];
    try {
        if ($id) {
            db_update($table, $id, $data);
            return ['ok' => true, 'msg' => 'Saved.', 'id' => $id];
        }
        if (in_array('created_at', array_keys(schema_tables()[$table]['columns'] ?? []), true)) {
            $data['created_at'] = now();
        }
        $new = db_insert($table, $data);
        return ['ok' => true, 'msg' => 'Created.', 'id' => $new];
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '23000') {
            $cols = [];
            foreach ($uniq as $u) { foreach ((array) $u as $c) { if (isset($data[$c])) { $cols[] = $c; } } }
            $label = $cols ? implode(', ', $cols) : 'a field';
            return ['ok' => false, 'errors' => ['Another entry already uses this value for: ' . $label . '. Codes, slugs and emails must be unique.'], 'id' => $id];
        }
        throw $e;
    }
}

/** Render a form body from a field spec. */
function crud_form_fields(array $fields, array $row = []): string
{
    $html = '';
    $wide = [];
    $pairs = [];
    foreach ($fields as $name => $f) {
        $val = $row[$name] ?? ($f['default'] ?? '');
        $type = $f['type'] ?? 'text';
        $req = !empty($f['required']) ? ' required' : '';
        $ph = isset($f['placeholder']) ? ' placeholder="' . e($f['placeholder']) . '"' : '';
        $one = '<div>';
        if ($type === 'textarea') {
            $one = '<div style="grid-column:1/-1">';
            $inner = '<textarea class="field" name="' . e($name) . '"' . $req . $ph . '>' . e($val) . '</textarea>';
        } elseif ($type === 'select') {
            $inner = '<select class="field" name="' . e($name) . '"' . ($f['autosubmit'] ?? false ? ' data-autosubmit' : '') . '>';
            foreach ($f['options'] as $k => $l) {
                $sel = ((string) $val === (string) $k) ? ' selected' : '';
                $inner .= '<option value="' . e($k) . '"' . $sel . '>' . e($l) . '</option>';
            }
            $inner .= '</select>';
        } elseif ($type === 'checkbox') {
            $inner = '<label style="display:flex;gap:10px;align-items:center;text-transform:none;letter-spacing:0;font-size:15px;font-weight:600;color:var(--ink)">'
                   . '<input type="checkbox" name="' . e($name) . '" value="1" ' . ($val ? 'checked' : '') . '> ' . e($f['label']) . '</label>';
            $one .= $inner . '</div>';
            if (isset($f['pair'])) { $pairs[$f['pair']][] = $one; } else { $wide[] = $one; }
            continue;
        } else {
            $t = $type === 'number' || $type === 'int' ? 'number' : ($type === 'float' ? 'number' : ($type === 'url' ? 'url' : 'text'));
            $step = $type === 'float' ? ' step="0.1"' : '';
            $inner = '<input class="field" type="' . $t . '"' . $step . ' name="' . e($name) . '" value="' . e($val) . '"' . $req . $ph . '>';
        }
        $one .= '<label>' . e($f['label']) . $inner . '</label>'
              . (isset($f['hint']) ? '<div class="tiny muted">' . e($f['hint']) . '</div>' : '') . '</div>';
        if (isset($f['pair'])) { $pairs[$f['pair']][] = $one; } else { $wide[] = $one; }
    }
    $body = implode('', $wide);
    foreach ($pairs as $grp => $items) {
        $body .= '<div class="form-2">' . implode('', $items) . '</div>';
    }
    return $body;
}

/**
 * Child tables for the content tree. Key = parent table, value = list of
 * [child table, foreign key column]. Deleting a subject must not leave
 * orphan units/chapters/lectures behind.
 */
function cascade_map(): array
{
    return [
        'subjects'  => [['units', 'subject_id'], ['chapters', 'subject_id'], ['questions', 'subject_id']],
        'units'     => [['chapters', 'unit_id']],
        'chapters'  => [['lectures', 'chapter_id'], ['notes', 'chapter_id'], ['questions', 'chapter_id'],
                        ['chapter_progress', 'chapter_id'], ['practice_attempts', 'chapter_id']],
        'questions' => [['practice_answers', 'question_id']],
        'lectures'  => [],
        'notes'     => [],
        'announcements' => [],
    ];
}

/** Delete a row and everything hanging off it. Returns table => child rows deleted. */
function cascade_delete(string $table, int $id): array
{
    $done = [];
    $seen = [];                      // a chapter hangs off both its unit and its subject: visit once
    $tally = static function (string $t) use (&$done, $table): void {
        if ($t !== $table) { $done[$t] = ($done[$t] ?? 0) + 1; }
    };
    $walk = function (string $t, int $i) use (&$walk, $tally, &$seen): void {
        if (isset($seen[$t][$i])) { return; }
        $seen[$t][$i] = true;
        foreach (cascade_map()[$t] ?? [] as $edge) {
            [$child, $fk] = $edge;
            foreach (q_all('SELECT id FROM ' . quote_ident($child) . " WHERE $fk = ?", [$i]) as $r) {
                $cid = (int) $r['id'];
                if (isset($seen[$child][$cid])) { continue; }
                $tally($child);
                $walk($child, $cid);
            }
        }
        if ($t === 'practice_attempts') {   // answers belong to an attempt, not a chapter
            $n = (int) q_val('SELECT COUNT(*) FROM practice_answers WHERE attempt_id = ?', [$i], 0);
            q('DELETE FROM practice_answers WHERE attempt_id = ?', [$i]);
            if ($n) { $done['practice_answers'] = ($done['practice_answers'] ?? 0) + $n; }
        }
        db_delete($t, $i);
    };
    $walk($table, $id);
    return $done;
}

/**
 * How many rows hang below each row of $table, for the delete warning.
 * One grouped query per table, then the walk happens in memory — a chapter
 * is reachable through both its unit and its subject, so every row is
 * visited at most once.
 *
 * @return array<int,int>  row id => unique descendant count
 */
function cascade_children(): array
{
    static $map = null;
    if ($map !== null) { return $map; }
    $map = [];
    // parent table => [[child table, fk column], ...]
    $edges = [
        ['units',   'subject_id', 'subjects'],
        ['chapters', 'unit_id',    'units'],
        ['chapters', 'subject_id', 'subjects'],
        ['lectures', 'chapter_id', 'chapters'],
        ['notes',    'chapter_id', 'chapters'],
        ['questions', 'chapter_id', 'chapters'],
        ['questions', 'subject_id', 'subjects'],
        ['chapter_progress', 'chapter_id', 'chapters'],
        ['practice_attempts', 'chapter_id', 'chapters'],
        ['practice_answers', 'attempt_id', 'practice_attempts'],
    ];
    foreach ($edges as [$child, $fk, $parent]) {
        foreach (q_all('SELECT ' . quote_ident($fk) . ' AS k, id FROM ' . quote_ident($child)) as $r) {
            $map[$parent][(int) $r['k']][] = $child . ':' . (int) $r['id'];
        }
    }
    return $map;
}

function cascade_counts(string $table): array
{
    static $cache = [];
    if (isset($cache[$table])) { return $cache[$table]; }
    $map = cascade_children();
    $out = [];
    foreach (q_all('SELECT id FROM ' . quote_ident($table)) as $r) {
        $id = (int) $r['id'];
        $stack = [$table . ':' . $id];
        $seen = [$stack[0] => true];
        $n = 0;
        while ($stack) {
            $node = array_pop($stack);
            [$t, $i] = explode(':', $node, 2);
            foreach ($map[$t][(int) $i] ?? [] as $kid) {
                if (isset($seen[$kid])) { continue; }
                $seen[$kid] = true;
                $n++;
                $stack[] = $kid;
            }
        }
        $out[$id] = $n;
    }
    return $cache[$table] = $out;
}

/** Convenience: descendant count for one row. */
function cascade_count(string $table, int $id): int
{
    return cascade_counts($table)[$id] ?? 0;
}

/** Human summary, e.g. " (and 3 chapters, 9 lectures)". */
function cascade_label(array $done): string
{
    $one = ['units' => 'unit', 'chapters' => 'chapter', 'lectures' => 'lecture', 'notes' => 'note',
            'questions' => 'question', 'chapter_progress' => 'progress record',
            'practice_attempts' => 'practice attempt', 'practice_answers' => 'saved answer',
            'users' => 'user', 'subjects' => 'subject', 'announcements' => 'announcement'];
    $parts = [];
    foreach ($done as $t => $n) {
        if ($n > 0) { $parts[] = $n . ' ' . ($one[$t] ?? $t) . ($n === 1 ? '' : 's'); }
    }
    return $parts ? ' (and ' . implode(', ', $parts) . ')' : '';
}

/** Small delete button that posts a confirm form. */
function crud_delete_button(string $back, int $id, string $label = 'Delete', int $children = 0): string
{
    $warn = $children > 0
        ? 'Delete this permanently? It also removes ' . $children . ' linked record' . ($children === 1 ? '' : 's') . ' (chapters, lectures, questions, student progress).'
        : 'Delete this permanently?';
    return '<form method="post" class="inline-form" data-confirm="' . e($warn) . '">'
         . csrf_field()
         . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . $id . '">'
         . '<input type="hidden" name="back" value="' . e($back) . '">'
         . '<button class="mini-link danger" type="submit">' . icon('trash', 14) . ' ' . e($label) . '</button></form>';
}
