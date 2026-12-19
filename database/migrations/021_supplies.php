<?php
return static function(PDO $pdo):void {
    $groups=[
        'Išsinešimo pakuotės'=>[
            'Mažos išsinešimo dėžutės','Vidutinės išsinešimo dėžutės','Didelės išsinešimo dėžutės',
            'Padažų indeliai','Indelių dangteliai','Išsinešimo maišeliai'
        ],
        'Vienkartiniai įrankiai ir priemonės'=>['Šakutės','Peiliai','Šaukštai','Servetėlės','Puodeliai'],
        'Gėrimai ir priedai'=>['Vanduo'],
    ];
    $insert=$pdo->prepare('INSERT INTO stock_resources(name,category) VALUES (?,?) ON DUPLICATE KEY UPDATE id=id');
    foreach($groups as $category=>$names){
        foreach($names as $name)$insert->execute([$name,$category]);
    }
};
