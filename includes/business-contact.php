<?php
$values=dbStatement("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ('business_address','business_phone')")->fetchAll(PDO::FETCH_KEY_PAIR);
return [
 'address'=>$values['business_address'],
 'phone'=>$values['business_phone'],
 'phone_uri'=>dialNumber($values['business_phone']),
];
