<?php
require dirname(__DIR__).'/includes/admin-bootstrap.php';
$orderingModuleActive=globalOrderingEnabled();
$pageTitle='Internetinių užsakymų priėmimas';$error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
 if(!$orderingModuleActive){http_response_code(403);}
 try {
    adminCheckToken();$action=adminText($_POST,'pause',10);
    if(!in_array($action,['15','30','60','manual','resume'],true)){throw new InvalidArgumentException('Neteisinga pauzė.');}
    if(!$orderingModuleActive){throw new InvalidArgumentException('Užsakymų internetu funkcija šiuo metu išjungta.');}
    $until=$action==='resume'?'':($action==='manual'?'manual':date('Y-m-d H:i:s',time()+((int)$action*60)));
    getDb()->beginTransaction();
    if(!globalOrderingEnabled(true)){getDb()->rollBack();http_response_code(403);throw new InvalidArgumentException('Užsakymai išjungti.');}
    dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$until,'paused_until']);
    getDb()->commit();adminRedirect('online.php','Pauzė atnaujinta.');
 }catch(InvalidArgumentException $e){$error=$e->getMessage();}
}
require dirname(__DIR__).'/includes/header.php';
?><main id="main-content" class="container"><h1>Internetinių užsakymų priėmimas</h1>
<?php if(!$orderingModuleActive): ?><p role="status">Užsakymų internetu funkcija šiuo metu išjungta.</p>
<?php else: ?><p role="status"><?php echo match(customerOrderingState()){'open'=>'Priimami','pause'=>'Laikinai pristabdyti','closed'=>'Ne darbo laikas','full'=>'Nėra galimų atsiėmimo laikų',default=>'Darbo laikas nepatvirtintas'};?></p><p>Laikina pauzė nepakeičia administratoriaus nustatytų darbo valandų ar bendro leidimo priimti užsakymus.</p>
<?php if($error):?><p role="alert"><?php echo escape($error);?></p><?php endif;?><form method="post" class="cart-actions"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>">
<?php foreach(['15'=>'Pristabdyti 15 min.','30'=>'Pristabdyti 30 min.','60'=>'Pristabdyti 60 min.','manual'=>'Pristabdyti iki rankinio įjungimo','resume'=>'Atnaujinti užsakymus'] as $value=>$label):?><button class="btn" name="pause" value="<?php echo $value;?>"><?php echo $label;?></button><?php endforeach;?></form>
<?php endif; ?></main><?php require dirname(__DIR__).'/includes/footer.php';?>
