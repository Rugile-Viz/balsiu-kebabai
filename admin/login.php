<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
header('Cache-Control: no-store');
if (adminLoggedIn()) { adminRedirect('index.php'); }
$adminArea=true;
$pageTitle = 'Darbuotojo prisijungimas';
$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        adminCheckToken();
        if (($_SESSION['admin_login_blocked_until'] ?? 0) > time()) {
            throw new InvalidArgumentException('Per daug bandymų. Pabandykite po 5 minučių.');
        }
        $username = adminText($_POST, 'username', 100);
        adminLoginAttempt($username);
        $password = $_POST['password'] ?? null;
        if (!is_string($password) || strlen($password) > 4096) { $password = ''; }
        $admin = dbStatement('SELECT id, username, password_hash, role, session_version FROM staff_users WHERE username = ? AND is_active = 1', [$username])->fetch();
        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_login_failures'] = ($_SESSION['admin_login_failures'] ?? 0) + 1;
            if ($_SESSION['admin_login_failures'] >= 5) {
                $_SESSION['admin_login_blocked_until'] = time() + 300;
                $_SESSION['admin_login_failures'] = 0;
            }
            throw new InvalidArgumentException('Neteisingas vartotojo vardas arba slaptažodis.');
        }
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            dbStatement('UPDATE staff_users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
        }
        session_regenerate_id(true);
        adminLoginAttempt($username, true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['staff_role'] = $admin['role'];
        $_SESSION['staff_session_version'] = (int)$admin['session_version'];
        $_SESSION['staff_authenticated_at'] = time();
        $_SESSION['staff_last_activity'] = time();
        unset($_SESSION['admin_token'], $_SESSION['admin_login_failures'], $_SESSION['admin_login_blocked_until']);
        adminRedirect('index.php');
    } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
}
require dirname(__DIR__) . '/includes/header.php';
?>
<main id="main-content" class="container">
    <h1>Darbuotojo prisijungimas</h1>
    <?php if ($error): ?><p class="error-message" role="alert"><?php echo escape($error); ?></p><?php endif; ?>
    <form method="post" class="admin-form staff-login">
        <input type="hidden" name="admin_token" value="<?php echo escape(adminToken()); ?>">
        <label for="username">Prisijungimo vardas</label>
        <input id="username" name="username" maxlength="100" autocomplete="username" value="<?php echo escape($username); ?>" required>
        <label for="password">Slaptažodis</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button class="btn" type="submit">Prisijungti</button>
    </form>
    <p>Dar neturite paskyros? Pamiršote slaptažodį? Kreipkitės į administratorių.</p>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
