<?php
function scheduleHours(array $row): string {
    if ($row['is_closed']) return t('hours.closed');
    return substr($row['opens'],0,5).'–'.substr($row['closes'],0,5);
}

function weeklySchedule(): array {
    return array_column(dbStatement('SELECT * FROM opening_hours ORDER BY weekday')->fetchAll(PDO::FETCH_ASSOC),null,'weekday');
}

function scheduleExceptions(): array {
    $rows=dbStatement('SELECT * FROM opening_exceptions WHERE day>=? ORDER BY day',[date('Y-m-d')]);
    $groups=[];
    foreach($rows->fetchAll(PDO::FETCH_ASSOC) as $row){
        $day=$row['day'];
        unset($row['day']);
        $last=array_key_last($groups);
        if($last!==null && $groups[$last]['hours']===$row && $groups[$last]['end']===date('Y-m-d',strtotime($day.' -1 day'))){
            $groups[$last]['end']=$day;
        }else{
            $groups[]=['start'=>$day,'end'=>$day,'hours'=>$row];
        }
    }
    return $groups;
}

function scheduleDates(array $group): string {
    return $group['start'].($group['end']===$group['start']?'':' – '.$group['end']);
}
