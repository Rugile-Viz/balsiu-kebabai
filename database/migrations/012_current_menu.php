<?php
/** Owner's 2026-11-01 brief supersedes the older supplied-menu prices.
 * Existing records/history are retained; obsolete sample/combination cards are hidden.
 */
return function(PDO $pdo):void {
 $pdo->beginTransaction();
 try {
  $run=function(string $sql,array $args=[])use($pdo){$q=$pdo->prepare($sql);$q->execute($args);return $q;};
  $categories=[];
  foreach([['Kebabai lavaše','Kebab Wraps'],['Patiekalai lėkštėje','Plate Meals'],['Užkandžiai','Snacks'],['Skrudintos bulvytės','Fries'],['Gėrimai','Drinks']] as $i=>[$lt,$en]){
   $id=$run('SELECT id FROM categories WHERE name=? ORDER BY id LIMIT 1',[$lt])->fetchColumn();
   if(!$id){$run('INSERT INTO categories(name,sort_order) VALUES (?,?)',[$lt,$i+1]);$id=$pdo->lastInsertId();}
   $run('UPDATE categories SET name_en=?,sort_order=? WHERE id=?',[$en,$i+1,$id]);$categories[$i]=(int)$id;
  }
  $groups=[];
  $group=function(string $key,string $lt,string $en,string $type,int $min,int $max,array $options,int $sort)use(&$groups,$run,$pdo){
   // One transaction and migration tracking prevent duplicate new groups on restart.
   $run('INSERT INTO modifier_groups(name,name_en,selection_type,min_selected,max_selected,sort_order) VALUES (?,?,?,?,?,?)',[$lt,$en,$type,$min,$max,$sort]);
   $id=(int)$pdo->lastInsertId();$groups[$key]=$id;
   foreach($options as $i=>$option){$run('INSERT INTO modifier_options(group_id,name,name_en,price_delta,sort_order) VALUES (?,?,?,?,?)',[$id,$option[0],$option[1],$option[2],$i]);}
  };
  $sauces=[['Česnakinis','Garlic',0],['Pikantiškas','Spicy',0],['Aštrus','Hot',0],['Pomidorų','Tomato',0],['Saldžiarūgštis čili','Sweet & Sour Chilli',0],['Garstyčių','Mustard',0],["Mix'as",'Mixed Sauces',0]];
  $group('sauce','Pasirinkite padažą','Choose sauce','SINGLE',1,1,$sauces,20);
  $friesSauce=[['Be padažo','No sauce',0]];foreach($sauces as $s){$friesSauce[]=[$s[0],$s[1],0.80];}
  $group('fries-sauce','Padažas','Sauce','SINGLE',1,1,$friesSauce,20);
  foreach(['wrap'=>0.40,'plate'=>0.50,'soup'=>0.30,'loaded'=>0.50] as $key=>$delta){
   $group('meat-'.$key,'Pasirinkite mėsą','Choose meat','SINGLE',1,1,[['Kiaulienos kebabo mėsa','Pork kebab meat',0],['Vištienos kebabo mėsa','Chicken kebab meat',$delta],['Jautienos kebabo mėsa','Beef kebab meat',$delta]],10);
  }
  $group('stix','Stix','Stix','MULTIPLE',0,1,[['Stix (traškučiai)','Stix (crispy topping)',0.60]],30);
  $group('extras','Papildomai','Extras','MULTIPLE',0,9,[['Kiaulienos kebabo mėsa 50 g','Pork kebab meat 50 g',1.30],['Vištienos kebabo mėsa 50 g','Chicken kebab meat 50 g',1.50],['Jautienos kebabo mėsa 50 g','Beef kebab meat 50 g',1.50],['Kepsnys 1 vnt.','Chicken cutlet 1 pc',1.50],['Sūris','Cheese',1.00],['Pieniška dešrelė 1 vnt.','Milk sausage 1 pc',1.00],['Jalapenai','Jalapeños',0.60],['Marinuoti agurkai','Pickled cucumber',0.50],['Papildomas padažas','Extra sauce',0.80]],40);
  $group('drink','Pasirinkite gėrimą','Choose drink','SINGLE',1,1,[['Kava','Coffee',0.20],['Kava 3 in 1','3-in-1 Coffee',0.20],['Arbata','Tea',0]],10);
  $group('cream','Priedas gėrimui','Drink extra','MULTIPLE',0,1,[['Grietinėlė','Cream',0.30]],30);
  $wrapLt='Tarkuoti kopūstai, pomidorai, agurkai, marinuoti agurkėliai, pasirinkta kebabo mėsa ir padažas.';
  $wrapEn='Shredded cabbage, tomatoes, cucumber, pickled cucumber, your choice of kebab meat and sauce.';
  $plateLt='Su bulvytėmis (200 g), daržovėmis (180 g) ir pasirinktu padažu.';
  $plateEn='Served with fries (200 g), vegetables (180 g) and your choice of sauce.';
  // key, reusable old key, category, LT, EN, base price, large price/null, image, groups, description LT/EN
  $rows=[
   ['wrap','supplied-10-0',0,'Kebabas lavaše','Kebab Wrap',5.20,5.80,'kiauliena_kebabas_lavase.png',['meat-wrap','sauce','stix','extras'],$wrapLt,$wrapEn],
   ['wrap-cheese','supplied-10-4',0,'Vegetariškas su sūriu','Vegetarian Kebab with Cheese',4.80,5.40,'surio_kebabas_lavase.png',['sauce','extras'],'Vegetariškas kebabas su sūriu, daržovėmis ir pasirinktu padažu.','Vegetarian kebab with cheese, vegetables and your choice of sauce.'],
   ['wrap-pops',null,0,'Su vištienos rutuliukais (popsais)','Kebab with Chicken Pops',6.20,6.80,'popsai_kebabas_labase.png',['sauce','extras'],'Su vištienos popsais, daržovėmis ir pasirinktu padažu.','With chicken pops, vegetables and your choice of sauce.'],
   ['wrap-falafel',null,0,'Su falafeliais','Kebab with Falafel',5.40,6.00,'falafeliu_kebabas_lavase.png',['sauce','extras'],'Su falafeliais, daržovėmis ir pasirinktu padažu.','With falafel, vegetables and your choice of sauce.'],
   ['wrap-sticks',null,0,'Su gruzdintomis sūrio lazdelėmis','Kebab with Fried Cheese Sticks',5.40,6.00,'surio_lazdeles_kebabas_lavase.png',['sauce','extras'],'Su gruzdintomis sūrio lazdelėmis, daržovėmis ir padažu.','With fried cheese sticks, vegetables and sauce.'],
   ['plate','supplied-11-0',1,'Kebabas lėkštėje','Kebab Plate',6.30,null,'kebabas_leksteje.png',['meat-plate','sauce','extras'],$plateLt,$plateEn],
   ['plate-fillet','supplied-11-2',1,'Vištienos vidinės filė kepsneliai','Chicken Fillet Bites',6.80,null,'vistienos_file_kepsneliai_leksteje.png',['sauce','extras'],$plateLt,$plateEn],
   ['plate-pops','supplied-11-3',1,'Vištienos rutuliukai (popsai)','Chicken Pops',6.30,null,'popsai_leksteje.png',['sauce','extras'],$plateLt,$plateEn],
   ['plate-falafel',null,1,'Falafeliai','Falafel',6.30,null,'falafeliai_leksteje.png',['sauce','extras'],$plateLt,$plateEn],
   ['plate-schnitzel','supplied-11-5',1,'Vištienos kepsnys su kumpiu ir sūriu','Chicken Schnitzel with Ham and Cheese',5.80,null,'vistienos_kepsnys_su_kumpiu_ir_suriu_leksteje.png',['sauce','extras'],$plateLt,$plateEn],
   ['plate-wings','supplied-11-4',1,'Vištienos sparneliai – petukai','Chicken Wings',6.30,null,'sparneliai_leksteje.png',['sauce','extras'],$plateLt,$plateEn],
   ['plate-sausages','supplied-11-7',1,'Pieniškos dešrelės 2 vnt.','Milk Sausages – 2 pcs',5.50,null,'desreles_lekstele.png',['sauce','extras'],$plateLt,$plateEn],
   ['chebureki','supplied-12-0',2,'Mini čeburekiukai','Mini Chebureki',4.20,5.70,'miini_ceburekiukai.png',['sauce'],'Su pasirinktu padažu.','With your choice of sauce.'],
   ['dumplings','supplied-12-1',2,'Koldūnai su kiauliena','Pork Dumplings',4.20,5.70,'koldunai_kiauliena.png',['sauce'],'Su pasirinktu padažu.','With your choice of sauce.'],
   ['gyoza','supplied-12-2',2,'Koldūnai su vištiena (kinietiški)','Chicken Gyoza',4.20,5.70,'vistienos_koldunai.png',['sauce'],'Su pasirinktu padažu.','With your choice of sauce.'],
   ['spring-rolls','supplied-12-6',2,'Spring Rolls – 10 vnt.','Vegetable Spring Rolls – 10 pcs',4.00,null,'springrols.png',['sauce'],'Su daržovėmis ir padažu.','Vegetable spring rolls with sauce.'],
   ['cheese-sticks',null,2,'Gruzdintos sūrio lazdelės','Fried Cheese Sticks',4.50,null,'surio_lazdeles.png',[],'',''],
   ['hot-dog','supplied-12-3',2,'Dešrainis','Hot Dog',2.40,null,'desrainis.png',[],'',''],
   ['soup','supplied-12-4',2,'Sriuba su kebabo mėsa','Instant Noodle Soup with Kebab Meat',2.70,null,'sriuba.png',['meat-soup'],'Greitai paruošiami makaronai su pasirinkta kebabo mėsa.','Instant noodles with your choice of kebab meat.'],
   ['fries','supplied-13-1',3,'Skrudintos bulvytės','Fries',2.30,3.80,'bulvytes.png',['fries-sauce'],'Mažos – 200 g. Didelės – 400 g.','Small – 200 g. Large – 400 g.'],
   ['fries-cone',null,3,'Skrudintos bulvytės ragelyje','Fries in a Cone',2.20,null,'bulvytes_ragelyje.png',[],'150 g.','150 g.'],
   ['fries-meat','supplied-13-2',3,'Bulvytės su kebabo mėsa','Fries with Kebab Meat',5.10,null,'bulvytes+mesa.png',['meat-loaded','sauce','extras'],'Su pasirinkta kebabo mėsa ir padažu.','With your choice of kebab meat and sauce.'],
   ['fries-wings','supplied-13-4',3,'Bulvytės su vištienos sparneliais','Fries with Chicken Wings',5.10,null,'bulvytes+sparneliai.png',['sauce'],'Su pasirinktu padažu.','With your choice of sauce.'],
   ['fries-pops','supplied-13-5',3,'Bulvytės su vištienos rutuliukais – popsais','Fries with Chicken Pops',5.10,null,'bulvytes+popsai.png',['sauce'],'Su pasirinktu padažu.','With your choice of sauce.'],
   ['fries-falafel',null,3,'Bulvytės su falafeliais','Fries with Falafel',5.10,null,'bulvytes+falafeliai.png',['sauce'],'Su pasirinktu padažu.','With your choice of sauce.'],
   ['hot-drink','supplied-14-0',4,'Šiltas gėrimas','Hot Drink',1.00,null,'siltas_gerimas.png',['drink','cream'],'Kava, kava 3 in 1 arba arbata.','Coffee, 3-in-1 coffee or tea.'],
  ];
  // Hide the old supplied combinations and six original sample products; never delete historical rows.
  $run("UPDATE products SET is_active=0 WHERE menu_key LIKE 'supplied-%' OR (menu_key IS NULL AND name IN ('Klasikinis kebabas','Čili kebabas','Frikadelės','Krosnių bulvės','Coca-Cola','Vanduo'))");
  foreach($rows as $i=>$r){
   [$key,$old,$category,$lt,$en,$price,$large,$image,$assigned]=$r;
   $id=$old?$run('SELECT id FROM products WHERE menu_key=? ORDER BY id LIMIT 1',[$old])->fetchColumn():false;
   if(!$id){$run('INSERT INTO products(category_id,name,price) VALUES (?,?,?)',[$categories[$category],$lt,$price]);$id=$pdo->lastInsertId();}
   $run('UPDATE products SET category_id=?,name=?,name_en=?,description=?,description_en=?,price=?,image=?,menu_key=?,sort_order=?,is_active=1 WHERE id=?',[$categories[$category],$lt,$en,$r[9],$r[10],$price,$image,'current-'.$key,$i,$id]);
   $run('DELETE FROM product_modifier_groups WHERE product_id=?',[$id]);
   foreach($assigned as $g){$run('INSERT INTO product_modifier_groups(product_id,group_id) VALUES (?,?)',[$id,$groups[$g]]);}
   if($large!==null){
    foreach([['Mažas','Small',$price],['Didelis','Large',$large]] as $sort=>$v){
     if($key==='fries'){$v[0]=$sort?'Didelės – 400 g':'Mažos – 200 g';$v[1]=$sort?'Large – 400 g':'Small – 200 g';}
     $vid=$run('SELECT id FROM product_variants WHERE product_id=? ORDER BY sort_order,id LIMIT 1 OFFSET '.$sort,[$id])->fetchColumn();
     if($vid){$run('UPDATE product_variants SET name=?,name_en=?,price=?,sort_order=?,is_active=1 WHERE id=?',[$v[0],$v[1],$v[2],$sort+1,$vid]);}
     else{$run('INSERT INTO product_variants(product_id,name,name_en,price,sort_order) VALUES (?,?,?,?,?)',[$id,$v[0],$v[1],$v[2],$sort+1]);}
    }
   }
  }
  // A new physical-menu revision requires re-confirmation, without altering hours or the global switch.
  $run("UPDATE settings SET setting_value='0' WHERE setting_key='menu_confirmed'");
  $pdo->commit();
 }catch(Throwable $e){if($pdo->inTransaction()){$pdo->rollBack();}throw $e;}
};
