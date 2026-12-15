<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$pdo = db();
$uid = (int)current_user()['id'];

// Бас тарту (UPDATE) және жою (DELETE) — тек өз брондары
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $rid = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'cancel') {
        $st = $pdo->prepare('UPDATE reservations SET status = "cancelled" WHERE id = ? AND user_id = ? AND status IN ("pending","confirmed")');
        $st->execute([$rid, $uid]);
        flash($st->rowCount() ? 'Брон бас тартылды.' : 'Бұл броннан бас тарту мүмкін емес.', $st->rowCount() ? 'success' : 'error');
    } elseif ($action === 'delete') {
        $st = $pdo->prepare('DELETE FROM reservations WHERE id = ? AND user_id = ? AND status IN ("cancelled","completed")');
        $st->execute([$rid, $uid]);
        flash($st->rowCount() ? 'Жазба жойылды.' : 'Белсенді бронды алдымен бас тартыңыз.', $st->rowCount() ? 'success' : 'error');
    }
    redirect('my_reservations.php');
}

$filter = $_GET['status'] ?? '';
$where = 'r.user_id = ?';
$params = [$uid];
if (isset(STATUS_LABELS[$filter])) {
    $where .= ' AND r.status = ?';
    $params[] = $filter;
}
$st = $pdo->prepare("SELECT COUNT(*) FROM reservations r WHERE $where");
$st->execute($params);
$pg = paginate((int)$st->fetchColumn(), 8, (int)($_GET['page'] ?? 1));

