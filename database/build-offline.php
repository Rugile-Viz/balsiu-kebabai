<?php
// Regenerate the static, safely cacheable offline page after changing its translation keys.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/includes/functions.php';
$html='<!doctype html><html lang="lt"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nėra interneto ryšio – Balsių kebabai</title><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/ordering.css"></head><body><main class="container">';
foreach(['lt','en'] as $lang){$_SESSION['language']=$lang;$html.='<section class="success-box" lang="'.$lang.'" data-language="'.$lang.'"><h1>'.escape(t('offline.title')).'</h1><p>'.escape(t('offline.text')).'</p><a class="btn" href="index.php">'.escape(t('retry')).'</a></section>';}
$html.='</main><script src="js/offline.js"></script></body></html>';
file_put_contents(dirname(__DIR__).'/offline.html',$html);
