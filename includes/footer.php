    <?php if(empty($adminArea)): ?>
    <footer class="site-footer">
        <div class="container footer-inner">
            <p><?php if(empty($isHome)): ?>© <?=escape(publicBusinessName())?> · <?php endif; ?><?php echo escape(t('footer.tagline')); ?></p>
            <?php if($onlineOrderingActive): ?><span><?php echo escape(t('footer.pickup')); ?></span><?php endif; ?>
            <a class="staff-entry" href="<?php echo escape(siteUrl('admin/login.php')); ?>"><?php echo escape(t('footer.staff')); ?></a>
        </div>
    </footer>
    <?php endif; ?>

    <?php if(empty($adminArea) && $onlineOrderingActive && (getCartCount($_SESSION['cart'])>0 || $currentPage==='menu.php') && !in_array(basename($_SERVER['SCRIPT_NAME']??''),['cart.php','checkout.php'],true)): ?>
    <a class="floating-cart" <?=getCartCount($_SESSION['cart'])?'':'hidden'?> href="<?php echo escape(siteUrl('cart.php')); ?>"><span><?php echo escape(t('cart.items',['count'=>getCartCount($_SESSION['cart'])])); ?> · <?php echo money(getCartTotal($_SESSION['cart'])); ?></span><strong><?php echo escape(t('cart.view')); ?> ↗</strong></a>
    <?php endif; ?>
    <script id="ui-translations" type="application/json"><?php echo json_encode(array_map(fn($v)=>$v[language()==='en'?1:0],translations()),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE); ?></script>
    <script defer src="<?php echo escape(siteUrl('js/main.js').'?v='.filemtime(__DIR__.'/../js/main.js')); ?>"></script>
    <?php if(in_array($currentPage,['index.php','menu.php','cart.php'],true)): ?><script defer src="<?php echo escape(siteUrl('js/menu.js').'?v='.filemtime(__DIR__.'/../js/menu.js')); ?>"></script><?php endif; ?>
</body>
</html>
