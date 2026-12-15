<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pdo = db();
$count = function (string $sql) use ($pdo) { return (int)$pdo->query($sql)->fetchColumn(); };
$stats = [
    'Мейрамханалар'  => $count('SELECT COUNT(*) FROM restaurants'),
    'Пайдаланушылар' => $count('SELECT COUNT(*) FROM users'),
    'Барлық брондар' => $count('SELECT COUNT(*) FROM reservations'),
    'Күтудегі брондар' => $count("SELECT COUNT(*) FROM reservations WHERE status = 'pending'"),
    'Бүгінгі брондар' => $count("SELECT COUNT(*) FROM reservations WHERE reservation_date = CURDATE() AND status IN ('pending','confirmed')"),
    'Пікірлер' => $count('SELECT COUNT(*) FROM reviews'),
];

// Алдағы 7 күндегі брондар
$week = [];
for ($i = 0; $i < 7; $i++) {
    $week[date('Y-m-d', strtotime("+$i day"))] = 0;
}
$st = $pdo->prepare("SELECT reservation_date d, COUNT(*) c FROM reservations
                     WHERE reservation_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 6 DAY) AND status IN ('pending','confirmed')
                     GROUP BY reservation_date");
$st->execute();
foreach ($st->fetchAll() as $row) {
    $week[$row['d']] = (int)$row['c'];
}
$max = max(1, max($week));

$latest = $pdo->query("SELECT b.*, u.name uname, r.name rname FROM reservations b
    JOIN users u ON u.id = b.user_id JOIN restaurants r ON r.id = b.restaurant_id
    ORDER BY b.id DESC LIMIT 8")->fetchAll();

$pageTitle = 'Әкімші панелі';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head"><h1>Әкімші панелі</h1><?php require __DIR__ . '/../includes/admin_nav.php'; ?></section>
<section class="container">
    <div class="stat-grid">
        <?php foreach ($stats as $label => $v): ?>
            <div class="stat"><b><?= $v ?></b><span><?= e($label) ?></span></div>
        <?php endforeach; ?>
    </div>

    <div class="two-col">
        <div class="panel">
            <h3>Алдағы 7 күндегі брондар</h3>
            <div class="bars">
                <?php foreach ($week as $d => $c): ?>
                    <div class="bar-col">
                        <span class="bar-val"><?= $c ?></span>
                        <div class="bar" style="height: <?= (int)round($c / $max * 100) ?>%"></div>
                        <span class="bar-label"><?= e(date('d.m', strtotime($d))) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="panel">
            <h3>Соңғы брондар</h3>
            <ul class="plain-list">
                <?php foreach ($latest as $b): ?>
                    <li>
                        <div><b><?= e($b['uname']) ?></b> → <?= e($b['rname']) ?>
                            <div class="small muted"><?= e(fmt_date($b['reservation_date'])) ?>, <?= e(substr($b['reservation_time'], 0, 5)) ?> · <?= (int)$b['guests'] ?> қонақ</div></div>
                        <span class="badge badge-<?= e($b['status']) ?>"><?= e(STATUS_LABELS[$b['status']]) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
