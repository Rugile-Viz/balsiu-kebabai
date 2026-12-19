<?php
require_once __DIR__ . '/bootstrap.php';

$onlineOrderingActive = !empty($adminArea) ? globalOrderingEnabled() : customerOrderingState()==='open';
$staffSignedIn = !empty($adminArea) && adminLoggedIn();
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$cartCount = getCartCount($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="<?php echo !empty($adminArea)?'lt':language(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? publicBusinessName()); ?></title>
    <?php if(empty($adminArea)): ?><meta name="description" content="<?php echo escape($pageDescription??t('seo.general')); ?>"><?php endif; ?>
    <meta name="theme-color" content="#692121">
    <link rel="icon" type="image/png" href="<?php echo escape(siteUrl('images/icon-192.png')); ?>">
    <link rel="apple-touch-icon" href="<?php echo escape(siteUrl('images/icon-192.png')); ?>">
    <link rel="manifest" href="<?php echo escape(siteUrl('manifest.webmanifest')); ?>">
    <link rel="stylesheet" href="<?php echo escape(siteUrl('css/style.css').'?v='.filemtime(__DIR__.'/../css/style.css')); ?>">
    <link rel="stylesheet" href="<?php echo escape(siteUrl('css/ordering.css').'?v='.filemtime(__DIR__.'/../css/ordering.css')); ?>">
    <?php if(!empty($adminArea)): ?><link rel="stylesheet" href="<?php echo escape(siteUrl('css/admin.css').'?v='.filemtime(__DIR__.'/../css/admin.css')); ?>"><script defer src="<?php echo escape(siteUrl('js/admin.js').'?v='.filemtime(__DIR__.'/../js/admin.js')); ?>"></script><?php endif; ?>
    <?php if(isset($orderingModuleActive)): ?><link rel="stylesheet" href="<?=escape(siteUrl('css/kitchen.css').'?v='.filemtime(__DIR__.'/../css/kitchen.css'))?>"><?php endif;?>
</head>
<body class="<?php echo !empty($adminArea)?'admin-page':'public-page'; ?>" data-worker-url="<?php echo escape(siteUrl('service-worker.js')); ?>">
    <a class="skip-link" href="#main-content"><?php echo escape(t('skip')); ?></a>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="logo" href="<?php echo escape(siteUrl($staffSignedIn?'admin/index.php':'index.php')); ?>"><picture class="responsive-image"><?php if($logoSrcset=responsiveImageSrcset('logo.png')): ?><source type="image/webp" srcset="<?php echo escape($logoSrcset); ?>" sizes="54px"><?php endif; ?><img src="<?php echo escape(siteUrl('images/logo.png')); ?>" alt="<?php echo $staffSignedIn?'Darbo vieta':escape(t('nav.home')); ?>" width="54" height="54"></picture></a>
            <?php if(!empty($adminArea)): ?>
            <nav class="workspace-nav" aria-label="Darbuotojo navigacija">
                <?php if($staffSignedIn): ?>
                <a class="workspace-home" href="<?php echo escape(siteUrl('admin/index.php')); ?>">Darbo vieta</a>
                <?php endif; ?>
                <a href="<?php echo escape(siteUrl('index.php')); ?>">Svetainė</a>
                <?php if($staffSignedIn): ?>
                <form method="post" action="<?php echo escape(siteUrl('admin/logout.php')); ?>">
                    <input type="hidden" name="admin_token" value="<?php echo escape(adminToken()); ?>">
                    <button class="btn btn-secondary" type="submit">Atsijungti</button>
                </form>
                <?php endif; ?>
            </nav>
            <?php else: ?>
            <nav class="nav" aria-label="<?php echo escape(t('nav.main')); ?>">
                <a href="<?php echo htmlspecialchars(siteUrl('index.php')); ?>"<?php if($currentPage === 'index.php'): ?> aria-current="page"<?php endif; ?>><?php echo escape(t('nav.home')); ?></a>
                <a href="<?php echo htmlspecialchars(siteUrl('menu.php')); ?>"<?php if($currentPage === 'menu.php'): ?> aria-current="page"<?php endif; ?>><?php echo escape(t('nav.menu')); ?></a>
                <?php if($onlineOrderingActive): ?><a href="<?php echo htmlspecialchars(siteUrl('cart.php')); ?>"<?php if($currentPage === 'cart.php'): ?> aria-current="page"<?php endif; ?>><?php echo escape(t('nav.cart')); ?> (<span data-cart-count aria-live="polite"><?php echo $cartCount; ?></span>)</a><?php endif; ?>
            </nav>
            <nav class="language-switch" aria-label="<?php echo escape(t('nav.language')); ?>"><?php foreach(['lt'=>'LT','en'=>'EN'] as $code=>$label): ?><a href="<?php echo escape(languageUrl($code)); ?>" lang="<?php echo $code; ?>" aria-label="<?php echo $code==='lt'?'Lietuvių':'English'; ?>" <?php echo language()===$code?'aria-current="true"':''; ?>><?php echo $label; ?></a><?php endforeach; ?></nav>
            <?php endif; ?>
        </div>
    </header>
    <?php if(empty($adminArea) && ($recent=recentOrders())): ?>
    <nav class="container recent-orders" aria-label="<?=escape(t('tracking.recent'))?>">
        <strong><?=escape(t('tracking.recent'))?></strong>
        <?php foreach($recent as $saved): ?>
        <a href="<?=escape(siteUrl('order-success.php').'?order_id='.(int)$saved['id'])?>"><?=(int)$saved['id']?> →</a>
        <?php endforeach;?>
    </nav>
    <?php endif;?>
    <?php if ($staffSignedIn): ?>
    <?php if (isset($_SESSION['admin_message'])): ?>
        <p class="container cart-message" role="status"><?php echo escape($_SESSION['admin_message']); ?></p>
        <?php unset($_SESSION['admin_message']); ?>
    <?php endif; ?>
    <?php endif; ?>
