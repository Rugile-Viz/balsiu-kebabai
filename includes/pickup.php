<?php
function setting(string $key, string $default=''): string {
    $value=dbStatement('SELECT setting_value FROM settings WHERE setting_key=?',[$key])->fetchColumn();
    return $value===false ? $default : $value;
}
function globalOrderingEnabled(bool $lock=false): bool {
    $value=dbStatement('SELECT setting_value FROM settings WHERE setting_key=?'.($lock?' FOR UPDATE':''),['online_enabled'])->fetchColumn();
    return $value==='1';
}
function orderingState(bool $lock=false): string {
    $rows=dbStatement('SELECT setting_key,setting_value FROM settings ORDER BY setting_key'.($lock?' FOR UPDATE':''))->fetchAll(PDO::FETCH_KEY_PAIR);
    if (($rows['online_enabled']??'0')!=='1') { return 'off'; }
    $until=$rows['paused_until']??'';
    if ($until==='manual' || ($until!=='' && strtotime($until)>time())) { return 'pause'; }
    return ($rows['hours_confirmed']??'0')==='1'?'open':'unconfirmed';
}
function orderingEnabled(bool $lock=false): bool {
    return orderingState($lock)==='open';
}
function withinOrderingHours(): bool {
    $now=new DateTimeImmutable();
    $hours=pickupHours($now);
    return $hours && $now>=$hours[0] && $now<$hours[1];
}
function customerOrderingState(): string {
    static $state;
    if(isset($state)){return $state;}
    $state=orderingState();
    if($state!=='open'){return $state;}
    if(!withinOrderingHours()){return $state='closed';}
    try { relativePickupTime('ASAP'); }
    catch(InvalidArgumentException $e){return $state='full';}
    return $state;
}
function orderingNotice(): string {
    $state=customerOrderingState();
    if($state==='open'){return '';}
    if($state==='pause'){
        $until=setting('paused_until');
        if($until!=='manual' && strtotime($until)>time()){
            return t('ordering.resume',['time'=>date('m-d H:i',strtotime($until))]);
        }
    }
    if($state==='closed'){
        $now=new DateTimeImmutable();
        for($i=0;$i<=7;$i++){
            $hours=pickupHours($now->modify("+$i days"));
            if($hours && $hours[0]>$now){return t('ordering.next',['time'=>$hours[0]->format('m-d H:i')]);}
        }
    }
    return t('ordering.'.$state);
}
function pickupHours(DateTimeImmutable $day): ?array {
    $row=dbStatement('SELECT opens,closes,is_closed FROM opening_exceptions WHERE day=?',[$day->format('Y-m-d')])->fetch();
    if (!$row) { $row=dbStatement('SELECT opens,closes,is_closed FROM opening_hours WHERE weekday=?',[$day->format('N')])->fetch(); }
    if (!$row || $row['is_closed'] || !$row['opens'] || !$row['closes']) { return null; }
    return [$day->setTime(...array_map('intval',explode(':',$row['opens']))),$day->setTime(...array_map('intval',explode(':',$row['closes'])))];
}
function validatePickup(DateTimeImmutable $time,bool $aligned=true):void {
    $now=new DateTimeImmutable();
    $hours=pickupHours($time);
    $interval=max(1,(int)setting('slot_interval','15'));
    if (!$hours || $time<$now->modify('+'.max(1,(int)setting('minimum_prep','20')).' minutes') || $time>$now->modify('+7 days')
        || $time<$hours[0] || $time>$hours[1]->modify('-'.max(0,(int)setting('cutoff','30')).' minutes')
        || ($aligned && (((int)$time->format('H')*60+(int)$time->format('i'))%$interval)!==0) || $time->format('s')!=='00') {
        throw new InvalidArgumentException('Pasirinkite galimą atsiėmimo intervalą darbo metu.');
    }
}
function reservePickup(string $value,bool $relative=false):void {
    if (!getDb()->inTransaction()) { throw new LogicException('Reservation requires transaction'); }
    if (!orderingEnabled(true) || !withinOrderingHours()) { throw new InvalidArgumentException('Internetiniai užsakymai šiuo metu laikinai nepriimami.'); }
    $time=new DateTimeImmutable($value);
    validatePickup($time,!$relative);
    if($relative){$time=pickupCapacityBucket($time);}
    $value=$time->format('Y-m-d H:i:s');
    dbStatement('INSERT IGNORE INTO pickup_slots(starts_at) VALUES (?)',[$value]);
    $slot=dbStatement('SELECT id,reserved FROM pickup_slots WHERE starts_at=? FOR UPDATE',[$value])->fetch();
    if ((int)$slot['reserved']>=max(1,(int)setting('slot_capacity','5'))) { throw new InvalidArgumentException('Šis atsiėmimo intervalas jau pilnas. Pasirinkite kitą.'); }
    dbStatement('UPDATE pickup_slots SET reserved=reserved+1 WHERE id=?',[$slot['id']]);
}
function pickupCapacityBucket(DateTimeImmutable $time):DateTimeImmutable {
    $interval=max(1,(int)setting('slot_interval','15'));
    $minutes=(int)$time->format('H')*60+(int)$time->format('i');
    $minutes=intdiv($minutes,$interval)*$interval;
    return $time->setTime(intdiv($minutes,60),$minutes%60,0);
}
function relativePickupTime(string $choice):DateTimeImmutable {
    if(!in_array($choice,['ASAP','30','40','50'],true)){throw new InvalidArgumentException(t('pickup.choose'));}
    $now=new DateTimeImmutable();
    $base=$now->setTime((int)$now->format('H'),(int)$now->format('i'),0)->modify('+1 minute');
    $lead=max(1,(int)setting('minimum_prep','20'));
    $start=$choice==='ASAP'?$lead:(int)$choice;
    $end=$choice==='ASAP'?50:$start;
    if($start>50){throw new InvalidArgumentException(t('pickup.unavailable'));}
    for($minutes=$start;$minutes<=$end;$minutes++){
        $time=$base->modify('+'.$minutes.' minutes');
        try{validatePickup($time,false);}catch(InvalidArgumentException $e){continue;}
        $reserved=(int)dbStatement('SELECT reserved FROM pickup_slots WHERE starts_at=?',[pickupCapacityBucket($time)->format('Y-m-d H:i:s')])->fetchColumn();
        if($reserved<max(1,(int)setting('slot_capacity','5'))){return $time;}
    }
    throw new InvalidArgumentException(t('pickup.unavailable'));
}
