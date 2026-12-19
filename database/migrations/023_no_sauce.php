<?php
return static function(PDO $pdo):void {
    $pdo->exec("INSERT INTO modifier_options (group_id,name,name_en,price_delta,sort_order)
        SELECT g.id,'Be padažo','No sauce',0,100
        FROM modifier_groups g
        WHERE g.name IN ('Pasirinkite padažą','Padažas')
          AND g.selection_type='SINGLE' AND g.min_selected=1
          AND NOT EXISTS (SELECT 1 FROM modifier_options o WHERE o.group_id=g.id AND o.name='Be padažo')");
};
