<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'status' && isset(STATUS_LABELS[$_POST['status'] ?? ''])) {
        $pdo->prepare('UPDATE reservations SET status = ? WHERE id = ?')->execute([$_POST['status'], $id]);
        flash('Мәртебе жаңартылды.');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM reservations WHERE id = ?')->execute([$id]);
        flash('Брон жойылды.');
    }
    redirect('admin/reservations.php' . (!empty($_POST['back']) ? '?' . ltrim($_POST['back'], '?') : ''));
}

$status = $_GET['status'] ?? '';
$date   = trim($_GET['date'] ?? '');
$restId = (int)($_GET['restaurant'] ?? 0);
$q      = trim($_GET['q'] ?? '');
$sort   = $_GET['sort'] ?? 'date_desc';
$sorts  = ['date_desc' => 'b.reservation_date DESC, b.reservation_time DESC', 'date_asc' => 'b.reservation_date ASC, b.reservation_time ASC', 'new' => 'b.id DESC'];
if (!isset($sorts[$sort])) { $sort = 'date_desc'; }

$where = ['1=1'];
$params = [];
if (isset(STATUS_LABELS[$status])) { $where[] = 'b.status = ?'; $params[] = $status; }
if ($date !== '' && DateTime::createFromFormat('Y-m-d', $date)) { $where[] = 'b.reservation_date = ?'; $params[] = $date; }
if ($restId > 0) { $where[] = 'b.restaurant_id = ?'; $params[] = $restId; }
if ($q !== '') { $where[] = '(u.name LIKE ? OR u.email LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
$whereSql = implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) FROM reservations b JOIN users u ON u.id = b.user_id WHERE $whereSql");
$st->execute($params);
$pg = paginate((int)$st->fetchColumn(), 10, (int)($_GET['page'] ?? 1));

$st = $pdo->prepare("SELECT b.*, u.name uname, u.email, u.phone, r.name rname, t.label tlabel
    FROM reservations b JOIN users u ON u.id = b.user_id JOIN restaurants r ON r.id = b.restaurant_id JOIN dining_tables t ON t.id = b.table_id
    WHERE $whereSql ORDER BY {$sorts[$sort]} LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($params);
$rows = $st->fetchAll();
$restaurants = $pdo->query('SELECT id, name FROM restaurants ORDER BY name')->fetchAll();
$back = $_SERVER['QUERY_STRING'] ?? '';

$pageTitle = 'Брондар (әкімші)';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head"><h1>Брондар</h1><?php require __DIR__ . '/../includes/admin_nav.php'; ?></section>
<section class="container">
    <form class="filters filters-row" method="get">
        <label>Іздеу <input type="search" name="q" value="<?= e($q) ?>" placeholder="Аты немесе email"></label>
        <label>Мәртебе
            <select name="status"><option value="">Барлығы</option><?php foreach (STATUS_LABELS as $k => $l): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        </label>
        <label>Мейрамхана
            <select name="restaurant"><option value="">Барлығы</option><?php foreach ($restaurants as $r): ?><option value="<?= (int)$r['id'] ?>" <?= $restId === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select>
        </label>
        <label>Күні <input type="date" name="date" value="<?= e($date) ?>"></label>
        <label>Сұрыптау
            <select name="sort">
                <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Күні: жаңадан ескіге</option>
                <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Күні: ескіден жаңаға</option>
                <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Жасалған уақыты</option>
            </select>
        </label>
        <div class="filter-actions"><button class="btn" type="submit">Қолдану</button><a class="btn btn-ghost" href="<?= e(url('admin/reservations.php')) ?>">Тазалау</a></div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Қонақ</th><th>Мейрамхана</th><th>Күні</th><th>Үстел</th><th>Мәртебе</th><th>Әрекет</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $b): ?>
                <tr>
                    <td data-label="Қонақ"><b><?= e($b['uname']) ?></b><div class="small muted"><?= e($b['email']) ?><?= $b['phone'] ? ' · ' . e($b['phone']) : '' ?></div>
                        <?php if ($b['comment']): ?><div class="small">💬 <?= e($b['comment']) ?></div><?php endif; ?></td>
                    <td data-label="Мейрамхана"><?= e($b['rname']) ?></td>
                    <td data-label="Күні"><?= e(fmt_date($b['reservation_date'])) ?>, <?= e(substr($b['reservation_time'], 0, 5)) ?><div class="small muted"><?= (int)$b['guests'] ?> қонақ</div></td>
                    <td data-label="Үстел"><?= e($b['tlabel']) ?></td>
                    <td data-label="Мәртебе"><span class="badge badge-<?= e($b['status']) ?>"><?= e(STATUS_LABELS[$b['status']]) ?></span></td>
                    <td class="actions">
                        <form method="post" class="inline">
                            <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
                            <select name="status" data-autosubmit>
                                <?php foreach (STATUS_LABELS as $k => $l): ?><option value="<?= e($k) ?>" <?= $b['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                            </select>
                        </form>
                        <form method="post" class="inline" data-confirm="Бронды жою керек пе?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
                            <button class="link-danger" type="submit">Жою</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6" class="muted">Брондар табылмады.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_html($pg) ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
