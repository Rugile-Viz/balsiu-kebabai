<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = t('tracking.title');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
try { $orderId = cartInteger($_GET['order_id'] ?? null); } catch (InvalidArgumentException $e) { $orderId = 0; }
$token=$_GET['token']??(($orderId>0 && $orderId===($_SESSION['last_order_id']??null))?($_SESSION['last_tracking_token']??''):recentOrderToken($orderId));
$order=is_string($token) && preg_match('/^[a-f0-9]{64}$/D',$token) ? dbStatement('SELECT * FROM orders WHERE tracking_token_hash=? AND anonymized_at IS NULL',[hash('sha256',$token)])->fetch() : null;
if($order){$orderId=(int)$order['id'];}
if (!$order) { http_response_code(404); $pageTitle = t('tracking.not_found'); }

require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="container">
    <section class="success-box">
        <h1><?php echo escape($pageTitle); ?></h1>

        <?php if ($order): ?>
            <p class="success-message" id="tracking-status" role="status" data-tracking-url="<?php echo escape(siteUrl('api/tracking.php').'?token='.$token); ?>"><?php echo escape(t('status.'.$order['status'])); ?></p>
            <p id="tracking-estimate"><?php echo escape($order['estimated_ready_at']?t('tracking.estimate',['time'=>$order['estimated_ready_at']]):t('tracking.wait')); ?></p>
            <p><a href="<?php echo escape(siteUrl('order-success.php').'?token='.$token); ?>"><?php echo escape(t('tracking.save')); ?></a></p>
            <p><?php echo escape(t('tracking.number')); ?>: <strong id="order-code"><?=$orderId?></strong></p>
            <?php require_once __DIR__.'/includes/push.php';$push=pushConfig(); ?>
            <div data-push data-order-id="<?php echo $orderId; ?>" data-endpoint="<?php echo escape(siteUrl('api/push.php')); ?>" data-token="<?php echo escape($token); ?>" data-csrf="<?php echo escape(cartToken()); ?>" data-key="<?php echo escape($push['publicKey']??''); ?>">
                <button type="button" class="btn" data-push-enable><?php echo escape(t('push.enable')); ?></button>
                <button type="button" class="btn btn-secondary" data-push-disable hidden><?php echo escape(t('push.disable')); ?></button>
                <p role="status" data-push-status></p>
            </div>
            <p><?php echo escape(t('pickup')); ?>: <?php echo escape($order['pickup_time']); ?></p>
            <p><?php echo escape(t('cart.total')); ?>: <?php echo money($order['total_price']); ?> · <?php echo escape(t('pay_pickup')); ?></p>
        <?php else: ?>
            <p class="error-message"><?php echo escape(t('tracking.failed')); ?></p>
        <?php endif; ?>

        <p><a class="btn" href="<?php echo htmlspecialchars(siteUrl('index.php')); ?>"><?php echo escape(t('back_home')); ?></a></p>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
