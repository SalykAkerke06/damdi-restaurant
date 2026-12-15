<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

$rid = (int)($_GET['restaurant_id'] ?? $_POST['restaurant_id'] ?? 0);
$st = $pdo->prepare('SELECT id, name FROM restaurants WHERE id = ?');
$st->execute([$rid]);
$rest = $st->fetch();
if (!$rest) {
    flash('Мейрамхана табылмады.', 'error');
    redirect('admin/restaurants.php');
}

$errors = [];
$editId = (int)($_GET['edit'] ?? 0);
$item = ['category' => 'mains', 'name' => '', 'description' => '', 'price' => '', 'image' => null];
if ($editId) {
    $st = $pdo->prepare('SELECT * FROM menu_items WHERE id = ? AND restaurant_id = ?');
    $st->execute([$editId, $rid]);
    $item = $st->fetch() ?: $item;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM menu_items WHERE id = ? AND restaurant_id = ?')->execute([(int)$_POST['item_id'], $rid]);
        flash('Тағам жойылды.');
        redirect('admin/menu.php?restaurant_id=' . $rid);
    }
    if ($action === 'save') {
        $postId = (int)($_POST['item_id'] ?? 0);
        $item = [
            'category'    => $_POST['category'] ?? '',
            'name'        => trim($_POST['name'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'price'       => trim($_POST['price'] ?? ''),
            'image'       => $item['image'] ?? null,
        ];
        $oldItem = null;
        if ($postId) {
            $oldSt = $pdo->prepare('SELECT image FROM menu_items WHERE id=? AND restaurant_id=?');
            $oldSt->execute([$postId, $rid]);
            $oldItem = $oldSt->fetch();
        }
        [$newFoodImage, $foodImageError] = upload_image($_FILES['image'] ?? [], 'food');
        if ($foodImageError) $errors[] = $foodImageError;
        if (!isset(MENU_CATEGORIES[$item['category']])) { $errors[] = 'Санатты таңдаңыз.'; }
        if (mb_strlen($item['name']) < 2 || mb_strlen($item['name']) > 100) { $errors[] = 'Атауы 2–100 таңба болуы керек.'; }
        if (mb_strlen($item['description']) > 200) { $errors[] = 'Сипаттама 200 таңбадан аспауы керек.'; }
        if (!ctype_digit($item['price']) || (int)$item['price'] < 100 || (int)$item['price'] > 200000) { $errors[] = 'Баға 100–200000 ₸ аралығында болуы керек.'; }
        if (!$errors) {
            if ($postId) {
                $foodImage = $newFoodImage ?: ($oldItem['image'] ?? null);
                if ($newFoodImage && !empty($oldItem['image'])) delete_upload($oldItem['image']);
                $pdo->prepare('UPDATE menu_items SET category=?, name=?, description=?, price=?, image=? WHERE id=? AND restaurant_id=?')
                    ->execute([$item['category'], $item['name'], $item['description'], (int)$item['price'], $foodImage, $postId, $rid]);
                flash('Тағам жаңартылды.');
            } else {
                $pdo->prepare('INSERT INTO menu_items (restaurant_id, category, name, description, price, image) VALUES (?,?,?,?,?,?)')
                    ->execute([$rid, $item['category'], $item['name'], $item['description'], (int)$item['price'], $newFoodImage]);
                flash('Тағам қосылды.');
            }
            redirect('admin/menu.php?restaurant_id=' . $rid);
        }
        $editId = $postId;
    }
}

$st = $pdo->prepare('SELECT * FROM menu_items WHERE restaurant_id = ? ORDER BY FIELD(category,"starters","mains","desserts","drinks"), id');
$st->execute([$rid]);
$items = $st->fetchAll();

$pageTitle = 'Мәзір: ' . $rest['name'];
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head"><h1>Мәзір: <?= e($rest['name']) ?></h1><?php require __DIR__ . '/../includes/admin_nav.php'; ?></section>
<section class="container two-col">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Тағам</th><th>Санат</th><th>Бағасы</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($items as $m): ?>
                <tr>
                    <td data-label="Тағам"><b><?= e($m['name']) ?></b><div class="small muted"><?= e($m['description']) ?></div></td>
                    <td data-label="Санат"><?= e(MENU_CATEGORIES[$m['category']]) ?></td>
                    <td data-label="Бағасы"><?= number_format((int)$m['price'], 0, '', ' ') ?> ₸</td>
                    <td class="actions">
                        <a class="btn btn-sm btn-ghost" href="?restaurant_id=<?= $rid ?>&edit=<?= (int)$m['id'] ?>">Өзгерту</a>
                        <form method="post" class="inline" data-confirm="Тағамды жою керек пе?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="restaurant_id" value="<?= $rid ?>"><input type="hidden" name="item_id" value="<?= (int)$m['id'] ?>">
                            <button class="link-danger" type="submit">Жою</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$items): ?><tr><td colspan="4" class="muted">Мәзір бос.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <form method="post" enctype="multipart/form-data" class="panel">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save"><input type="hidden" name="restaurant_id" value="<?= $rid ?>"><input type="hidden" name="item_id" value="<?= $editId ?>">
        <h3><?= $editId ? 'Тағамды өзгерту' : 'Жаңа тағам' ?></h3>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <label>Санат
            <select name="category"><?php foreach (MENU_CATEGORIES as $k => $l): ?><option value="<?= e($k) ?>" <?= $item['category'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        </label>
        <label>Атауы <input type="text" name="name" value="<?= e($item['name']) ?>" required maxlength="100"></label>
        <label>Сипаттама <textarea name="description" rows="2" maxlength="200"><?= e($item['description']) ?></textarea></label>
        <label>Бағасы (₸) <input type="number" name="price" value="<?= e($item['price']) ?>" min="100" max="200000" required></label>
        <label>Тағам суреті <small class="muted">(JPG/PNG/WEBP, 2 МБ дейін)</small><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
        <?php if (!empty($item['image'])): ?><img class="preview" src="<?= e(img($item['image'])) ?>" alt="Тағам суреті"><?php endif; ?>
        <button class="btn" type="submit">Сақтау</button>
        <?php if ($editId): ?><a class="btn btn-ghost" href="?restaurant_id=<?= $rid ?>">Жаңа қосу</a><?php endif; ?>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
