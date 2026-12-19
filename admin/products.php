<?php
require_once dirname(__DIR__) . '/includes/admin-bootstrap.php';
requireRole();
$pageTitle = 'Produktai';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        adminCheckToken();
        $id = cartInteger($_POST['id'] ?? null);
        $active = cartInteger($_POST['is_active'] ?? null, 0, 1);
        if (!dbStatement('SELECT id FROM products WHERE id = ?', [$id])->fetch()) { throw new InvalidArgumentException('Produktas nerastas.'); }
        dbStatement('UPDATE products SET is_active = ? WHERE id = ?', [$active, $id]);
        adminRedirect('products.php', 'Produkto matomumas pakeistas.');
    } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
}
$hidden=($_GET['hidden']??'')==='1';
$products = dbStatement('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_active=? ORDER BY c.sort_order, c.id, p.sort_order, p.id',[$hidden?0:1])->fetchAll();
require dirname(__DIR__) . '/includes/header.php';
?>
<main id="main-content" class="container"><h1><?=$hidden?'Paslėpti produktai':'Meniu produktai'?></h1>
<nav class="admin-tabs"><a href="<?php echo escape(siteUrl('admin/categories.php')); ?>">Kategorijos ir eilė</a><a href="<?php echo escape(siteUrl('admin/catalog.php')); ?>">Variantai / priedai / vertimai</a><a href="<?php echo escape(siteUrl('admin/relations.php')); ?>">Alergenai</a><a href="<?php echo escape(siteUrl('admin/availability.php')); ?>">Prieinamumas</a></nav>
<div class="stock-actions"><a class="btn" href="product-add.php">+ Pridėti produktą</a>
<a href="<?=$hidden?'products.php':'products.php?hidden=1'?>"><?=$hidden?'Grįžti į meniu':'Paslėpti produktai'?></a></div>
<?php if ($error): ?><p class="error-message" role="alert"><?php echo escape($error); ?></p><?php endif; ?>
<?php if (!$products): ?><p>Produktų nėra.</p><?php else: ?>
<div class="admin-toolbar"><div><label for="product-search">Ieškoti produkto / vertimo</label><input id="product-search" type="search" data-admin-search placeholder="Pavadinimas LT arba EN"></div><div><label for="product-category">Kategorija</label><select id="product-category" data-admin-category><option value="">Visos kategorijos</option><?php foreach(dbStatement('SELECT id,name FROM categories WHERE id IN (SELECT category_id FROM products WHERE is_active=?) ORDER BY sort_order,id',[$hidden?0:1])->fetchAll() as $category): ?><option value="<?php echo (int)$category['id']; ?>"><?php echo escape($category['name']); ?></option><?php endforeach; ?></select></div><p class="admin-count" data-admin-count aria-live="polite"></p></div><div class="cart-table-wrap"><table class="cart-table admin-products-table"><thead><tr><th scope="col">Produktas</th><th scope="col">Kategorija</th><th scope="col">Bazinė kaina</th><th scope="col">Matomumas</th><th scope="col">Veiksmai</th></tr></thead><tbody>
<?php foreach ($products as $product): ?><tr data-admin-row data-category="<?php echo (int)$product['category_id']; ?>">
<th scope="row"><div class="admin-product-cell"><img src="<?php echo escape(productImageUrl($product['image'])); ?>" alt="" loading="lazy"><span><?php echo escape($product['name']); ?><small><?php echo escape($product['name_en']?:'EN vertimas nepridėtas'); ?></small></span></div></th><td><?php echo escape($product['category_name']); ?></td><td><?php echo number_format((float)$product['price'], 2); ?> €</td><td><span class="admin-badge"><?php echo $product['is_active'] ? 'Matomas' : 'Paslėptas'; ?></span><br><span class="admin-badge <?php echo $product['availability']==='AVAILABLE'?'available':'sold'; ?>"><?php echo $product['availability']==='AVAILABLE'?'Yra':'Išparduota'; ?></span></td>
<td><div class="admin-row-actions"><a href="<?php echo escape(siteUrl('admin/product-edit.php') . '?id=' . (int)$product['id']); ?>">Redaguoti</a>
<a href="<?=escape(siteUrl('admin/relations.php').'?target=product_allergens-'.(int)$product['id'])?>"><?=escape('Alergenai · '.ALLERGEN_STATES[allergenState($product)])?></a>
<form method="post"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken()); ?>"><input type="hidden" name="id" value="<?php echo (int)$product['id']; ?>"><input type="hidden" name="is_active" value="<?php echo $product['is_active'] ? 0 : 1; ?>"><button class="btn" type="submit"><?php echo $product['is_active'] ? 'Paslėpti' : 'Aktyvuoti'; ?></button></form></div></td>
</tr><?php endforeach; ?></tbody></table></div><?php endif; ?></main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
