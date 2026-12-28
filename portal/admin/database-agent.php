<?php
/**
 * Student Database Agent — Stage 2.
 * Integrity checks remain read-only. AI receives aggregate findings only.
 * The AI gateway cannot access this application's database.
 */
require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/views.php';
$USER = require_admin();

$checks = [
    [
        'title' => 'Student accounts missing a name',
        'description' => 'Student records whose display name is blank.',
        'sql' => "SELECT COUNT(*) FROM users WHERE role = 'student' AND (name IS NULL OR TRIM(name) = '')",
    ],
    [
        'title' => 'Student accounts missing an email',
        'description' => 'Student records without an email address.',
        'sql' => "SELECT COUNT(*) FROM users WHERE role = 'student' AND (email IS NULL OR TRIM(email) = '')",
    ],
    [
        'title' => 'Unexpected account roles',
        'description' => 'Accounts whose role is not student or admin.',
        'sql' => "SELECT COUNT(*) FROM users WHERE role IS NULL OR role NOT IN ('student', 'admin')",
    ],
    [
        'title' => 'Unexpected account statuses',
        'description' => 'Accounts whose status is not active, blocked or pending.',
        'sql' => "SELECT COUNT(*) FROM users WHERE status IS NULL OR status NOT IN ('active', 'blocked', 'pending')",
    ],
    [
        'title' => 'Progress rows with no matching student',
        'description' => 'Chapter progress referring to a user ID that does not exist.',
        'sql' => 'SELECT COUNT(*) FROM chapter_progress p LEFT JOIN users u ON u.id = p.user_id WHERE u.id IS NULL',
    ],
    [
        'title' => 'Practice attempts with no matching student',
        'description' => 'Practice attempts referring to a user ID that does not exist.',
        'sql' => 'SELECT COUNT(*) FROM practice_attempts a LEFT JOIN users u ON u.id = a.user_id WHERE u.id IS NULL',
    ],
    [
        'title' => 'Bookmarks with no matching student',
        'description' => 'Bookmarks referring to a user ID that does not exist.',
        'sql' => 'SELECT COUNT(*) FROM bookmarks b LEFT JOIN users u ON u.id = b.user_id WHERE u.id IS NULL',
    ],
    [
        'title' => 'Study log rows with no matching student',
        'description' => 'Study activity referring to a user ID that does not exist.',
        'sql' => 'SELECT COUNT(*) FROM study_log l LEFT JOIN users u ON u.id = l.user_id WHERE u.id IS NULL',
    ],
    [
        'title' => 'Practice answers with no matching attempt',
        'description' => 'Answer rows referring to an attempt that does not exist.',
        'sql' => 'SELECT COUNT(*) FROM practice_answers a LEFT JOIN practice_attempts p ON p.id = a.attempt_id WHERE p.id IS NULL',
    ],
    [
        'title' => 'Practice scores outside 0–100%',
        'description' => 'Attempts whose stored percentage is outside the expected range.',
        'sql' => 'SELECT COUNT(*) FROM practice_attempts WHERE score_pct < 0 OR score_pct > 100',
    ],
];

$results = [];
$totalIssues = 0;
foreach ($checks as $check) {
    $count = (int) q_val($check['sql']);
    $results[] = [
        'title' => $check['title'],
        'description' => $check['description'],
        'count' => $count,
    ];
    $totalIssues += $count;
}

$aiDiagnosis = null;
$aiError = '';
$aiConfigured = (bool) getenv('NEET_AI_GATEWAY_URL') && (bool) getenv('NEET_AI_GATEWAY_TOKEN');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ai_diagnose') {
    csrf_check();

    $gatewayUrl = trim((string) getenv('NEET_AI_GATEWAY_URL'));
    $gatewayToken = trim((string) getenv('NEET_AI_GATEWAY_TOKEN'));

    if ($gatewayUrl === '' || $gatewayToken === '') {
        $aiError = 'AI gateway is not configured. Set NEET_AI_GATEWAY_URL and NEET_AI_GATEWAY_TOKEN in the hosting environment.';
    } elseif (!filter_var($gatewayUrl, FILTER_VALIDATE_URL)
        || strtolower((string) parse_url($gatewayUrl, PHP_URL_SCHEME)) !== 'https'
        || !function_exists('curl_init')) {
        $aiError = 'AI gateway configuration is invalid or PHP cURL is unavailable. Use an HTTPS gateway URL.';
    } else {
        // Only fixed check labels, descriptions and aggregate counts leave this server.
        $payload = [
            'findings' => $results,
            'total_issues' => $totalIssues,
        ];
        $ch = curl_init($gatewayUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $gatewayToken,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $httpCode < 200 || $httpCode >= 300) {
            error_log('Database Agent AI gateway failure. HTTP ' . $httpCode . '; ' . $curlError);
            $aiError = 'The AI service could not complete the diagnosis. Check the gateway service and try again.';
        } else {
            $decoded = json_decode((string) $raw, true);
            if (!is_array($decoded)
                || !isset($decoded['diagnosis'], $decoded['recommended_action'])
                || !is_string($decoded['diagnosis'])
                || !is_string($decoded['recommended_action'])) {
                $aiError = 'The AI service returned an invalid response. No database changes were made.';
            } else {
                $risk = strtolower((string) ($decoded['risk_level'] ?? 'unknown'));
                if (!in_array($risk, ['low', 'medium', 'high', 'unknown'], true)) {
                    $risk = 'unknown';
                }
                $aiDiagnosis = [
                    'status' => is_string($decoded['status'] ?? null) ? substr($decoded['status'], 0, 40) : 'completed',
                    'diagnosis' => substr($decoded['diagnosis'], 0, 4000),
                    'risk_level' => $risk,
                    'recommended_action' => substr($decoded['recommended_action'], 0, 2000),
                ];
            }
        }
    }
}

