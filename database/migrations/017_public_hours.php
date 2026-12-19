<?php
return static function(PDO $pdo):void {
    // Replace only the initial closed week or the known unconfirmed local schedule.
    $pdo->exec("UPDATE opening_hours SET opens='11:00', closes=IF(weekday=7,'19:00','20:30'), is_closed=0
        WHERE (SELECT setting_value FROM settings WHERE setting_key='hours_confirmed')='0'
        AND (SELECT COUNT(*) FROM opening_hours WHERE
            (is_closed=1 AND opens IS NULL AND closes IS NULL)
            OR (weekday=2 AND is_closed=0 AND opens='04:00:00' AND closes='04:12:00'))=7");
};
