<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

// DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $st = $pdo->prepare('SELECT image FROM restaurants WHERE id = ?');
    $st->execute([$id]);
    $img = $st->fetchColumn();
    $pdo->prepare('DELETE FROM restaurants WHERE id = ?')->execute([$id]); // байланысты кестелер ON DELETE CASCADE арқылы өшеді
    delete_upload($img ?: null);
    flash('Мейрамхана жойылды.');
    redirect('admin/restaurants.php');
}

$q = trim($_GET['q'] ?? '');
$where = '1=1';
$params = [];
if ($q !== '') {
    $where = '(r.name LIKE ? OR r.address LIKE ?)';
    $params = ['%' . $q . '%', '%' . $q . '%'];
}
$st = $pdo->prepare("SELECT COUNT(*) FROM restaurants r WHERE $where");
$st->execute($params);
$pg = paginate((int)$st->fetchColumn(), 8, (int)($_GET['page'] ?? 1));

$st = $pdo->prepare("SELECT r.*, c.name AS city_name,
        (SELECT COUNT(*) FROM menu_items m WHERE m.restaurant_id = r.id) AS menu_cnt,
        (SELECT COUNT(*) FROM dining_tables t WHERE t.restaurant_id = r.id) AS tables_cnt
    FROM restaurants r JOIN cities c ON c.id = r.city_id WHERE $where ORDER BY r.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Мейрамханалар (әкімші)';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head"><h1>Мейрамханалар</h1><?php require __DIR__ . '/../includes/admin_nav.php'; ?></section>
<section class="container">
    <div class="toolbar">
        <form method="get" class="toolbar-search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Атауы немесе мекенжайы"><button class="btn btn-sm" type="submit">Іздеу</button></form>
        <a class="btn" href="<?= e(url('admin/restaurant_form.php')) ?>">+ Жаңа мейрамхана</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Атауы</th><th>Қала</th><th>Түрі</th><th>Мәзір</th><th>Үстел</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td data-label="Атауы"><b><?= e($r['name']) ?></b><div class="small muted"><?= e($r['address']) ?></div></td>
                    <td data-label="Қала"><?= e($r['city_name']) ?></td>
                    <td data-label="Түрі"><?= e($r['cuisine']) ?></td>
                    <td data-label="Мәзір"><a href="<?= e(url('admin/menu.php?restaurant_id=' . (int)$r['id'])) ?>"><?= (int)$r['menu_cnt'] ?> тағам</a></td>
                    <td data-label="Үстел"><a href="<?= e(url('admin/tables.php?restaurant_id=' . (int)$r['id'])) ?>"><?= (int)$r['tables_cnt'] ?> үстел</a></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-ghost" href="<?= e(url('admin/restaurant_form.php?id=' . (int)$r['id'])) ?>">Өзгерту</a>
                        <form method="post" class="inline" data-confirm="«<?= e($r['name']) ?>» және оның барлық брондары жойылады. Жалғастырасыз ба?">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Жою</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_html($pg) ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