$ADMIN = ['type' => 'database-agent'];
require __DIR__ . '/_top.php';
?>
<div class="panel">
  <div class="panel-head">
    <div>
      <h3>Student Database Agent</h3>
      <p class="tiny muted">Stage 2 · Read-only scan + optional AI diagnosis</p>
    </div>
    <span class="pill pill-grey">No changes made</span>
  </div>
  <p class="muted">This scanner checks student-account fields and links between student activity tables. It only reads aggregate counts; it does not send personal student details, passwords or authentication tokens to the AI service.</p>
  <div class="dash-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-top:16px">
    <div class="kpi">
      <div class="k-top"><span class="eyebrow">Checks completed</span></div>
      <div class="k-val"><?= count($results) ?></div>
    </div>
    <div class="kpi">
      <div class="k-top"><span class="eyebrow">Potential issues</span></div>
      <div class="k-val"><?= $totalIssues ?></div>
      <div class="k-sub">Across all checks</div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Database integrity results</h3><span class="tiny muted">Scanned <?= e(date('d M Y, H:i')) ?></span></div>
  <?php foreach ($results as $r): ?>
    <div class="acc-row">
      <span class="status-dot <?= $r['count'] === 0 ? 'done' : 'progress' ?>"><?= icon($r['count'] === 0 ? 'check' : 'flag', 14) ?></span>
      <span class="nm">
        <b><?= e($r['title']) ?></b>
        <span class="tiny muted" style="display:block"><?= e($r['description']) ?></span>
      </span>
      <span class="badge-count"><?= (int) $r['count'] ?> found</span>
    </div>
  <?php endforeach; ?>
  <?php if ($totalIssues === 0): ?>
    <p class="tiny muted mt-m">No issues were detected by these checks. This does not prove every record is correct; it means these specific integrity checks passed.</p>
  <?php else: ?>
    <p class="tiny muted mt-m">These are potential issues, not automatic diagnoses. Review them before deciding whether any correction is appropriate.</p>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>AI diagnosis</h3><span class="pill pill-gold"><?= $aiConfigured ? 'Gateway configured' : 'Setup required' ?></span></div>
  <p class="muted">The AI receives only the aggregate findings above. It can explain possible causes and suggest manual checks. It cannot query this database or make changes.</p>
  <?php if ($aiError !== ''): ?>
    <div class="alert"><?= e($aiError) ?></div>
  <?php endif; ?>
  <?php if ($aiDiagnosis): ?>
    <div class="acc-row"><b>Risk level</b><span class="badge-count"><?= e(strtoupper($aiDiagnosis['risk_level'])) ?></span></div>
    <p><b>Diagnosis</b><br><?= nl2br(e($aiDiagnosis['diagnosis'])) ?></p>
    <p><b>Recommended next step</b><br><?= nl2br(e($aiDiagnosis['recommended_action'])) ?></p>
    <p class="tiny muted">AI output is advisory and may be incorrect. Verify recommendations independently.</p>
  <?php endif; ?>
  <form method="post" style="margin-top:14px">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="ai_diagnose">
    <button class="btn btn-primary" type="submit" <?= $aiConfigured ? '' : 'disabled' ?>>Run AI diagnosis</button>
  </form>
  <?php if (!$aiConfigured): ?>
    <p class="tiny muted mt-s">Configure NEET_AI_GATEWAY_URL and NEET_AI_GATEWAY_TOKEN in Render before enabling diagnosis.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
