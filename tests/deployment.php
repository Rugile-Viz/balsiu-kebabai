<?php
require __DIR__.'/bootstrap.php';
$base='http://localhost/balsiu-kebabai/';
foreach(['index.php','menu.php','cart.php','checkout.php','admin/login.php','api/tracking.php?token=bad','api/orders.php'] as $path) {
    $c=curl_init($base.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>10]);$raw=curl_exec($c);curl_close($c);
    if(!is_string($raw) || stripos($raw,'Cache-Control: no-store')===false) throw new RuntimeException('Apache dynamic cache header: '.$path);
}
foreach(['manifest.webmanifest','service-worker.js','images/icon-192.png','images/icon-512.png','offline.html'] as $path) {
    $c=curl_init($base.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
    if($status!==200) throw new RuntimeException('Apache PWA asset: '.$path);
}
foreach(['config/local.php','includes/functions.php','database/create-admin.php','tests/admin.php','storage/demo-access.json','var/','docs/DB_SCHEMA_ACTUAL.json'] as $path) {
    $c=curl_init($base.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);curl_exec($c);
    $status=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
    if(!in_array($status,[403,404],true)) throw new RuntimeException('Apache private path exposed: '.$path.' '.$status);
}
$checkpoints=glob(dirname(__DIR__).'/storage/checkpoints/*/source.zip');
if($checkpoints) {
    $url=$base.str_replace('\\','/',substr(end($checkpoints),strlen(dirname(__DIR__))+1));
    $c=curl_init($url);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
    if($status!==403) throw new RuntimeException('Checkpoint ZIP exposed');
}
echo "PASS: actual Apache no-store on dynamic/admin/API; PWA assets HTTP 200; config/includes/database/tests/storage/var/docs JSON and checkpoint ZIP blocked (read-only deployment probes).\n";
