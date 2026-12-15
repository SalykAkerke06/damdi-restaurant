<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();
$me = (int)current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if ($id === $me) {
        flash('Өз аккаунтыңызды өзгертуге болмайды.', 'error');
    } elseif (($_POST['action'] ?? '') === 'role' && in_array($_POST['role'] ?? '', ['user', 'admin'], true)) {
        $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$_POST['role'], $id]);
        flash('Рөл жаңартылды.');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $st = $pdo->prepare('SELECT avatar FROM users WHERE id = ?');
        $st->execute([$id]);
        delete_upload($st->fetchColumn() ?: null);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        flash('Пайдаланушы жойылды.');
    }
    redirect('admin/users.php');
}

$q = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$where = ['1=1'];
$params = [];
if ($q !== '') { $where[] = '(u.name LIKE ? OR u.email LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if (in_array($role, ['user', 'admin'], true)) { $where[] = 'u.role = ?'; $params[] = $role; }
$whereSql = implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $whereSql");
$st->execute($params);
$pg = paginate((int)$st->fetchColumn(), 10, (int)($_GET['page'] ?? 1));

$st = $pdo->prepare("SELECT u.*, (SELECT COUNT(*) FROM reservations b WHERE b.user_id = u.id) AS bookings
                     FROM users u WHERE $whereSql ORDER BY u.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Пайдаланушылар';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head"><h1>Пайдаланушылар</h1><?php require __DIR__ . '/../includes/admin_nav.php'; ?></section>
<section class="container">
    <form class="toolbar" method="get">
        <div class="toolbar-search">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Аты немесе email">
            <select name="role"><option value="">Барлық рөл</option><option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Пайдаланушы</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Әкімші</option></select>
            <button class="btn btn-sm" type="submit">Іздеу</button>
        </div>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Аты</th><th>Email</th><th>Телефон</th><th>Брондар</th><th>Рөлі</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $u): ?>
                <tr>
                    <td data-label="Аты"><b><?= e($u['name']) ?></b><div class="small muted"><?= e(fmt_date($u['created_at'])) ?></div></td>
                    <td data-label="Email"><?= e($u['email']) ?></td>
                    <td data-label="Телефон"><?= e($u['phone'] ?: '—') ?></td>
                    <td data-label="Брондар"><?= (int)$u['bookings'] ?></td>
                    <td data-label="Рөлі">
                        <?php if ((int)$u['id'] === $me): ?>
                            <span class="badge badge-confirmed">әкімші (сіз)</span>
                        <?php else: ?>
                            <form method="post" class="inline">
                                <?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <select name="role" data-autosubmit><option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>Пайдаланушы</option><option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Әкімші</option></select>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <?php if ((int)$u['id'] !== $me): ?>
                            <form method="post" class="inline" data-confirm="Пайдаланушы мен оның брондары жойылады. Жалғастырасыз ба?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button class="link-danger" type="submit">Жою</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination_html($pg) ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
