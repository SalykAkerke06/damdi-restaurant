<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/card.php';

$pdo = db();

// 1) GET параметрлерін қабылдап, тексеру
$q       = trim($_GET['q'] ?? '');
$cityId  = (int)($_GET['city'] ?? 0);
$cuisine = trim($_GET['cuisine'] ?? '');
$price   = (int)($_GET['price'] ?? 0);
$guests  = (int)($_GET['guests'] ?? 0);
$date    = trim($_GET['date'] ?? '');
$sort    = $_GET['sort'] ?? 'rating';
$page    = (int)($_GET['page'] ?? 1);

$sorts = [
    'rating'     => 'rating DESC, reviews_count DESC',
    'name'       => 'r.name ASC',
    'price_asc'  => 'r.price_level ASC, rating DESC',
    'price_desc' => 'r.price_level DESC, rating DESC',
    'new'        => 'r.id DESC',
];
if (!isset($sorts[$sort])) {
    $sort = 'rating';
}
$validDate = DateTime::createFromFormat('Y-m-d', $date) && $date >= date('Y-m-d');

// 2) Сүзгілерді дайындалған сұраныспен құру (SQL инъекциясынан қорғау)
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(r.name LIKE ? OR r.description LIKE ? OR r.address LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($cityId > 0) {
    $where[] = 'r.city_id = ?';
    $params[] = $cityId;
}
if ($cuisine !== '') {
    $where[] = 'r.cuisine = ?';
    $params[] = $cuisine;
}
if ($price >= 1 && $price <= 3) {
    $where[] = 'r.price_level = ?';
    $params[] = $price;
}
if ($guests > 0) {
    $where[] = 'EXISTS (SELECT 1 FROM dining_tables t WHERE t.restaurant_id = r.id AND t.seats >= ?)';
    $params[] = $guests;
}
if ($validDate) {
    // таңдалған күні тым көп брон жоқ (бір үстелге 4-тен аз) бос үстелі бар мейрамханалар
    $where[] = 'EXISTS (SELECT 1 FROM dining_tables t WHERE t.restaurant_id = r.id AND t.seats >= ?
                AND (SELECT COUNT(*) FROM reservations x WHERE x.table_id = t.id AND x.reservation_date = ?
                     AND x.status IN (\'pending\',\'confirmed\')) < 4)';
    $params[] = max(1, $guests);
    $params[] = $date;
}
$whereSql = implode(' AND ', $where);

// 3) Жалпы санын алып, беттерге бөлу
$st = $pdo->prepare("SELECT COUNT(*) FROM restaurants r WHERE $whereSql");
$st->execute($params);
$pg = paginate((int)$st->fetchColumn(), 6, $page);

$sql = RESTAURANT_SELECT . " WHERE $whereSql ORDER BY {$sorts[$sort]} LIMIT {$pg['per']} OFFSET {$pg['offset']}";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$cities   = $pdo->query('SELECT id, name FROM cities ORDER BY name')->fetchAll();
$cuisines = $pdo->query('SELECT DISTINCT cuisine FROM restaurants ORDER BY cuisine')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Мейрамханалар';
require __DIR__ . '/includes/header.php';
?>
<section class="container page-head">
    <h1>Мейрамханалар</h1>
    <p class="muted">Табылғаны: <b><?= (int)$pg['total'] ?></b></p>
</section>

<section class="container layout-filter">
    <form class="filters" method="get">
        <label>Іздеу
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Атауы немесе мекенжайы">
        </label>
        <label>Қала
            <select name="city" data-autosubmit>
                <option value="">Барлығы</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $cityId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Асхана түрі
            <select name="cuisine" data-autosubmit>
                <option value="">Барлығы</option>
                <?php foreach ($cuisines as $c): ?>
                    <option value="<?= e($c) ?>" <?= $cuisine === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Баға
            <select name="price" data-autosubmit>
                <option value="">Кез келген</option>
                <?php for ($i = 1; $i <= 3; $i++): ?>
                    <option value="<?= $i ?>" <?= $price === $i ? 'selected' : '' ?>><?= e(price_label($i)) ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label>Күні
            <input type="date" name="date" data-autosubmit value="<?= e($validDate ? $date : '') ?>" data-min-today>
        </label>
        <label>Қонақ саны
            <input type="number" name="guests" data-autosubmit min="1" max="12" value="<?= $guests > 0 ? $guests : '' ?>" placeholder="—">
        </label>
        <label>Сұрыптау
            <select name="sort" data-autosubmit>
                <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Рейтинг бойынша</option>
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Атауы бойынша (А–Я)</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Арзаннан қымбатқа</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Қымбаттан арзанға</option>
                <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Жаңалары</option>
            </select>
        </label>
        <div class="filter-actions">
            <button class="btn" type="submit">Қолдану</button>
            <a class="btn btn-ghost" href="<?= e(url('restaurants.php')) ?>">Тазалау</a>
        </div>
    </form>

    <div>
        <?php if (!$rows): ?>
            <div class="empty">Ештеңе табылмады. Сүзгілерді өзгертіп көріңіз.</div>
        <?php else: ?>
            <div class="grid grid-2">
                <?php foreach ($rows as $r) { echo restaurant_card($r, ['date' => $validDate ? $date : '', 'guests' => $guests ?: '']); } ?>
            </div>
            <?= pagination_html($pg) ?>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
