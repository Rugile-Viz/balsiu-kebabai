<?php
require dirname(__DIR__).'/includes/admin-bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$orderingModuleActive=globalOrderingEnabled();
if(!$orderingModuleActive){
    http_response_code(403);
    echo json_encode(['online'=>false]);
    exit;
}
$orders=dashboardOrders(true);
ob_start();require dirname(__DIR__).'/includes/order-cards.php';$html=ob_get_clean();
echo json_encode(['online'=>$orderingModuleActive,'html'=>$html,'pending'=>count(array_filter($orders,fn($o)=>$o['status']==='PENDING')),'sync'=>date('H:i:s')],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
