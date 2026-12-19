<?php
require __DIR__.'/bootstrap.php';
function accountCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
$marker='staff-ui-'.bin2hex(random_bytes(5));$secret=bin2hex(random_bytes(16));$adminId=null;$staffId=null;
$admin=curl_init();$staff=curl_init();foreach([$admin,$staff] as $c)curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>10]);
function accountRequest($c,string $path,?array $post=null):string{curl_setopt_array($c,[CURLOPT_URL=>TEST_BASE_URL.$path,CURLOPT_POST=>$post!==null]);if($post!==null)curl_setopt($c,CURLOPT_POSTFIELDS,http_build_query($post));$s=curl_exec($c);if(!is_string($s))throw new RuntimeException('HTTP failed');return $s;}
function accountToken(string $html):string{if(!preg_match('/name="admin_token" value="([a-f0-9]+)"/',$html,$m))throw new RuntimeException('Missing CSRF');return $m[1];}
try{
 dbStatement("INSERT INTO staff_users(username,password_hash,role) VALUES(?,?,'ADMIN')",[$marker,password_hash($secret,PASSWORD_DEFAULT)]);$adminId=(int)getDb()->lastInsertId();
 $html=accountRequest($admin,'admin/login.php');accountCheck(str_contains($html,'Darbuotojo prisijungimas') && str_contains($html,'Dar neturite paskyros?'),'Employee login and account instructions');
 $html=accountRequest($admin,'admin/login.php',['admin_token'=>accountToken($html),'username'=>$marker,'password'=>$secret]);
 accountCheck(str_contains($html,'Darbuotojų paskyros') && str_contains($html,'admin/staff.php'),'ADMIN sees account management');
 $html=accountRequest($admin,'admin/staff.php');$csrf=accountToken($html);
 if(in_array('--browser',$argv,true)){
    putenv('TEST_ACCOUNT_NAME='.$marker);
    putenv('TEST_ACCOUNT_PASSWORD='.$secret);
    try{
        passthru('node tests/staff-browser.mjs',$code);
        accountCheck($code===0,'Browser staff account workflow');
    }finally{
        dbStatement('DELETE FROM staff_users WHERE username IN (?,?)',[$marker.'-ui',$marker.'-ui2']);
        putenv('TEST_ACCOUNT_NAME');
        putenv('TEST_ACCOUNT_PASSWORD');
    }
 }
 $form=['admin_token'=>$csrf,'id'=>'0','username'=>$marker.'-worker','password'=>$secret,'role'=>'STAFF','is_active'=>'1'];
 accountRequest($admin,'admin/staff.php',$form);
 $row=dbStatement('SELECT * FROM staff_users WHERE username=?',[$form['username']])->fetch();$staffId=$row?(int)$row['id']:null;
 accountCheck($row && $row['role']==='STAFF' && $row['password_hash']!==$secret && password_verify($secret,$row['password_hash']),'ADMIN UI saves real STAFF account with password hash');
 $html=accountRequest($staff,'admin/login.php');$html=accountRequest($staff,'admin/login.php',['admin_token'=>accountToken($html),'username'=>$form['username'],'password'=>$secret]);
 accountCheck(str_contains($html,'Darbo vieta') && !str_contains($html,'admin/staff.php'),'New STAFF can login and sees permitted navigation');
 accountRequest($staff,'admin/staff.php');accountCheck(curl_getinfo($staff,CURLINFO_HTTP_CODE)===403,'STAFF cannot manage accounts');
 $form['id']=(string)$staffId;$form['password']='';$form['is_active']='0';accountRequest($admin,'admin/staff.php',$form);
 accountRequest($staff,'admin/orders.php');accountCheck(str_ends_with(curl_getinfo($staff,CURLINFO_EFFECTIVE_URL),'/admin/login.php'),'Deactivation revokes existing login');
}finally{if($staffId)dbStatement('DELETE FROM staff_users WHERE id=?',[$staffId]);if($adminId)dbStatement('DELETE FROM staff_users WHERE id=?',[$adminId]);curl_close($admin);curl_close($staff);}
