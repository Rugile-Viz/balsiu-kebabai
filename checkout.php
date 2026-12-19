<?php
require_once __DIR__.'/includes/bootstrap.php';
header('Cache-Control: no-store');
$pageTitle=t('checkout.title');$errors=[];$review=false;
if (customerOrderingState()!=='open') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { http_response_code(403); }
    require __DIR__ . '/includes/header.php';
    ?><main id="main-content" class="container"><h1><?php echo escape($pageTitle); ?></h1><p role="status"><?php echo escape(orderingNotice()); ?></p><a class="btn" href="<?php echo escape(siteUrl('menu.php')); ?>"><?php echo escape(t('cart.browse')); ?></a></main><?php
    require __DIR__ . '/includes/footer.php';
    exit;
}
$values=['customer_phone'=>'','pickup_choice'=>'','customer_note'=>''];
foreach($values as $key=>$unused){if(isset($_POST[$key]) && is_string($_POST[$key])){$values[$key]=$_POST[$key];}}
$signature=checkoutSignature($_SESSION['cart']);
// A review belongs to this cart and this set of submitted contact/choice fields.
if(!isset($_SESSION['checkout_token']) || ($_SESSION['checkout_signature']??'')!==$signature){$_SESSION['checkout_token']=bin2hex(random_bytes(32));$_SESSION['checkout_signature']=$signature;unset($_SESSION['checkout_review']);}
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $token=$_POST['checkout_token']??null;
  if(is_string($token) && isset($_SESSION['last_order_token']) && hash_equals($_SESSION['last_order_token'],$token)){
   header('Location: '.siteUrl('order-success.php').'?order_id='.$_SESSION['last_order_id'],true,303);exit;
  }
  if(!is_string($token) || !hash_equals($_SESSION['checkout_token'],$token)){throw new InvalidArgumentException('Forma nebegalioja. Peržiūrėkite užsakymą ir bandykite dar kartą.');}
  $data=checkoutData($_POST);
  $values['customer_phone']=$data['customer_phone'];
  if(!$_SESSION['cart']){throw new InvalidArgumentException('Krepšelis yra tuščias.');}
  $reviewKey=hash('sha256',json_encode([$values,$signature],JSON_UNESCAPED_UNICODE));
  if(isset($_POST['edit_order'])){$review=false;unset($_SESSION['checkout_review']);}
  elseif(($_POST['confirmed']??'')==='1'){
   if(!isset($_SESSION['checkout_review']) || !hash_equals($_SESSION['checkout_review'],$reviewKey)){throw new InvalidArgumentException(t('checkout.confirm_required'));}
   $orderId=saveOrder($_SESSION['cart'],$data,$_SESSION['checkout_signature']);
   if(isset($_SESSION['last_tracking_token']))rememberOrder($_SESSION['last_tracking_token']);
   $_SESSION['last_order_id']=$orderId;$_SESSION['last_order_token']=$token;$_SESSION['cart']=[];
   unset($_SESSION['checkout_token'],$_SESSION['checkout_signature'],$_SESSION['checkout_review']);
   header('Location: '.siteUrl('order-success.php').'?order_id='.$orderId,true,303);exit;
  }else{$_SESSION['checkout_review']=$reviewKey;$review=true;}
 }catch(InvalidArgumentException $e){$errors[]=$e->getMessage();}
 catch(PDOException $e){error_log((string)$e);$errors[]='Užsakymo įrašyti nepavyko. Bandykite dar kartą.';}
}
$cartItems=$_SESSION['cart'];$cartTotal=getCartTotal($cartItems);
require __DIR__ . '/includes/header.php';
?>
<main id="main-content" class="container">
    <section>
        <h1><?php echo escape(t('checkout.title')); ?></h1>
        <?php if ($errors): ?><div class="error-message" role="alert"><ul>
            <?php foreach ($errors as $error): ?><li><?php echo escape(publicMessage($error)); ?></li><?php endforeach; ?>
        </ul></div><?php endif; ?>
        <div class="form-row">
            <div class="form-box">
                <?php if (!$cartItems): ?>
                    <p class="empty-state"><?php echo escape(t('cart.empty')); ?></p>
                    <a class="btn" href="<?php echo escape(siteUrl('menu.php')); ?>"><?php echo escape(t('cart.browse')); ?></a>
                <?php else: ?>
                <?php if($review): ?>
                <form method="post" class="checkout-review"><h2><?php echo escape(t('checkout.confirm_title')); ?></h2>
                <p><strong><?php echo escape(t('checkout.phone')); ?>:</strong> <?php echo escape($values['customer_phone']); ?></p>

                <p><strong><?php echo escape(t('checkout.pickup')); ?>:</strong> <?php echo escape($values['pickup_choice']==='ASAP'?t('pickup.ASAP'):t('pickup.after',['minutes'=>$values['pickup_choice']])); ?></p>
                <p><?php echo escape(t('checkout.pending_info')); ?></p><p><strong><?php echo money($cartTotal); ?><?php if($onlineOrderingActive): ?> · <?php echo escape(t('pay_pickup')); ?><?php endif; ?></strong></p>
                <?php foreach($values as $key=>$value): ?><input type="hidden" name="<?php echo escape($key); ?>" value="<?php echo escape($value); ?>"><?php endforeach; ?>
                <input type="hidden" name="checkout_token" value="<?php echo escape($_SESSION['checkout_token']); ?>">
                <button class="btn" type="submit" name="confirmed" value="1"><?php echo escape(t('checkout.confirm')); ?></button>
                <button class="btn btn-secondary" type="submit" name="edit_order" value="1"><?php echo escape(t('checkout.back')); ?></button></form>
                <?php else: ?><form method="post" data-checkout>
                    <input type="hidden" name="checkout_token" value="<?php echo escape($_SESSION['checkout_token']); ?>">
                    <label for="customer_phone"><?php echo escape(t('checkout.phone')); ?></label>
                    <div class="checkout-phone">
                        <select name="phone_prefix" aria-label="<?=escape(t('checkout.prefix'))?>">
                            <option value="+370">+370</option><option value="0">0</option>
                        </select>
                        <input type="tel" id="customer_phone" name="customer_phone" value="<?=escape(preg_replace('/^\+370(6[0-9]{7})$/D','$1',$values['customer_phone']))?>" placeholder="6XX XXXXX" autocomplete="tel-national" maxlength="30" required aria-describedby="phone-error">
                    </div>
                    <small id="phone-error" role="alert" hidden><?=escape(t('error.phone'))?></small>

                    <label class="remember-details"><input type="checkbox" id="remember-details"> <?php echo escape(t('checkout.remember')); ?></label><button type="button" class="forget-details" data-forget><?php echo escape(t('checkout.forget')); ?></button>
                    <fieldset class="pickup-choices"><legend><?php echo escape(t('checkout.pickup')); ?></legend>
                    <?php foreach(['ASAP','30','40','50'] as $choice): $available=true;try{$offered=relativePickupTime($choice);}catch(InvalidArgumentException $e){$available=false;} ?>
                    <label class="option-card"><input type="radio" name="pickup_choice" value="<?php echo $choice; ?>" required <?php echo $values['pickup_choice']===$choice?'checked':''; ?> <?php echo $available?'':'disabled'; ?>><span><?php echo escape($choice==='ASAP'?t('pickup.ASAP'):t('pickup.after',['minutes'=>$choice])); ?></span></label><?php endforeach; ?></fieldset>
                    <p class="pickup-call"><?php echo escape(t('pickup.call')); ?> <?php $businessPhone=setting('business_phone');if($businessPhone): ?><a href="tel:<?php echo escape(dialNumber($businessPhone)); ?>"><?php echo escape($businessPhone); ?></a><?php endif; ?></p>
                    <p class="muted"><?php echo escape(t('checkout.pending_info')); ?></p>
                    <label for="customer_note"><?php echo escape(t('checkout.note')); ?></label><textarea id="customer_note" name="customer_note" maxlength="1000"><?php echo escape($values['customer_note']); ?></textarea>
                    <p><?php echo escape(t('checkout.info')); ?></p>
                    <button type="submit" name="place_order" class="btn"><?php echo escape(t('checkout.review')); ?></button>
                </form><?php endif; ?>
                <?php endif; ?>
            </div>
            <aside class="summary-box">
                <h2><?php echo escape(t('checkout.summary')); ?></h2>
                <?php if (!$cartItems): ?><p><?php echo escape(t('cart.empty')); ?></p><?php else: ?>
                <ul><?php foreach ($cartItems as $item): ?><li>
                    <?php echo escape(localized($item)); ?> x <?php echo (int)$item['quantity']; ?>
                    – <?php echo money(getCartTotal([$item])); ?>
                    <?php if($item['variant_name']??''): ?><br><small><?php echo escape(localized($item,'variant_name')); ?></small><?php endif; ?>
                    <?php foreach($item['options']??[] as $option): ?><br><small><?php echo escape(cartOptionSummary($option)); ?></small><?php endforeach; ?><?php if(($item['item_note']??'')!==''): ?><br><small class="item-note"><?=escape(t('cart.note').': '.$item['item_note'])?></small><?php endif; ?>
                </li><?php endforeach; ?></ul>
                <p><strong><?php echo escape(t('cart.total')); ?>:</strong> <?php echo money($cartTotal); ?></p>
                <?php endif; ?>
            </aside>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
