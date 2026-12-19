<?php
require_once dirname(__DIR__) . '/includes/admin-bootstrap.php';
requireRole();
$pageTitle = 'Redaguoti produktą';
try { $productId = cartInteger($_GET['id'] ?? null); } catch (InvalidArgumentException $e) { $productId = 0; }
$product = dbStatement('SELECT * FROM products WHERE id = ?', [$productId])->fetch();
if (!$product) {
    http_response_code(404);
    require dirname(__DIR__) . '/includes/header.php';
    echo '<main id="main-content" class="container"><h1>Produktas nerastas</h1></main>';
    require dirname(__DIR__) . '/includes/footer.php';
    exit;
}
require dirname(__DIR__) . '/includes/admin-product-form.php';
