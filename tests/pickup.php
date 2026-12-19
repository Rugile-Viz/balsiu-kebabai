<?php
require __DIR__.'/bootstrap.php';
openTestKitchen();
date_default_timezone_set('Europe/Vilnius');
$pdo=getDb(); $pdo->beginTransaction();
dbStatement("UPDATE pickup_slots SET reserved=0");
try {
    dbStatement("UPDATE settings SET setting_value='1' WHERE setting_key IN ('online_enabled','hours_confirmed','slot_capacity')");
    dbStatement("UPDATE opening_hours SET opens='00:00:00',closes='23:59:00',is_closed=0");
    $time=(new DateTimeImmutable('tomorrow 12:00'))->format('Y-m-d H:i:s');
    dbStatement('UPDATE pickup_slots SET reserved=0 WHERE starts_at=?',[$time]);
    reservePickup($time);
    try { reservePickup($time); throw new RuntimeException('Full slot accepted'); } catch(InvalidArgumentException $expected) {}
    foreach(['ASAP','30','40','50'] as $choice){$relative=relativePickupTime($choice);validatePickup($relative,false);}
    foreach(['','60','tomorrow'] as $choice){try{relativePickupTime($choice);throw new RuntimeException('Invalid relative choice accepted');}catch(InvalidArgumentException $expected){}}
    $bucket=pickupCapacityBucket((new DateTimeImmutable())->modify('+60 minutes'));
    $a=$bucket->modify('+1 minute')->format('Y-m-d H:i:s');$b=$bucket->modify('+2 minutes')->format('Y-m-d H:i:s');
    dbStatement('UPDATE pickup_slots SET reserved=0 WHERE starts_at=?',[$bucket->format('Y-m-d H:i:s')]);
    reservePickup($a,true);
    try{reservePickup($b,true);throw new RuntimeException('Relative choices bypass shared capacity');}catch(InvalidArgumentException $expected){}
    dbStatement("UPDATE settings SET setting_value='0' WHERE setting_key='online_enabled'");
    try { reservePickup($time); throw new RuntimeException('Ordering disabled accepted'); } catch(InvalidArgumentException $expected) {}
    dbStatement('UPDATE opening_hours SET is_closed=1');
    try { validatePickup(new DateTimeImmutable($time)); throw new RuntimeException('Closed accepted'); } catch(InvalidArgumentException $expected) {}
    echo "PASS: capacity, four relative choices, invalid choices, shared bucket capacity, online off, closed hours; rolled back\n";
} finally { $pdo->rollBack(); }
