<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$data = ['city_id' => '', 'name' => '', 'cuisine' => '', 'description' => '', 'address' => '', 'lat' => '', 'lng' => '',
         'phone' => '', 'price_level' => 2, 'open_time' => '11:00', 'close_time' => '23:00', 'image' => null, 'youtube_url' => '', 'instagram_url' => '', 'tiktok_url' => ''];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM restaurants WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('Мейрамхана табылмады.', 'error');
        redirect('admin/restaurants.php');
    }
    $data = $row;
    $data['open_time'] = substr($row['open_time'], 0, 5);
    $data['close_time'] = substr($row['close_time'], 0, 5);
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['city_id', 'name', 'cuisine', 'description', 'address', 'lat', 'lng', 'phone', 'price_level', 'open_time', 'close_time', 'youtube_url', 'instagram_url', 'tiktok_url'] as $k) {
        $data[$k] = trim($_POST[$k] ?? '');
    }
    $cityOk = $pdo->prepare('SELECT COUNT(*) FROM cities WHERE id = ?');
    $cityOk->execute([(int)$data['city_id']]);
    if (!$cityOk->fetchColumn()) { $errors[] = 'Қаланы таңдаңыз.'; }
    if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 100) { $errors[] = 'Атауы 2–100 таңба болуы керек.'; }
    if ($data['cuisine'] === '' || mb_strlen($data['cuisine']) > 40) { $errors[] = 'Асхана түрін көрсетіңіз.'; }
    if (mb_strlen($data['description']) < 20) { $errors[] = 'Сипаттама кемінде 20 таңба болуы керек.'; }
    if ($data['address'] === '') { $errors[] = 'Мекенжайды жазыңыз.'; }
    if (!is_numeric($data['lat']) || $data['lat'] < -90 || $data['lat'] > 90 || !is_numeric($data['lng']) || $data['lng'] < -180 || $data['lng'] > 180) {
        $errors[] = 'Координаттар дұрыс емес (мысалы: 43.238949 және 76.889709).';
    }
    if (!preg_match('/^\+?[0-9\s\-()]{10,18}$/', $data['phone'])) { $errors[] = 'Телефон форматы дұрыс емес.'; }
    if (!in_array((int)$data['price_level'], [1, 2, 3], true)) { $errors[] = 'Баға деңгейін таңдаңыз.'; }
    if (!preg_match('/^\d{2}:\d{2}$/', $data['open_time']) || !preg_match('/^\d{2}:\d{2}$/', $data['close_time']) || $data['open_time'] >= $data['close_time']) {
        $errors[] = 'Жұмыс уақыты дұрыс емес (ашылу уақыты жабылудан ерте болуы керек).';
    }
    foreach (['youtube_url','instagram_url','tiktok_url'] as $socialKey) {
        if ($data[$socialKey] !== '' && !filter_var($data[$socialKey], FILTER_VALIDATE_URL)) $errors[] = 'Әлеуметтік желі сілтемесін https:// форматында енгізіңіз.';
    }
    [$newImg, $upErr] = upload_image($_FILES['image'] ?? [], 'rest');
    if ($upErr) { $errors[] = $upErr; }

    if (!$errors) {
        $vals = [(int)$data['city_id'], $data['name'], $data['cuisine'], $data['description'], $data['address'],
                 $data['lat'], $data['lng'], $data['phone'], (int)$data['price_level'], $data['open_time'] . ':00', $data['close_time'] . ':00',
                 $data['youtube_url'] ?: null, $data['instagram_url'] ?: null, $data['tiktok_url'] ?: null];
        if ($id) {
            $img = $newImg ?: $data['image'];
            if ($newImg) { delete_upload($data['image']); }
            $pdo->prepare('UPDATE restaurants SET city_id=?, name=?, cuisine=?, description=?, address=?, lat=?, lng=?, phone=?, price_level=?, open_time=?, close_time=?, youtube_url=?, instagram_url=?, tiktok_url=?, image=? WHERE id=?')
                ->execute(array_merge($vals, [$img, $id]));
            flash('Мейрамхана жаңартылды.');
        } else {
            $img = $newImg ?: 'assets/images/cover-european.svg';
            $pdo->prepare('INSERT INTO restaurants (city_id, name, cuisine, description, address, lat, lng, phone, price_level, open_time, close_time, youtube_url, instagram_url, tiktok_url, image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute(array_merge($vals, [$img]));
            $id = (int)$pdo->lastInsertId();
            flash('Мейрамхана қосылды. Енді мәзір мен үстелдерді толтырыңыз.');
            redirect('admin/menu.php?restaurant_id=' . $id);
        }
        redirect('admin/restaurants.php');
    }
}

