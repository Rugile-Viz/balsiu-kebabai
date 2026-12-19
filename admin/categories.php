<?php
require_once dirname(__DIR__) . '/includes/admin-bootstrap.php';
requireRole();
$pageTitle = 'Kategorijos';
$error = '';
$editing = null;
$values = ['name' => '', 'sort_order' => 0];
if (isset($_GET['id'])) {
    try { $editing = cartInteger($_GET['id']); } catch (InvalidArgumentException $e) { $editing = 0; }
    $values = dbStatement('SELECT * FROM categories WHERE id = ?', [$editing])->fetch();
    if (!$values) {
        http_response_code(404);
        require dirname(__DIR__) . '/includes/header.php';
        echo '<main id="main-content" class="container"><h1>Kategorija nerasta</h1></main>';
        require dirname(__DIR__) . '/includes/footer.php'; exit;
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        adminCheckToken();
        $name = adminText($_POST, 'name', 100);
        $nameEn = adminText($_POST, 'name_en', 150, false);
        $sort = cartInteger($_POST['sort_order'] ?? null, 0, 2147483647);
        if ($editing === null) { dbStatement('INSERT INTO categories (name, name_en, sort_order) VALUES (?, ?, ?)', [$name, $nameEn?:null, $sort]); }
        else { dbStatement('UPDATE categories SET name = ?, name_en = ?, sort_order = ? WHERE id = ?', [$name, $nameEn?:null, $sort, $editing]); }
        adminRedirect('categories.php', 'Kategorija išsaugota.');
    } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
    foreach (['name', 'name_en', 'sort_order'] as $key) { if (isset($_POST[$key]) && is_string($_POST[$key])) { $values[$key] = $_POST[$key]; } }
}
$categories = dbStatement('SELECT * FROM categories ORDER BY sort_order, id')->fetchAll();
require dirname(__DIR__) . '/includes/header.php';
?>
<main id="main-content" class="container"><h1>Kategorijos</h1>
<?php if ($error): ?><p class="error-message" role="alert"><?php echo escape($error); ?></p><?php endif; ?>
<div class="cart-table-wrap"><table class="cart-table"><thead><tr><th scope="col">Pavadinimas</th><th scope="col">Eiliškumas</th><th scope="col">Veiksmas</th></tr></thead><tbody>
<?php foreach ($categories as $category): ?><tr><th scope="row"><?php echo escape($category['name']); ?></th><td><?php echo (int)$category['sort_order']; ?></td><td><a href="<?php echo escape(siteUrl('admin/categories.php') . '?id=' . (int)$category['id']); ?>">Redaguoti</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<h2><?php echo $editing === null ? 'Pridėti kategoriją' : 'Redaguoti kategoriją'; ?></h2>
<form method="post" class="admin-form"><input type="hidden" name="admin_token" value="<?php echo escape(adminToken()); ?>">
<label for="name">Pavadinimas</label><input id="name" name="name" maxlength="100" value="<?php echo escape($values['name']); ?>" required>
<label for="name_en">Pavadinimas (EN)</label><input id="name_en" name="name_en" maxlength="150" value="<?php echo escape($values['name_en']??''); ?>"><small>Tuščias EN laukas naudoja LT pavadinimą.</small>
<label for="sort_order">Eiliškumas</label><input id="sort_order" name="sort_order" type="number" min="0" max="2147483647" step="1" value="<?php echo escape($values['sort_order']); ?>" required>
<button class="btn" type="submit">Išsaugoti</button></form>
<?php if ($editing !== null): ?><p><a href="<?php echo escape(siteUrl('admin/categories.php')); ?>">Pridėti kitą kategoriją</a></p><?php endif; ?></main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
