#!/usr/bin/env php
<?php
/**
 * Create the one student account from the command line, without ever writing the
 * password into a file or the repository.
 *
 *   php tools/make-student.php "Kanika" kanika@gmail.com 'their-password' 2027 "Class 12"
 *   NEET_STUDENT_EMAIL=... NEET_STUDENT_PASS=... php tools/make-student.php "Kanika"
 *
 * On Vercel you cannot open a shell in the container, so use Admin -> Students ->
 * "Add a student account" instead; this tool is for local and VPS installs and for
 * scripted setup.
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$name  = trim((string) ($argv[1] ?? getenv('NEET_STUDENT_NAME') ?: ''));
$email = strtolower(trim((string) ($argv[2] ?? getenv('NEET_STUDENT_EMAIL') ?: '')));
$pass  = (string) ($argv[3] ?? getenv('NEET_STUDENT_PASS') ?: '');
$year  = (int) ($argv[4] ?? (int) date('Y') + 1);
$class = trim((string) ($argv[5] ?? 'Class 12'));
$city  = trim((string) ($argv[6] ?? getenv('NEET_STUDENT_CITY') ?: ''));

if ($name === '' || $email === '' || $pass === '') {
    fwrite(STDERR, "usage: php tools/make-student.php \"Name\" email@example.com 'password' [targetYear] [class] [city]\n");
    fwrite(STDERR, "   or: NEET_STUDENT_NAME=... NEET_STUDENT_EMAIL=... NEET_STUDENT_PASS=... php tools/make-student.php\n");
    exit(2);
}
if (q_one('SELECT id FROM users WHERE email = ?', [$email])) {
    fwrite(STDERR, "an account with $email already exists — use Admin -> Students -> Reset password\n");
    exit(3);
}

[$ok, $res] = create_account([
    'name' => $name, 'email' => $email, 'password' => $pass,
    'target_year' => $year, 'class' => $class, 'city' => $city,
]);
if (!$ok) {
    fwrite(STDERR, "not created: $res\n");
    exit(4);
}
printf("created student #%d  %s <%s>  NEET %d  %s\n", (int) $res['id'], $res['name'], $res['email'], (int) $res['target_year'], $res['class']);
echo "give them the password you passed in; it was not stored anywhere in plain text.\n";