$cities = $pdo->query('SELECT id, name FROM cities ORDER BY name')->fetchAll();
$pageTitle = $id ? 'Мейрамхананы өзгерту' : 'Жаңа мейрамхана';
require __DIR__ . '/../includes/header.php';
?>
<section class="container page-head"><h1><?= e($pageTitle) ?></h1><?php require __DIR__ . '/../includes/admin_nav.php'; ?></section>
<section class="container">
    <form method="post" enctype="multipart/form-data" class="panel form-grid">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <?php foreach ($errors as $er): ?><div class="alert alert-error span-2"><?= e($er) ?></div><?php endforeach; ?>
        <label>Атауы <input type="text" name="name" value="<?= e($data['name']) ?>" required maxlength="100"></label>
        <label>Қала
            <select name="city_id" required>
                <option value="">Таңдаңыз</option>
                <?php foreach ($cities as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$data['city_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Асхана түрі <input type="text" name="cuisine" value="<?= e($data['cuisine']) ?>" required maxlength="40" list="cuisines" placeholder="Қазақ асханасы">
            <datalist id="cuisines"><option>Қазақ асханасы</option><option>Итальян</option><option>Жапон</option><option>Грузин</option><option>Түрік</option><option>Еуропалық</option></datalist>
        </label>
        <label>Баға деңгейі
            <select name="price_level"><?php for ($i = 1; $i <= 3; $i++): ?><option value="<?= $i ?>" <?= (int)$data['price_level'] === $i ? 'selected' : '' ?>><?= e(price_label($i)) ?></option><?php endfor; ?></select>
        </label>
        <label class="span-2">Мекенжай <input type="text" name="address" value="<?= e($data['address']) ?>" required></label>
        <label>Ендік (lat) <input type="text" name="lat" value="<?= e($data['lat']) ?>" required placeholder="43.238949"></label>
        <label>Бойлық (lng) <input type="text" name="lng" value="<?= e($data['lng']) ?>" required placeholder="76.889709"></label>
        <label>Телефон <input type="tel" name="phone" value="<?= e($data['phone']) ?>" required></label>
        <div class="two-inputs">
            <label>Ашылады <input type="time" name="open_time" value="<?= e($data['open_time']) ?>" required></label>
            <label>Жабылады <input type="time" name="close_time" value="<?= e($data['close_time']) ?>" required></label>
        </div>
        <label class="span-2">Сипаттама <textarea name="description" rows="4" required><?= e($data['description']) ?></textarea></label>
        <label>YouTube видео сілтемесі <input type="url" name="youtube_url" value="<?= e($data['youtube_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=..."></label>
        <label>Instagram сілтемесі <input type="url" name="instagram_url" value="<?= e($data['instagram_url'] ?? '') ?>" placeholder="https://www.instagram.com/..."></label>
        <label>TikTok сілтемесі <input type="url" name="tiktok_url" value="<?= e($data['tiktok_url'] ?? '') ?>" placeholder="https://www.tiktok.com/@..."></label>
        <label class="span-2">Мұқаба суреті <small class="muted">(JPG/PNG/WEBP, ≤ 2 МБ)</small>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
        </label>
        <?php if ($data['image']): ?><img class="preview span-2" src="<?= e(img($data['image'])) ?>" alt="Қазіргі сурет"><?php endif; ?>
        <div class="span-2 form-actions">
            <button class="btn" type="submit">Сақтау</button>
            <a class="btn btn-ghost" href="<?= e(url('admin/restaurants.php')) ?>">Болдырмау</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
