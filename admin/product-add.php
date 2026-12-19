<?php
require_once dirname(__DIR__) . '/includes/admin-bootstrap.php';
requireRole();
$pageTitle = 'Pridėti produktą';
$productId = null;
$product = ['name' => '', 'description' => '', 'price' => '', 'category_id' => '', 'image' => '', 'is_active' => 1];
require dirname(__DIR__) . '/includes/admin-product-form.php';
