<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/includes/functions.php';
require_once dirname(__DIR__).'/includes/push.php';
date_default_timezone_set('Europe/Vilnius');
if(in_array('--setup',$argv,true)){
 require_once dirname(__DIR__).'/vendor/autoload.php';
 $path=dirname(__DIR__).'/config/push.php';
 if(is_file($path)){echo "Keys already exist; preserved.\n";exit;}
 configurePushOpenSSL();
 $keys=Minishlink\WebPush\VAPID::createVapidKeys();
 $keys['subject']=getenv('VAPID_SUBJECT')?:'https://localhost';
 file_put_contents($path,"<?php\nreturn ".var_export($keys,true).";\n");
 echo "Protected VAPID configuration created. Set its subject to your public HTTPS URL or contact mailto before deployment.\n";
}else{
 $id=null;foreach($argv as $arg){if(preg_match('/^--order=([1-9][0-9]*)$/D',$arg,$m))$id=(int)$m[1];}
 sendPendingPush($id);echo "Push queue processed.\n";
}
