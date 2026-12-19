<?php
require dirname(__DIR__).'/includes/admin-bootstrap.php';
requireRole();
$pageTitle='Verslo nustatymai';
$error='';
$fields=['business_name'=>'Viešas pavadinimas','business_legal_name'=>'Juridinis / veiklos pavadinimas','business_code'=>'Įmonės kodas','business_address'=>'Atsiėmimo adresas','business_phone'=>'Telefonas','business_email'=>'El. paštas','business_vmvt'=>'VMVT numeris','business_internet_trade'=>'Internetinės prekybos veiklos informacija','minimum_prep'=>'Minimalus ruošimas (min.)','default_prep'=>'Įprastas ruošimas (min.)','slot_interval'=>'Intervalas (min.)','slot_capacity'=>'Užsakymų viename intervale','cutoff'=>'Iki uždarymo likus (min.)','retention_days'=>'Siūlomas saugojimo terminas dienomis (automatiškai netrinama)','hours_confirmed'=>'Darbo laikas patvirtintas (0/1)','menu_confirmed'=>'Meniu ir kainos patvirtinti (0/1)'];
$flow=$_SESSION['ordering_mode_flow']??'';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  adminCheckToken();
  $action=adminText($_POST,'mode_action',40);
  if($action==='save_settings'){
   $values=[];
   foreach($fields as $key=>$label){$value=adminText($_POST,$key,1000,false);
    if(!str_starts_with($key,'business_')){cartInteger($value,0,in_array($key,['hours_confirmed','menu_confirmed','allergens_confirmed'],true)?1:3650);}
    if(in_array($key,['minimum_prep','default_prep','slot_capacity','retention_days'],true) && (int)$value<1){throw new InvalidArgumentException('Reikšmė turi būti didesnė už nulį.');}
    if($key==='slot_interval' && !in_array((int)$value,[5,10,15,20,30,60],true)){throw new InvalidArgumentException('Intervalas: 5, 10, 15, 20, 30 arba 60.');}
    if($key==='business_email' && $value!=='' && !filter_var($value,FILTER_VALIDATE_EMAIL)){throw new InvalidArgumentException('Netinkamas el. paštas.');}
    if(in_array($key,['business_name','business_address','business_phone'],true) && $value===''){
        throw new InvalidArgumentException('Įrašykite viešą pavadinimą, adresą ir telefoną.');
    }
    if($key==='business_phone' && (!preg_match('/^\+?[0-9() .-]+$/D',$value) || !preg_match('/^\+?[0-9]{7,15}$/D',dialNumber($value)))){
        throw new InvalidArgumentException('Patikrinkite telefono numerį.');
    }
    $values[$key]=$value;
   }
   getDb()->beginTransaction();foreach($values as $key=>$value){dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',[$value,$key]);}getDb()->commit();
   adminRedirect('settings.php','Nustatymai išsaugoti.');
  }
  if($action==='activation_start'){
   if(globalOrderingEnabled()){throw new InvalidArgumentException('Užsakymai internetu jau aktyvuoti.');}
   $_SESSION['ordering_mode_flow']='intro';
  }elseif($action==='activation_begin'){
   if(globalOrderingEnabled() || ($_SESSION['ordering_mode_flow']??'')!=='intro'){throw new InvalidArgumentException('Aktyvavimo veiksmas nebegalioja. Pradėkite iš naujo.');}
   $_SESSION['ordering_mode_flow']='readiness';
  }elseif($action==='activation_readiness'){
   if(globalOrderingEnabled() || ($_SESSION['ordering_mode_flow']??'')!=='readiness'){throw new InvalidArgumentException('Aktyvavimo veiksmas nebegalioja. Pradėkite iš naujo.');}
   foreach(['ready_menu','ready_availability','ready_hours','ready_staff'] as $check){if(($_POST[$check]??'')!=='1'){throw new InvalidArgumentException('Prieš tęsdami patvirtinkite visus pasirengimo punktus.');}}
   dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key='hours_confirmed'");
   $_SESSION['ordering_mode_flow']='final';
  }elseif($action==='activation_confirm'){
   if(globalOrderingEnabled() || ($_SESSION['ordering_mode_flow']??'')!=='final'){throw new InvalidArgumentException('Aktyvavimo veiksmas nebegalioja. Pradėkite iš naujo.');}
   if(setting('hours_confirmed')!=='1'){throw new InvalidArgumentException('Prieš aktyvuojant patvirtinkite darbo laiką verslo ir užsakymų nustatymuose.');}
   if(($_POST['activation_word']??null)!=='ĮJUNGTI'){throw new InvalidArgumentException('Įveskite tiksliai „ĮJUNGTI“, kad patvirtintumėte aktyvavimą.');}
   getDb()->beginTransaction();
   dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',['1','online_enabled']);
   dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',['','paused_until']);
   getDb()->commit();
   unset($_SESSION['ordering_mode_flow']);
   adminRedirect('settings.php','Užsakymai internetu aktyvuoti.');
  }elseif($action==='deactivation_start'){
   if(!globalOrderingEnabled()){throw new InvalidArgumentException('Užsakymai internetu jau išjungti.');}
   $_SESSION['ordering_mode_flow']='deactivation';
  }elseif($action==='deactivation_confirm'){
   if(!globalOrderingEnabled() || ($_SESSION['ordering_mode_flow']??'')!=='deactivation'){throw new InvalidArgumentException('Išjungimo patvirtinimas nebegalioja.');}
   getDb()->beginTransaction();
   dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',['0','online_enabled']);
   dbStatement('UPDATE settings SET setting_value=? WHERE setting_key=?',['','paused_until']);
   getDb()->commit();
   unset($_SESSION['ordering_mode_flow']);
   adminRedirect('settings.php','Užsakymai internetu išjungti. Esami užsakymai išsaugoti.');
  }elseif($action==='cancel_mode_change'){
   unset($_SESSION['ordering_mode_flow']);
   $flow='';
  }else{throw new InvalidArgumentException('Neteisingas nustatymų veiksmas.');}
  $flow=$_SESSION['ordering_mode_flow']??'';
 }catch(InvalidArgumentException $e){$error=$e->getMessage();$flow=$_SESSION['ordering_mode_flow']??'';}
}
$onlineEnabled=globalOrderingEnabled();
require dirname(__DIR__).'/includes/header.php';
?>
<main id="main-content" class="container">
<h1><?php echo escape($pageTitle);?></h1>
<p>Tušti verslo laukai yra TODO: prieš viešą paleidimą pateikite ir patvirtinkite tikrus duomenis.</p>
<p><a href="<?php echo escape(siteUrl('admin/hours.php'));?>">Darbo laikas ir išimtys</a> · <a href="<?php echo escape(siteUrl('admin/staff.php'));?>">Darbuotojai</a></p>
<?php if($error):?><p role="alert"><?php echo escape($error);?></p><?php endif;?>
<section aria-labelledby="ordering-mode-title">
<h2 id="ordering-mode-title">Užsakymai internetu</h2>
<p><strong><?php echo $onlineEnabled?'AKTYVUOTA':'NEAKTYVUOTA';?></strong></p>
<p><?php echo $onlineEnabled?'Klientai gali pateikti užsakymus pagal darbo laiką, prieinamumą ir laikinų pauzių nustatymus.':'Svetainė šiuo metu veikia kaip skaitmeninis meniu. Klientai negali pateikti užsakymų.';?></p>
<?php if(!$onlineEnabled && $flow==='intro'): ?>
<p>Įjungus šią funkciją klientai galės pateikti realius užsakymus per svetainę.</p><p>Prieš aktyvuojant įsitikinkite, kad meniu, kainos, produktų prieinamumas ir darbo laikas yra teisingi.</p>
<form method="post" class="cart-actions"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>"><button class="btn btn-secondary" type="submit" name="mode_action" value="cancel_mode_change">Atšaukti</button><button class="btn" type="submit" name="mode_action" value="activation_begin">Tęsti</button></form>
<?php elseif(!$onlineEnabled && $flow==='readiness'): ?>
<h3>Patvirtinkite prieš įjungdami užsakymus:</h3>
<p><a href="<?=escape(siteUrl('admin/hours.php'))?>" target="_blank" rel="noopener">Peržiūrėti darbo laiką ir išimtis ↗</a></p>
<p>Paspaudus „Tęsti aktyvavimą“ darbo laikas bus pažymėtas kaip patvirtintas. Užsakymai dar nebus įjungti.</p>
<form method="post" class="admin-form"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>"><input type="hidden" name="mode_action" value="activation_readiness">
<?php foreach(['ready_menu'=>'Meniu ir kainos yra atnaujintos','ready_availability'=>'Produktų ir pasirinkimų prieinamumas yra teisingas','ready_hours'=>'Darbo laikas nustatytas teisingai','ready_staff'=>'Darbuotojai pasiruošę priimti internetinius užsakymus'] as $key=>$label):?><label><input type="checkbox" name="<?php echo $key;?>" value="1" required> <?php echo escape($label);?></label><?php endforeach;?>
<button class="btn" type="submit">Tęsti aktyvavimą</button></form><form method="post"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>"><button class="btn btn-secondary" type="submit" name="mode_action" value="cancel_mode_change">Atšaukti</button></form>
<?php elseif(!$onlineEnabled && $flow==='final'): ?>
<h3>Ar tikrai įjungti užsakymus internetu?</h3><p>Po aktyvavimo klientai galės pateikti užsakymus, kurie bus matomi darbuotojų užsakymų valdymo sistemoje.</p>
<form method="post" class="admin-form"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>"><input type="hidden" name="mode_action" value="activation_confirm">
<label for="activation_word">Įveskite ĮJUNGTI, kad patvirtintumėte</label><input id="activation_word" name="activation_word" maxlength="20" autocomplete="off" required>
<button class="btn" type="submit">Patvirtinti ir įjungti</button></form><form method="post"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>"><button class="btn btn-secondary" type="submit" name="mode_action" value="cancel_mode_change">Atšaukti</button></form>
<?php elseif(!$onlineEnabled): ?>
<form method="post"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>"><input type="hidden" name="mode_action" value="activation_start"><button class="btn" type="submit">Pradėti užsakymų aktyvavimą</button></form>
<?php elseif($flow==='deactivation'): ?>
<p>Išjungus šią funkciją naujų užsakymų pateikti nebebus galima.</p><p>Esami užsakymai nebus ištrinti ir darbuotojai galės juos užbaigti.</p>
<form method="post" class="cart-actions"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>"><button class="btn btn-secondary" type="submit" name="mode_action" value="cancel_mode_change">Atšaukti</button><button class="btn" type="submit" name="mode_action" value="deactivation_confirm">Išjungti užsakymus</button></form>
<?php else: ?>
<p><a class="btn" href="<?php echo escape(siteUrl('admin/online.php'));?>">Laikinai pristabdyti užsakymus</a></p>
<form method="post"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>"><input type="hidden" name="mode_action" value="deactivation_start"><button class="btn btn-secondary" type="submit">Išjungti užsakymų internetu funkciją</button></form>
<?php endif; ?>
</section>
<h2>Verslo ir užsakymų nustatymai</h2>
<p>Viešas pavadinimas, atsiėmimo adresas ir telefonas rodomi svetainėje. Pagal adresą atidaromas žemėlapis.</p>
<form method="post" class="admin-form"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken());?>"><input type="hidden" name="mode_action" value="save_settings">
<?php foreach($fields as $key=>$label):?><label for="<?php echo $key;?>"><?php echo escape($label);?></label><input id="<?php echo $key;?>" name="<?php echo $key;?>" value="<?php echo escape($error && ($action??'')==='save_settings' && is_string($_POST[$key]??null)?$_POST[$key]:setting($key));?>" maxlength="1000"><?php endforeach;?>
<button class="btn">Išsaugoti nustatymus</button></form>
</main>
<?php require dirname(__DIR__).'/includes/footer.php';?>
