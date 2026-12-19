<?php
require dirname(__DIR__).'/includes/admin-bootstrap.php';
requireRole();
require_once dirname(__DIR__).'/includes/schedule.php';
$pageTitle='Darbo laikas';
$days=[1=>'Pirmadienis',2=>'Antradienis',3=>'Trečiadienis',4=>'Ketvirtadienis',5=>'Penktadienis',6=>'Šeštadienis',7=>'Sekmadienis'];
$error='';
$slots=[];
for($i=0;$i<48;$i++) $slots[]=sprintf('%02d:%02d',intdiv($i,2),($i%2)*30);

function scheduleDate(string $value): DateTimeImmutable {
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if(!$date || $date->format('Y-m-d')!==$value || $value<'1000-01-01'){
        throw new InvalidArgumentException('Patikrinkite datą.');
    }
    return $date;
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        adminCheckToken();
        $action=adminText($_POST,'action',12);
        $closed=isset($_POST['is_closed'])?1:0;
        $opens=$closed?null:adminText($_POST,'opens',5,false);
        $closes=$closed?null:adminText($_POST,'closes',5,false);
        if($action!=='remove' && !$closed && (!in_array($opens,$slots,true) || !in_array($closes,$slots,true) || $opens>=$closes)){
            throw new InvalidArgumentException('Pasirinkite pradžią ir vėlesnę pabaigą kas pusvalandį.');
        }
        if($action==='weekly'){
            $weekday=cartInteger($_POST['weekday']??null,1,7);
            dbStatement('UPDATE opening_hours SET opens=?,closes=?,is_closed=? WHERE weekday=?',[$opens,$closes,$closed,$weekday]);
        }elseif(in_array($action,['exception','remove'],true)){
            $start=scheduleDate(adminText($_POST,'day',10));
            $until=adminText($_POST,'until',10,false);
            $end=$until===''?$start:scheduleDate($until);
            if($end<$start) throw new InvalidArgumentException('Pabaigos data negali būti ankstesnė už pradžią.');
            if($action==='remove'){
                dbStatement('DELETE FROM opening_exceptions WHERE day BETWEEN ? AND ?',[$start->format('Y-m-d'),$end->format('Y-m-d')]);
            }else{
                $note=adminText($_POST,'note',255,false);
                $pdo=getDb();
                $save=$pdo->prepare('INSERT INTO opening_exceptions(day,opens,closes,is_closed,note) VALUES (?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE opens=VALUES(opens),closes=VALUES(closes),is_closed=VALUES(is_closed),note=VALUES(note)');
                $pdo->beginTransaction();
                try{
                    for($date=$start;$date<=$end;$date=$date->modify('+1 day')){
                        $save->execute([$date->format('Y-m-d'),$opens,$closes,$closed,$note]);
                    }
                    $pdo->commit();
                }catch(Throwable $e){
                    $pdo->rollBack();
                    throw $e;
                }
            }
        }else{
            throw new InvalidArgumentException('Netinkamas veiksmas.');
        }
        adminRedirect('hours.php','Darbo laikas išsaugotas.');
    }catch(InvalidArgumentException $e){$error=$e->getMessage();}
}
$weekly=weeklySchedule();
$exceptions=scheduleExceptions();
$today=(int)date('N');
$token=escape(adminToken());
function timeFields(array $row,array $slots,string $prefix):void { ?>
<div class="hours-times">
<?php foreach(['opens'=>'Nuo','closes'=>'Iki'] as $field=>$label):?>
<div>
<label for="<?=$prefix.$field?>"><?=$label?></label>
<select id="<?=$prefix.$field?>" name="<?=$field?>">
<option value="">Pasirinkite</option>
<?php foreach($slots as $time):?>
<option value="<?=$time?>" <?=substr($row[$field]??'',0,5)===$time?'selected':''?>><?=$time?></option>
<?php endforeach;?>
</select>
</div>
<?php endforeach;?>
</div>
<label><input type="checkbox" name="is_closed" <?=!empty($row['is_closed'])?'checked':''?>> Nedirbame</label>
<?php }
require dirname(__DIR__).'/includes/header.php';?>
<main id="main-content" class="container hours-page">
<h1>Darbo laikas</h1>
<?php if($error):?><p role="alert"><?=escape($error)?></p><?php endif;?>
<h2>Įprastas savaitės grafikas</h2>
<p>Pasirinkite dieną, kad pakeistumėte jos darbo laiką visoms savaitėms.</p>
<div class="hours-week">
<?php foreach($days as $i=>$name):
    $row=$weekly[$i];
    $retry=$error && ($action??'')==='weekly' && ($_POST['weekday']??'')==(string)$i;
?>
<details <?=$retry?'open':''?>>
<summary class="hours-day" <?=$i===$today?'aria-current="date"':''?>>
<span><?=$name?></span><strong><?=escape(scheduleHours($row))?></strong><span>Redaguoti</span>
</summary>
<form method="post">
<input type="hidden" name="admin_token" value="<?=$token?>">
<input type="hidden" name="action" value="weekly">
<input type="hidden" name="weekday" value="<?=$i?>">
<?php timeFields($retry?$_POST:$row,$slots,'d'.$i.'-');?>
<button class="btn">Išsaugoti</button>
</form>
</details>
<?php endforeach;?>
</div>
<h2>Šventės ir kitos išimtys</h2>
<p>Išimtis galioja tik nurodytomis dienomis. Jai pasibaigus vėl galioja įprastas grafikas.</p>
<?php foreach($exceptions as $group):?>
<form method="post" class="hours-day">
<input type="hidden" name="admin_token" value="<?=$token?>">
<input type="hidden" name="action" value="remove">
<input type="hidden" name="day" value="<?=$group['start']?>">
<input type="hidden" name="until" value="<?=$group['end']?>">
<span><?=scheduleDates($group)?> <?=escape($group['hours']['note'])?></span>
<strong><?=escape(scheduleHours($group['hours']))?></strong>
<button class="btn">Atšaukti išimtį</button>
</form>
<?php endforeach;
$input=$error && ($action??'')==='exception'?$_POST:[];
?>
<form method="post" class="admin-form">
<h3>Pridėti arba pakeisti išimtį</h3>
<input type="hidden" name="admin_token" value="<?=$token?>">
<input type="hidden" name="action" value="exception">
<div class="hours-times">
<label>Nuo datos<input type="date" name="day" required value="<?=escape($input['day']??'')?>"></label>
<label>Iki datos (imtinai)<input type="date" name="until" value="<?=escape($input['until']??'')?>"></label>
</div>
<small>Vienai dienai pakanka pradžios datos. Pasirinkto laikotarpio ankstesnės išimtys bus pakeistos.</small>
<?php timeFields($input,$slots,'');?>
<label for="note">Vidinė pastaba (pvz., Kalėdos)</label>
<input id="note" name="note" maxlength="255" value="<?=escape($input['note']??'')?>">
<button class="btn">Išsaugoti išimtį</button>
</form>
</main>
<?php require dirname(__DIR__).'/includes/footer.php';?>
