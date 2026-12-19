<?php
require_once dirname(__DIR__).'/includes/admin-bootstrap.php';
$orderingActive=globalOrderingEnabled();
$isAdmin=$_SESSION['staff_role']==='ADMIN';
$pageTitle='Darbo vieta';
$daily=[];
if($orderingActive || hasActiveOrders()){
    $daily['orders.php']=[$orderingActive?'Užsakymai':'Baigti esamus užsakymus','Priimti užsakymą, nurodyti laiką ar patvirtinti apmokėjimą.'];
}elseif($isAdmin){
    $daily['orders.php']=['Užsakymų istorija','Peržiūrėti ankstesnius užsakymus.'];
}
$daily['availability.php']=['Atsargos ir prieinamumas','Keisti atsargų būsenas ir matyti, ką papildyti.'];
if($orderingActive){
    $daily['online.php']=['Užsakymų pauzė','Laikinai pristabdyti arba atnaujinti priėmimą.'];
}
$sections=['Kasdienis darbas'=>$daily];
if($isAdmin){
    $sections['Meniu']=[
        'resources.php'=>['Atsargų valdymas','Pridėti atsargas ir susieti su meniu.'],
        'products.php'=>['Produktai ir kainos','Keisti patiekalus, aprašymus ir nuotraukas.'],
        'categories.php'=>['Kategorijos','Tvarkyti meniu skyrius ir jų eilę.'],
        'catalog.php'=>['Dydžiai ir priedai','Keisti pasirinkimus, jų grupes ir kainas.'],
        'relations.php'=>['Alergenai','Pažymėti alergenus ir patvirtinti sudėtį.'],
    ];
    $sections['Valdymas']=[
        'staff.php'=>['Darbuotojų paskyros','Pridėti darbuotoją, keisti slaptažodį ar prieigą.'],
        'hours.php'=>['Darbo laikas','Nustatyti priėmimo valandas ir išimtis.'],
        'settings.php'=>['Nustatymai','Įjungti užsakymus internetu ar keisti verslo duomenis.'],
    ];
}
require dirname(__DIR__).'/includes/workspace.php';
