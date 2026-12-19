<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = t('nav.cart');
if (customerOrderingState()!=='open') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { http_response_code(403); }
    require __DIR__ . '/includes/header.php';
    ?><main id="main-content" class="container"><h1><?php echo escape(t('nav.cart')); ?></h1><p role="status"><?php echo escape(orderingNotice()); ?></p><a class="btn" href="<?php echo escape(siteUrl('menu.php')); ?>"><?php echo escape(t('cart.browse')); ?></a></main><?php
    require __DIR__ . '/includes/footer.php';
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inline=($_SERVER['HTTP_X_CART']??'')==='inline';
    try {
        $cart=$_SESSION['cart']=handleCartAction($_SESSION['cart'],$_POST);
        if($inline && $_POST['action']==='update' && isset($cart[$_POST['line_id']])){
            $item=$cart[$_POST['line_id']];
            header('Content-Type: application/json');
            exit(json_encode(['count'=>getCartCount($cart),'total'=>money(getCartTotal($cart)),
                'line'=>money(getCartTotal([$item])),'quantity'=>$item['quantity']]));
        }
        if(!$inline)$_SESSION['cart_message']=t('cart.updated');
    }catch(InvalidArgumentException $e){
        if($inline){
            http_response_code(422);
            header('Content-Type: application/json');
            exit(json_encode(['error'=>publicMessage($e->getMessage())]));
        }
        $_SESSION['cart_message']=publicMessage($e->getMessage());
    }
    if(!$inline){
        header('Location: '.siteUrl('cart.php'),true,303);
        exit;
    }
}

$cartItems = $_SESSION['cart'];
$cartTotal = getCartTotal($cartItems);
$message = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);
require __DIR__ . '/includes/header.php';
?>
<main id="main-content" class="container" data-cart>
    <section>
        <h1><?php echo escape(t('nav.cart')); ?></h1>
        <?php if ($message !== ''): ?>
            <p class="cart-message" role="status"><?php echo escape(publicMessage($message)); ?></p>
        <?php endif; ?>
        <?php if (empty($cartItems)): ?>
            <p class="empty-state"><?php echo escape(t('cart.empty')); ?></p>
            <a class="btn" href="<?php echo htmlspecialchars(siteUrl('menu.php')); ?>"><?php echo escape(t('cart.browse')); ?></a>
        <?php else: ?>
            <div class="cart-table-wrap editable-cart">
                <table class="table cart-table">
                    <caption><?php echo escape(t('cart.caption')); ?></caption>
                    <thead><tr>
                        <th scope="col"><?php echo escape(t('menu.select')); ?></th>
                        <th scope="col"><?php echo escape(t('cart.unit')); ?></th>
                        <th scope="col"><?php echo escape(t('quantity')); ?></th>
                        <th scope="col"><?php echo escape(t('cart.line')); ?></th>
                        <th scope="col"><?php echo escape(t('cart.actions')); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($cartItems as $item): $cartProduct=dbStatement('SELECT * FROM products WHERE id=?',[$item['id']])->fetch()?:[]; ?>
                        <tr>
                            <th scope="row"><div class="cart-product"><?php $cartImageFilename=productPhotoFilename($cartProduct,$item['options']??[]);$cartImageSrcset=responsiveImageSrcset($cartImageFilename); ?><picture class="responsive-image"><?php if($cartImageSrcset): ?><source type="image/webp" srcset="<?php echo escape($cartImageSrcset); ?>" sizes="76px"><?php endif; ?><img class="cart-thumbnail" src="<?php echo escape(productImageUrl($cartImageFilename)); ?>" alt="<?php echo escape(localized($item)); ?>" width="76" height="76" loading="lazy" decoding="async"></picture><div><?php echo escape(localized($item)); ?><br><small><?php echo escape(localized($item,'variant_name')); ?></small><?php foreach($item['options']??[] as $option): ?><br><small><?php echo escape(cartOptionSummary($option)); ?></small><?php endforeach; ?><?php if(($item['item_note']??'')!==''): ?><br><small class="item-note"><?=escape(t('cart.note').': '.$item['item_note'])?></small><?php endif; ?></div></div></th>
                            <td class="cart-unit" data-label="<?php echo escape(t('cart.unit')); ?>"><?php echo money($item['price']); ?></td>
                            <td class="cart-quantity">
                                <form method="post" class="quantity-form">
                                    <input type="hidden" name="cart_token" value="<?php echo htmlspecialchars(cartToken()); ?>">
                                    <input type="hidden" name="line_id" value="<?php echo escape($item['line_id']); ?>">
                                    <button class="btn quantity-button" type="submit" name="action" value="decrease" formnovalidate aria-label="<?php echo escape(t('decrease')); ?>: <?php echo escape(localized($item)); ?>">−</button>
                                    <input aria-label="<?php echo escape(t('quantity')); ?>: <?php echo escape(localized($item)); ?>" type="number" name="quantity" value="<?php echo (int) $item['quantity']; ?>" min="0" max="99" step="1" required>
                                    <button class="btn quantity-button" type="submit" name="action" value="increase" formnovalidate aria-label="<?php echo escape(t('increase')); ?>: <?php echo escape(localized($item)); ?>" <?php echo $item['quantity'] >= 99 ? 'disabled' : ''; ?>>+</button>
                                    <noscript><button class="btn" type="submit" name="action" value="update"><?=escape(t('cart.save'))?></button></noscript>
                                </form>
                            </td>
                            <td class="cart-line-total" data-label="<?php echo escape(t('cart.line')); ?>"><?php echo money(getCartTotal([$item])); ?></td>
                            <td class="cart-item-actions">
                                <button class="btn btn-secondary" type="button" data-dialog="edit-<?php echo escape($item['line_id']); ?>"><?php echo escape(t('cart.edit')); ?></button>
                                <form method="post">
                                    <input type="hidden" name="cart_token" value="<?php echo htmlspecialchars(cartToken()); ?>">
                                    <input type="hidden" name="line_id" value="<?php echo escape($item['line_id']); ?>">
                                    <button type="submit" name="action" value="remove" class="btn"><?php echo escape(t('cart.remove')); ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p><?php echo escape(t('quantity')); ?>: <strong data-cart-count><?php echo getCartCount($cartItems); ?></strong></p>
            <p class="total"><?php echo escape(t('cart.total')); ?>: <span data-cart-total><?=money($cartTotal)?></span></p>
            <div class="cart-actions">
                <form method="post">
                    <input type="hidden" name="cart_token" value="<?php echo htmlspecialchars(cartToken()); ?>">
                    <button type="submit" name="action" value="clear" class="btn btn-secondary"><?php echo escape(t('cart.clear')); ?></button>
                </form>
                <a href="<?=escape(siteUrl('checkout.php'))?>" class="btn cart-next"><?=escape(t('cart.continue'))?></a>
            </div>
        <?php endif; ?>
    </section>
<?php foreach($cartItems as $editingItem){$product=dbStatement('SELECT * FROM products WHERE id=?',[$editingItem['id']])->fetch();if($product){require __DIR__.'/includes/product-dialog.php';}}unset($editingItem); ?>
</main>
<script defer src="<?=escape(siteUrl('js/cart.js').'?v='.filemtime(__DIR__.'/js/cart.js'))?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
