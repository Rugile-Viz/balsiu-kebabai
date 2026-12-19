<?php
if(PHP_SAPI!=='cli-server'){http_response_code(404);exit;}
if(($_SERVER['HTTP_HOST']??'')!=='127.0.0.1:8092'){http_response_code(403);exit;}
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
if(!preg_match('~^/(?:|(?:admin/|api/)?[a-z0-9_-]+\.php|(?:css|js|images)/[^\\\\:]+\.(?:png|webp|jpg|jpeg|svg|ico|css|js|woff2)|service-worker\.js|manifest\.webmanifest)$~iD',$path)||str_contains($path,'..')){http_response_code(403);exit;}
putenv('APP_ENV=development');
putenv('DB_NAME=balsiu_kebabai_preview');
$dir=dirname(__DIR__).'/storage/preview-sessions';
if(!is_dir($dir))mkdir($dir,0700,true);
session_save_path($dir);
session_name('BKPreview');
return false;