$st = $pdo->prepare("SELECT r.*, rs.name AS rname, rs.address, rs.lat, rs.lng, c.name AS city, t.label AS tlabel, t.seats
    FROM reservations r
    JOIN restaurants rs ON rs.id = r.restaurant_id
    JOIN cities c ON c.id = rs.city_id
    JOIN dining_tables t ON t.id = r.table_id
    WHERE $where ORDER BY r.reservation_date DESC, r.reservation_time DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($params);
$rows = $st->fetchAll();

// Алдағы 30 минут ішіндегі белсенді брондауды тексеру
$soonBooking = null;
$nowTs = time();
foreach ($rows as $rowItem) {
    if (in_array($rowItem['status'], ['pending', 'confirmed'], true)) {
        $resTs = strtotime($rowItem['reservation_date'] . ' ' . $rowItem['reservation_time']);
        $diffMin = ($resTs - $nowTs) / 60;
        if ($diffMin >= -15 && $diffMin <= 45) {
            $soonBooking = $rowItem;
            break;
        }
    }
}

$pageTitle = 'Менің брондарым';
require __DIR__ . '/includes/header.php';
?>
<section class="container page-head">
    <h1>Менің брондарым</h1>
    <div class="chip-row">
        <a class="chip <?= $filter === '' ? 'chip-active' : '' ?>" href="?">Барлығы</a>
        <?php foreach (STATUS_LABELS as $k => $l): ?>
            <a class="chip <?= $filter === $k ? 'chip-active' : '' ?>" href="?status=<?= e($k) ?>"><?= e($l) ?></a>
        <?php endforeach; ?>
    </div>
</section>

<section class="container">
    <?php if ($soonBooking):
        $soonYandexUrl = 'https://3.redirect.appmetrica.yandex.com/route?end-lat=' . rawurlencode((string)$soonBooking['lat'])
            . '&end-lon=' . rawurlencode((string)$soonBooking['lng'])
            . '&appmetrica_tracking_id=1178268795219780156';
        $soonDgisUrl = 'https://2gis.kz/search/' . rawurlencode($soonBooking['city'] . ', ' . $soonBooking['address']);
        $soonShareText = "⏰ Брондауға 30 минут қалды! Мейрамхана: {$soonBooking['rname']} ({$soonBooking['city']}, {$soonBooking['address']}), үстел: {$soonBooking['tlabel']}, уақыты: " . substr($soonBooking['reservation_time'], 0, 5) . ". Такси (Яндекс Go): {$soonYandexUrl} | 2ГИС: {$soonDgisUrl}";
    ?>
        <div style="background:#0f2926; color:#fff; padding:16px 20px; border-radius:16px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; box-shadow:0 10px 25px rgba(15,41,38,0.18);">
            <div>
                <div style="font-weight:700; font-size:1.02rem;">⏰ Брондауға 30 минут қалды — «<?= e($soonBooking['rname']) ?>»</div>
                <div style="font-size:0.88rem; color:#cbd5e1; margin-top:2px;">Мекенжай: <?= e($soonBooking['city']) ?>, <?= e($soonBooking['address']) ?> · Үстел: <?= e($soonBooking['tlabel']) ?></div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="<?= e($soonYandexUrl) ?>" target="_blank" rel="noopener" style="background:#fc3f1d; color:#fff; padding:9px 15px; border-radius:10px; text-decoration:none; font-weight:700; font-size:0.9rem;">🚕 Яндекс Go</a>
                <a href="<?= e($soonDgisUrl) ?>" target="_blank" rel="noopener" style="background:#16a34a; color:#fff; padding:9px 15px; border-radius:10px; text-decoration:none; font-weight:700; font-size:0.9rem;">🗺 2ГИС</a>
                <a href="https://wa.me/?text=<?= rawurlencode($soonShareText) ?>" target="_blank" rel="noopener" style="background:#25D366; color:#fff; padding:9px 14px; border-radius:10px; text-decoration:none; font-weight:700; font-size:0.9rem;">WhatsApp</a>
                <a href="https://t.me/share/url?url=<?= rawurlencode($soonYandexUrl) ?>&text=<?= rawurlencode($soonShareText) ?>" target="_blank" rel="noopener" style="background:#229ED9; color:#fff; padding:9px 14px; border-radius:10px; text-decoration:none; font-weight:700; font-size:0.9rem;">Telegram</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$rows): ?>
        <div class="empty">Брондар жоқ. <a href="<?= e(url('restaurants.php')) ?>">Мейрамхана таңдап, үстел брондаңыз</a>.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Мейрамхана және тапсырыс</th>
                        <th>Күні мен уақыты</th>
                        <th>Қонақ</th>
                        <th>Үстел</th>
                        <th>Мәртебе</th>
                        <th>Әрекеттер және жету жолы</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $b):
                    $active = in_array($b['status'], ['pending', 'confirmed'], true);
                    $isUpcoming = $active && ($b['reservation_date'] >= date('Y-m-d'));

                    // Яндекс Go (нақты координат бойынша)
                    $yandexTaxiUrl = 'https://3.redirect.appmetrica.yandex.com/route?end-lat=' . rawurlencode((string)$b['lat'])
                        . '&end-lon=' . rawurlencode((string)$b['lng'])
                        . '&appmetrica_tracking_id=1178268795219780156';

                    // 2ГИС (қала + мекенжай бойынша дәл ғимаратты ашады)
                    $dgisUrl = 'https://2gis.kz/search/' . rawurlencode($b['city'] . ', ' . $b['address']);

                    // WhatsApp / Telegram хабарлама мәтіні
                    $inviteMsg = "Брондауға 30 минут қалды! Мейрамхана: {$b['rname']} ({$b['city']}, {$b['address']}). Күні: "
                        . fmt_date($b['reservation_date']) . ', ' . substr($b['reservation_time'], 0, 5)
                        . ", Үстел: {$b['tlabel']}. Яндекс Go: {$yandexTaxiUrl} | 2ГИС: {$dgisUrl}";

                    // Алдын ала тапсырыс берілген тағамдар
                    $preorderItems = [];
                    if (!empty($b['preorder_details'])) {
                        $decoded = json_decode($b['preorder_details'], true);
                        if (is_array($decoded)) {
                            $preorderItems = $decoded;
                        }
                    }
                ?>
                    <tr>
                        <td data-label="Мейрамхана">
                            <a href="<?= e(url('restaurant.php?id=' . (int)$b['restaurant_id'])) ?>"><b><?= e($b['rname']) ?></b></a>
                            <div class="small muted">📍 <?= e($b['city']) ?>, <?= e($b['address']) ?></div>

                            <?php if ($preorderItems):
                                $orderSum = 0;
                            ?>
                                <div style="margin-top:8px; padding:8px 10px; background:#f8fafc; border-left:3px solid #0f4c45; border-radius:8px; font-size:0.84rem;">
                                    <b style="color:#0f4c45;">🍽 Алдын ала тапсырыс:</b>
                                    <ul style="margin:4px 0 4px 16px; padding:0;">
                                        <?php foreach ($preorderItems as $item):
                                            $lineTotal = (int)$item['price'] * (int)$item['qty'];
                                            $orderSum += $lineTotal;
                                        ?>
                                            <li><?= e($item['name']) ?> × <?= (int)$item['qty'] ?> — <b><?= number_format($lineTotal, 0, '', ' ') ?> ₸</b></li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <div style="font-weight:700; color:#111827;">Тағамдар сомасы: <?= number_format($orderSum, 0, '', ' ') ?> ₸</div>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Күні"><?= e(fmt_date($b['reservation_date'])) ?>, <?= e(substr($b['reservation_time'], 0, 5)) ?></td>
                        <td data-label="Қонақ"><?= (int)$b['guests'] ?></td>
                        <td data-label="Үстел"><?= e($b['tlabel']) ?> <small class="muted">(<?= (int)$b['seats'] ?> орын)</small></td>
                        <td data-label="Мәртебе"><span class="badge badge-<?= e($b['status']) ?>"><?= e(STATUS_LABELS[$b['status']]) ?></span></td>
                        <td class="actions">
                            <?php if ($isUpcoming): ?>
                                <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:6px;">
                                    <a class="btn btn-sm" style="background:#fc3f1d; color:#fff;" href="<?= e($yandexTaxiUrl) ?>" target="_blank" rel="noopener">🚕 Яндекс Go</a>
                                    <a class="btn btn-sm" style="background:#16a34a; color:#fff;" href="<?= e($dgisUrl) ?>" target="_blank" rel="noopener">🗺 2ГИС</a>
                                    <a class="btn btn-sm" style="background:#25D366; color:#fff;" href="https://wa.me/?text=<?= rawurlencode($inviteMsg) ?>" target="_blank" rel="noopener">WhatsApp</a>
                                    <a class="btn btn-sm" style="background:#229ED9; color:#fff;" href="https://t.me/share/url?url=<?= rawurlencode($yandexTaxiUrl) ?>&text=<?= rawurlencode($inviteMsg) ?>" target="_blank" rel="noopener">Telegram</a>
                                </div>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <a class="btn btn-sm btn-ghost" href="<?= e(url('edit_reservation.php?id=' . (int)$b['id'])) ?>">Өзгерту</a>
                                    <form method="post" class="inline" data-confirm="Броннан бас тартасыз ба?">
                                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="action" value="cancel">
                                        <button class="btn btn-sm btn-danger" type="submit">Бас тарту</button>
                                    </form>
                                </div>
                            <?php elseif (!$active): ?>
                                <form method="post" class="inline" data-confirm="Жазбаны жою керек пе?">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="action" value="delete">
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
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>