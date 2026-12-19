<?php
require_once dirname(__DIR__) . '/includes/admin-bootstrap.php';
$pageTitle = 'Atsijungti';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        adminCheckToken();
        $cart=$_SESSION['cart']??[];
        $language=language();
        $cookie=session_get_cookie_params();
        $sessionName=session_name();
        $_SESSION=[];
        if(!session_destroy())throw new RuntimeException('Session destruction failed');
        setcookie($sessionName,'',[
            'expires'=>time()-3600,'path'=>$cookie['path'],'domain'=>$cookie['domain'],
            'secure'=>$cookie['secure'],'httponly'=>$cookie['httponly'],'samesite'=>$cookie['samesite']
        ]);
        unset($_COOKIE[$sessionName]);
        if($cart || $language==='en'){
            session_id('');
            if(!session_start())throw new RuntimeException('Anonymous session creation failed');
            $_SESSION=['cart'=>$cart,'language'=>$language];
        }
        adminRedirect('login.php');
    } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
}
require dirname(__DIR__) . '/includes/header.php';
?>
<main id="main-content" class="container"><h1>Atsijungti</h1>
<?php if ($error): ?><p role="alert"><?php echo escape($error); ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken()); ?>"><button class="btn" type="submit">Atsijungti</button></form>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
