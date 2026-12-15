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
$tb = ['label' => '', 'seats' => 4];
if ($editId) {
    $st = $pdo->prepare('SELECT * FROM dining_tables WHERE id = ? AND restaurant_id = ?');
    $st->execute([$editId, $rid]);
    $tb = $st->fetch() ?: $tb;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM dining_tables WHERE id = ? AND restaurant_id = ?')->execute([(int)$_POST['table_id'], $rid]);
        flash('Үстел (және оның брондары) жойылды.');
        redirect('admin/tables.php?restaurant_id=' . $rid);
    }
    if ($action === 'save') {
        $postId = (int)($_POST['table_id'] ?? 0);
        $tb = ['label' => trim($_POST['label'] ?? ''), 'seats' => (int)($_POST['seats'] ?? 0)];
        if ($tb['label'] === '' || mb_strlen($tb['label']) > 30) { $errors[] = 'Үстел атауы 1–30 таңба болуы керек.'; }
        if ($tb['seats'] < 1 || $tb['seats'] > 12) { $errors[] = 'Орын саны 1–12 аралығында болуы керек.'; }
        if (!$errors) {
            if ($postId) {
                $pdo->prepare('UPDATE dining_tables SET label=?, seats=? WHERE id=? AND restaurant_id=?')->execute([$tb['label'], $tb['seats'], $postId, $rid]);
                flash('Үстел жаңартылды.');
            } else {
                $pdo->prepare('INSERT INTO dining_tables (restaurant_id, label, seats) VALUES (?,?,?)')->execute([$rid, $tb['label'], $tb['seats']]);
                flash('Үстел қосылды.');
            }
            redirect('admin/tables.php?restaurant_id=' . $rid);
        }
        $editId = $postId;
    }
}

$st = $pdo->prepare('SELECT t.*, (SELECT COUNT(*) FROM reservations r WHERE r.table_id = t.id AND r.status IN ("pending","confirmed") AND r.reservation_date >= CURDATE()) AS upcoming
                     FROM dining_tables t WHERE t.restaurant_id = ? ORDER BY t.seats, t.id');
$st->execute([$rid]);
$tables = $st->fetchAll();

$pageTitle = 'Үстелдер: ' . $rest['name'];
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head"><h1>Үстелдер: <?= e($rest['name']) ?></h1><?php require __DIR__ . '/../includes/admin_nav.php'; ?></section>
<section class="container two-col">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Үстел</th><th>Орын</th><th>Алдағы брондар</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($tables as $t): ?>
                <tr>
                    <td data-label="Үстел"><b><?= e($t['label']) ?></b></td>
                    <td data-label="Орын"><?= (int)$t['seats'] ?></td>
                    <td data-label="Брондар"><?= (int)$t['upcoming'] ?></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-ghost" href="?restaurant_id=<?= $rid ?>&edit=<?= (int)$t['id'] ?>">Өзгерту</a>
                        <form method="post" class="inline" data-confirm="Үстелді жойсаңыз, оның брондары да жойылады. Жалғастырасыз ба?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="restaurant_id" value="<?= $rid ?>"><input type="hidden" name="table_id" value="<?= (int)$t['id'] ?>">
                            <button class="link-danger" type="submit">Жою</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$tables): ?><tr><td colspan="4" class="muted">Үстел жоқ — брондау мүмкін болмайды.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <form method="post" class="panel">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save"><input type="hidden" name="restaurant_id" value="<?= $rid ?>"><input type="hidden" name="table_id" value="<?= $editId ?>">
        <h3><?= $editId ? 'Үстелді өзгерту' : 'Жаңа үстел' ?></h3>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <label>Атауы <input type="text" name="label" value="<?= e($tb['label']) ?>" required maxlength="30" placeholder="№9 (терезе жанында)"></label>
        <label>Орын саны <input type="number" name="seats" value="<?= (int)$tb['seats'] ?>" min="1" max="12" required></label>
        <button class="btn" type="submit">Сақтау</button>
        <?php if ($editId): ?><a class="btn btn-ghost" href="?restaurant_id=<?= $rid ?>">Жаңа қосу</a><?php endif; ?>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
