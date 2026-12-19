<?php
// CLI only. Existing accounts are updated only with an explicit --reset flag.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/includes/functions.php';
$username = $argv[1] ?? '';
if ($username === '' || mb_strlen($username) > 100) {
    fwrite(STDERR, "Usage: php database/create-admin.php USERNAME [--reset]\nPassword is read from standard input (minimum 12 characters).\n"); exit(1);
}
$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 12 || strlen($password) > 72) { fwrite(STDERR, "Use a password of 12 to 72 bytes.\n"); exit(1); }
$existing = dbStatement('SELECT id FROM staff_users WHERE username = ?', [$username])->fetch();
if ($existing && ($argv[2] ?? '') !== '--reset') { fwrite(STDERR, "Account exists. Use --reset explicitly to replace its password.\n"); exit(1); }
$hash = password_hash($password, PASSWORD_DEFAULT);
if ($existing) { dbStatement('UPDATE staff_users SET password_hash = ?, session_version = session_version + 1 WHERE id = ?', [$hash, $existing['id']]); }
else { dbStatement("INSERT INTO staff_users (username, password_hash, role) VALUES (?, ?, 'ADMIN')", [$username, $hash]); }
echo "Administrator account saved.\n";
