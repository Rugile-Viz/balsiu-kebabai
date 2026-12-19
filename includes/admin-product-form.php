<?php
require_once __DIR__ . '/admin-bootstrap.php';
requireRole();
require_once __DIR__.'/product-photo.php';
if (!isset($product) || !is_array($product)) { http_response_code(404); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uploaded=null;
    try {
        adminCheckToken();
        $post=$_POST;
        if(!isset($post['image']))$post['image']=$product['image']??'';
        $data = adminProductData($post);
        $uploaded=storeProductPhoto($_FILES['photo']??null);
        if($uploaded!==null)$data['image']=$uploaded;
        getDb()->beginTransaction();
        if ($productId === null) {
            dbStatement('INSERT INTO products (name,name_en,description,description_en,price,category_id,image,is_active,availability,sort_order) VALUES (:name,:name_en,:description,:description_en,:price,:category_id,:image,:is_active,:availability,:sort_order)', $data);
        } else {
            $data['id'] = $productId;
            dbStatement('UPDATE products SET name=:name,name_en=:name_en,description=:description,description_en=:description_en,price=:price,category_id=:category_id,image=:image,is_active=:is_active,availability=:availability,sort_order=:sort_order WHERE id=:id', $data);
        }
        if(!$productId || array_diff_assoc(array_intersect_key($data,array_flip(['name','name_en','description','description_en'])), $product)){
            markAllergensForReview();
        }
        getDb()->commit();
        adminRedirect($data['is_active']?'products.php':'products.php?hidden=1', 'Produktas išsaugotas.');
    } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
    catch (PDOException $e) {
        if(getDb()->inTransaction()){
            getDb()->rollBack();
            if($uploaded!==null)unlink(dirname(__DIR__).'/images/'.$uploaded);
        }
        error_log($e->getMessage()); $error = 'Produkto išsaugoti nepavyko. Patikrinkite kategoriją ir bandykite dar kartą.';
    }
    foreach (['name','name_en','description','description_en','price','category_id','image','is_active','availability','sort_order'] as $key) { if (isset($_POST[$key]) && is_string($_POST[$key])) { $product[$key] = $_POST[$key]; } }
}
$categories = dbStatement('SELECT * FROM categories ORDER BY sort_order, id')->fetchAll();
require __DIR__ . '/header.php';
?>
<main id="main-content" class="container"><h1><?php echo escape($pageTitle); ?></h1>
<?php if($productId): ?><nav class="admin-tabs"><a href="#information">Informacija ir vertimai</a><a href="#pricing">Bazinė kaina</a><a href="#photo">Nuotrauka</a><a href="#visibility">Prieinamumas</a><a href="<?php echo escape(siteUrl('admin/catalog.php').'?kind=product_variants&product_id='.$productId); ?>">Kainos ir variantai</a><a href="<?php echo escape(siteUrl('admin/relations.php').'?product_id='.$productId); ?>">Alergenai</a><a href="?id=<?=(int)$productId?>&amp;groups=1#groups">Pasirinkimų grupės</a><a href="<?php echo escape(siteUrl('menu.php').'?preview='.$productId.'&lang=lt'); ?>" target="_blank" rel="noopener">Peržiūra LT ↗</a><a href="<?php echo escape(siteUrl('menu.php').'?preview='.$productId.'&lang=en'); ?>" target="_blank" rel="noopener">Preview EN ↗</a></nav><?php endif; ?>
<?php if ($error): ?><p class="error-message" role="alert"><?php echo escape($error); ?></p><?php endif; ?>
<?php if (!$categories): ?><p>Pirmiausia pridėkite kategoriją.</p><a href="<?php echo escape(siteUrl('admin/categories.php')); ?>">Kategorijos</a><?php else: ?>
<form method="post" class="admin-form" enctype="multipart/form-data">
<input type="hidden" name="admin_token" value="<?php echo escape(adminToken()); ?>">
<fieldset id="information"><legend>Pagrindinė informacija ir vertimai</legend>
<label for="name">Pavadinimas (LT)</label><input id="name" name="name" maxlength="150" value="<?php echo escape($product['name']); ?>" required>
<label for="name_en">Pavadinimas (EN)</label><input id="name_en" name="name_en" maxlength="150" value="<?php echo escape($product['name_en']??''); ?>"><small>Tušti EN laukai naudoja LT tekstą.</small>
<label for="category_id">Kategorija</label><select id="category_id" name="category_id" required>
<option value="">Pasirinkite kategoriją</option>
<?php foreach ($categories as $category): ?><option value="<?php echo (int)$category['id']; ?>" <?php echo (string)$product['category_id'] === (string)$category['id'] ? 'selected' : ''; ?>><?php echo escape($category['name']); ?></option><?php endforeach; ?></select>
<label for="description">Aprašymas (LT)</label><textarea id="description" name="description" maxlength="10000" rows="5"><?php echo escape($product['description']); ?></textarea>
<label for="description_en">Aprašymas (EN)</label><textarea id="description_en" name="description_en" maxlength="10000" rows="4"><?php echo escape($product['description_en']??''); ?></textarea></fieldset>
<fieldset id="pricing"><legend>Bazinė kaina ir eiliškumas</legend>
<label for="price">Kaina (€)</label><input id="price" name="price" type="number" min="0" max="99999999.99" step="0.01" value="<?php echo escape($product['price']); ?>" required>
<label for="sort_order">Eiliškumas kategorijoje</label><input id="sort_order" name="sort_order" type="number" min="0" max="2147483647" value="<?php echo (int)($product['sort_order']??0); ?>">
<small>Jei produktas turi dydžių variantų, galutinę kainą nustato pasirinktas variantas ir priedai.</small></fieldset>
<fieldset id="photo"><legend>Produkto nuotrauka</legend>
<img class="image-preview" src="<?=escape(productImageUrl($product['image']??null))?>" alt="Nuotraukos peržiūra" <?=empty($product['image'])?'hidden':''?>>
<label for="photo-file"><?=empty($product['image'])?'Įkelti nuotrauką':'Pakeisti nuotrauką'?></label>
<input type="file" id="photo-file" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help">
<small id="image-help">JPG, PNG arba WebP iki 5 MB.</small>
</fieldset><fieldset id="visibility"><legend>Matomumas ir prieinamumas</legend>
<label for="availability">Prieinamumas</label><select id="availability" name="availability"><option value="AVAILABLE">Yra</option><option value="SOLD_OUT" <?php echo ($product['availability']??'')==='SOLD_OUT'?'selected':''; ?>>Išparduota</option></select>
<label for="is_active">Matomumas</label><select id="is_active" name="is_active"><option value="1" <?php echo $product['is_active'] == 1 ? 'selected' : ''; ?>>Aktyvus</option><option value="0" <?php echo $product['is_active'] != 1 ? 'selected' : ''; ?>>Paslėptas</option></select>
</fieldset><button class="btn" type="submit">Išsaugoti</button></form><?php endif; ?>
<?php if($productId):?>
<details id="groups" class="admin-form" <?=isset($_GET['groups'])?'open':''?>>
<summary>Pasirinkimų grupės</summary>
<?php foreach(dbStatement("SELECT g.id,g.name,MAX(pg.product_id=?) linked,
 GROUP_CONCAT(DISTINCT p.name ORDER BY p.name SEPARATOR ', ') dishes FROM modifier_groups g
 LEFT JOIN product_modifier_groups pg ON pg.group_id=g.id LEFT JOIN products p ON p.id=pg.product_id
 GROUP BY g.id,g.name,g.sort_order ORDER BY g.sort_order,g.id",[$productId]) as $group):?>
<form class="stock-row" action="relations.php" method="post">
<input type="hidden" name="admin_token" value="<?=escape(adminToken())?>">
<input type="hidden" name="kind" value="product_modifier_groups">
<input type="hidden" name="left_id" value="<?=(int)$productId?>">
<input type="hidden" name="right_id" value="<?=(int)$group['id']?>">
<div><strong><?=escape($group['name'])?></strong><br><small><?=escape($group['dishes']??'Dar nepriskirta')?></small></div>
<button class="btn btn-secondary" name="action" value="<?=$group['linked']?'remove':'add'?>"><?=$group['linked']?'Pašalinti iš patiekalo':'Priskirti'?></button>
</form>
<?php endforeach;?></details>
<?php endif;?>
<p><a href="<?php echo escape(siteUrl('admin/products.php')); ?>">Grįžti į produktus</a></p></main>
<?php require __DIR__ . '/footer.php'; ?>
