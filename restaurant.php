<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/card.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare(RESTAURANT_SELECT . ' WHERE r.id = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) {
    http_response_code(404);
    $pageTitle = 'Табылмады';
    require __DIR__ . '/includes/header.php';
    echo '<section class="container"><div class="empty">Мұндай мейрамхана жоқ. <a href="' . e(url('restaurants.php')) . '">Тізімге оралу</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$errors = [];
$form = [
    'date'    => trim($_GET['date'] ?? ''),
    'time'    => '',
    'guests'  => (int)($_GET['guests'] ?? 2) ?: 2,
    'comment' => '',
];
$slots = time_slots($r['open_time'], $r['close_time']);
$reviewErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    require_login();
    $action = $_POST['action'] ?? '';

    // ---- Брондау жасау (CREATE) ----
    if ($action === 'reserve') {
        $form = [
            'date'    => trim($_POST['date'] ?? ''),
            'time'    => trim($_POST['time'] ?? ''),
            'guests'  => (int)($_POST['guests'] ?? 0),
            'comment' => trim($_POST['comment'] ?? ''),
        ];
        $errors = validate_reservation($r, $form);
        if (!$errors) {
            $chosenId = (int)($_POST['selected_table'] ?? 0);
            if ($chosenId) {
                $check = $pdo->prepare("SELECT t.* FROM dining_tables t WHERE t.id=? AND t.restaurant_id=? AND t.seats>=? AND NOT EXISTS (SELECT 1 FROM reservations rr WHERE rr.table_id=t.id AND rr.reservation_date=? AND rr.status IN ('pending','confirmed') AND rr.reservation_time > SUBTIME(?, '02:00:00') AND rr.reservation_time < ADDTIME(?, '02:00:00'))");
                $check->execute([$chosenId, $id, $form['guests'], $form['date'], $form['time'] . ':00', $form['time'] . ':00']);
                $table = $check->fetch() ?: null;
            } else {
                $table = find_table($id, $form['date'], $form['time'], $form['guests']);
            }
            if (!$table) {
                $errors[] = 'Таңдалған үстел бос емес немесе қонақ санына сәйкес келмейді. Басқа үстелді таңдаңыз.';
            } else {
                $orderItems = json_decode($_POST['preorder_json'] ?? '[]', true);
                $validatedOrder = [];
                if (is_array($orderItems)) {
                    foreach (array_slice($orderItems, 0, 30) as $oi) {
                        $menuId = (int)($oi['id'] ?? 0);
                        $qty = max(1, min(20, (int)($oi['qty'] ?? 1)));
                        $miq = $pdo->prepare('SELECT id, name, price FROM menu_items WHERE id=? AND restaurant_id=?');
                        $miq->execute([$menuId, $id]);
                        $validItem = $miq->fetch();
                        if ($validItem) {
                            $validatedOrder[] = [
                                'id'    => (int)$validItem['id'],
                                'name'  => $validItem['name'],
                                'qty'   => $qty,
                                'price' => (int)$validItem['price'],
                            ];
                        }
                    }
                }
                $orderJson = $validatedOrder ? json_encode($validatedOrder, JSON_UNESCAPED_UNICODE) : null;
                $ins = $pdo->prepare('INSERT INTO reservations (user_id, restaurant_id, table_id, reservation_date, reservation_time, guests, comment, preorder_details, status)
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, "pending")');
                $ins->execute([current_user()['id'], $id, $table['id'], $form['date'], $form['time'] . ':00', $form['guests'], $form['comment'] ?: null, $orderJson]);
                flash('Брон қабылданды! Үстел ' . $table['label'] . ' (' . $table['seats'] . ' орын). Растауды күтіңіз.');
                redirect('my_reservations.php');
            }
        }
    }

    // ---- Пікір қалдыру / жаңарту ----
    if ($action === 'review') {
        $rating  = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['review_comment'] ?? '');
        if ($rating < 1 || $rating > 5) {
            $reviewErrors[] = 'Бағаны 1-ден 5-ке дейін таңдаңыз.';
        }
        if (mb_strlen($comment) < 5 || mb_strlen($comment) > 500) {
            $reviewErrors[] = 'Пікір 5–500 таңба аралығында болуы керек.';
        }
        if (!$reviewErrors) {
            $pdo->prepare('INSERT INTO reviews (user_id, restaurant_id, rating, comment) VALUES (?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = NOW()')
                ->execute([current_user()['id'], $id, $rating, $comment]);
            flash('Пікіріңіз сақталды. Рақмет!');
            redirect('restaurant.php?id=' . $id . '#reviews');
        }
    }

    // ---- Пікірді жою ----
    if ($action === 'delete_review') {
        $rid = (int)($_POST['review_id'] ?? 0);
        $u = current_user();
        if ($u['role'] === 'admin') {
            $pdo->prepare('DELETE FROM reviews WHERE id = ? AND restaurant_id = ?')->execute([$rid, $id]);
        } else {
            $pdo->prepare('DELETE FROM reviews WHERE id = ? AND restaurant_id = ? AND user_id = ?')->execute([$rid, $id, $u['id']]);
        }
        flash('Пікір жойылды.');
        redirect('restaurant.php?id=' . $id . '#reviews');
    }
}

// Мәзір санат бойынша
$st = $pdo->prepare('SELECT * FROM menu_items WHERE restaurant_id = ? ORDER BY FIELD(category, "starters","mains","desserts","drinks"), id');
$st->execute([$id]);
$menu = [];
foreach ($st->fetchAll() as $m) {
    $menu[$m['category']][] = $m;
}

$tableQuery = $pdo->prepare("SELECT t.*, CASE WHEN EXISTS (SELECT 1 FROM reservations rr WHERE rr.table_id=t.id AND rr.reservation_date=? AND rr.status IN ('pending','confirmed') AND rr.reservation_time > SUBTIME(?, '02:00:00') AND rr.reservation_time < ADDTIME(?, '02:00:00')) THEN 0 ELSE 1 END AS is_free FROM dining_tables t WHERE t.restaurant_id=? ORDER BY t.id");
$selectedDate = $form['date'] ?: date('Y-m-d');
$selectedTime = $form['time'] ?: (count($slots) ? $slots[0] : '18:00');
$tableQuery->execute([$selectedDate, $selectedTime . ':00', $selectedTime . ':00', $id]);
$diningTables = $tableQuery->fetchAll();

$st = $pdo->prepare('SELECT rv.*, u.name FROM reviews rv JOIN users u ON u.id = rv.user_id WHERE rv.restaurant_id = ? ORDER BY rv.created_at DESC');
$st->execute([$id]);
$reviews = $st->fetchAll();

$seats = $pdo->prepare('SELECT MAX(seats) FROM dining_tables WHERE restaurant_id = ?');
$seats->execute([$id]);
$maxSeats = (int)$seats->fetchColumn();

$myReview = null;
if (is_logged_in()) {
    foreach ($reviews as $rv) {
        if ((int)$rv['user_id'] === (int)current_user()['id']) {
            $myReview = $rv;
        }
    }
}

// Әр мейрамханаға арналған Instagram, 2ГИС және Яндекс Карталар сілтемелері
$instaUrl = !empty($r['instagram_url'])
    ? $r['instagram_url']
    : 'https://www.instagram.com/explore/tags/' . rawurlencode(preg_replace('/\s+/', '', mb_strtolower($r['name']))) . '/';
$dgisUrl = 'https://2gis.kz/search/' . rawurlencode($r['city_name'] . ', ' . $r['address'] . ' ' . $r['name']);
$yandexMapUrl = 'https://yandex.kz/maps/?pt=' . rawurlencode($r['lng'] . ',' . $r['lat']) . '&z=17&l=map';

// Әр мейрамханаға жеке 2D зал схемасы (4 түрлі архитектуралық орналасу, терезеге тимейді)
$hallLayouts = [
    // 0: Панорамалық терезе + П-тәрізді зал
    0 => [
        'window' => 'ПАНОРАМАЛЫҚ ТЕРЕЗЕ · VIEW',
        'stage'  => 'ОРТАЛЫҚ ЗАЛ',
        'coords' => [[14, 30], [38, 30], [62, 30], [86, 30], [14, 72], [38, 72], [62, 72], [86, 72]],
    ],
    // 1: Атриум және VIP аймақтар
    1 => [
        'window' => 'ТЕРРАСА ЖӘНЕ ТЕРЕЗЕ',
        'stage'  => 'VIP АЙМАҚ · LOUNGE',
        'coords' => [[16, 28], [84, 28], [16, 54], [50, 36], [84, 54], [24, 78], [50, 74], [76, 78]],
    ],
    // 2: Диагональды заманауи зал
    2 => [
        'window' => 'ЖАРЫҚ ВИТРАЖ · ТЕРЕЗЕ',
        'stage'  => 'АШЫҚ АСХАНА · BAR',
        'coords' => [[15, 29], [48, 29], [82, 29], [31, 52], [66, 52], [15, 75], [48, 75], [82, 75]],
    ],
    // 3: Дөңгелек сахна айналасындағы зал
    3 => [
        'window' => 'БАҚША КӨРІНІСІ · ТЕРЕЗЕ',
        'stage'  => 'САХНА · ЖАНДЫ МУЗЫКА',
        'coords' => [[22, 28], [50, 27], [78, 28], [15, 53], [85, 53], [22, 77], [50, 78], [78, 77]],
    ],
];
$currentHall = $hallLayouts[$id % count($hallLayouts)];

$needMap = true;
$pageTitle = $r['name'];
require __DIR__ . '/includes/header.php';
?>
<section class="detail-hero" style="--cover:url('<?= e(img($r['image'], (int)$r['id'])) ?>')">
    <div class="container">
        <span class="chip chip-light"><?= e($r['cuisine']) ?></span>
        <h1><?= e($r['name']) ?></h1>
        <p>📍 <?= e($r['city_name']) ?>, <?= e($r['address']) ?></p>
        <p class="hero-meta">
            <?php if ((float)$r['rating'] > 0): ?><?= stars((float)$r['rating']) ?> <b><?= e($r['rating']) ?></b> (<?= (int)$r['reviews_count'] ?> пікір)<?php else: ?>Әлі пікір жоқ<?php endif; ?>
            &nbsp;|&nbsp; <?= e(price_label((int)$r['price_level'])) ?>
            &nbsp;|&nbsp; 🕒 <?= e(substr($r['open_time'], 0, 5)) ?>–<?= e(substr($r['close_time'], 0, 5)) ?>
        </p>
    </div>
</section>

<section class="container detail-layout">
    <div class="detail-main">
        <h2>Мейрамхана туралы</h2>
        <p><?= nl2br(e($r['description'])) ?></p>
        <p class="muted">Байланыс: <a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $r['phone'])) ?>"><?= e($r['phone']) ?></a></p>

        <div class="restaurant-social" style="display:flex; gap:10px; flex-wrap:wrap; margin:14px 0 20px 0;">
            <a class="social-link" style="background:linear-gradient(45deg,#f09433,#e6683c,#dc2743,#cc2366,#bc1888); color:#fff; border:none; padding:9px 16px; border-radius:99px; font-weight:600; text-decoration:none;" href="<?= e($instaUrl) ?>" target="_blank" rel="noopener">◎ Instagram</a>
            <a class="social-link" style="background:#16a34a; color:#fff; border:none; padding:9px 16px; border-radius:99px; font-weight:600; text-decoration:none;" href="<?= e($dgisUrl) ?>" target="_blank" rel="noopener">🗺 2ГИС-те ашу</a>
            <a class="social-link" style="background:#fc3f1d; color:#fff; border:none; padding:9px 16px; border-radius:99px; font-weight:600; text-decoration:none;" href="<?= e($yandexMapUrl) ?>" target="_blank" rel="noopener">📍 Яндекс Карталар</a>
            <?php if (!empty($r['youtube_url'])): ?>
                <a class="social-link" style="background:#ef4444; color:#fff; border:none; padding:9px 16px; border-radius:99px; font-weight:600; text-decoration:none;" href="<?= e($r['youtube_url']) ?>" target="_blank" rel="noopener">▶ YouTube</a>
            <?php endif; ?>
            <?php if (!empty($r['tiktok_url'])): ?>
                <a class="social-link" style="background:#111827; color:#fff; border:none; padding:9px 16px; border-radius:99px; font-weight:600; text-decoration:none;" href="<?= e($r['tiktok_url']) ?>" target="_blank" rel="noopener">♪ TikTok</a>
            <?php endif; ?>
        </div>

        <?php if (!empty($r['youtube_url'])):
            $ytId = '';
            if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})~', $r['youtube_url'], $ym)) $ytId = $ym[1];
            if ($ytId): ?>
                <div class="restaurant-video"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($ytId) ?>" title="<?= e($r['name']) ?> видеосы" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>
            <?php endif; endif; ?>

        <section class="menu-experience" id="menu">
            <div class="experience-heading">
                <div>
                    <span class="eyebrow">CHEF'S SELECTION</span>
                    <h2>Мәзірден таңдаңыз</h2>
                    <p class="muted">Ұнаған тағамдарыңызды себетке қосып, брондаумен бірге алдын ала тапсырыс беріңіз.</p>
                </div>
                <span class="menu-mark">✦</span>
            </div>
            <?php if (!$menu): ?>
                <div class="empty">Мәзір әлі толтырылмаған. Әкімші панелінен тағам қосуға болады.</div>
            <?php else: ?>
                <div class="tabs menu-tabs" role="tablist">
                    <button class="tab active" data-tab="all">Барлығы</button>
                    <?php foreach (MENU_CATEGORIES as $key => $label): if (empty($menu[$key])) continue; ?>
                        <button class="tab" data-tab="<?= e($key) ?>"><?= e(MENU_ICONS[$key] . ' ' . $label) ?></button>
                    <?php endforeach; ?>
                </div>
                <?php foreach (MENU_CATEGORIES as $key => $label): if (empty($menu[$key])) continue; ?>
                    <div class="menu-group" data-group="<?= e($key) ?>">
                        <h3><?= e($label) ?></h3>
                        <div class="food-grid">
                            <?php foreach ($menu[$key] as $mi): ?>
                                <article class="food-card">
                                    <div class="food-art food-<?= e($key) ?>">
                                        <?php $foodFallback = menu_photo($key, $mi['name'], (int)$mi['id']); ?>
                                        <img src="<?= e(img($mi['image'] ?: $foodFallback, (int)$mi['id'])) ?>" data-fallback="<?= e($foodFallback) ?>" onerror="this.onerror=null;this.src=this.dataset.fallback" alt="<?= e($mi['name']) ?>" loading="lazy">
                                        <small>ДӘМДІ</small>
                                    </div>
                                    <div class="food-info">
                                        <b><?= e($mi['name']) ?></b>
                                        <p><?= e($mi['description']) ?></p>
                                        <div class="food-bottom">
                                            <strong><?= number_format((int)$mi['price'], 0, '', ' ') ?> ₸</strong>
                                            <button type="button" class="add-food" data-id="<?= (int)$mi['id'] ?>" data-name="<?= e($mi['name']) ?>" data-price="<?= (int)$mi['price'] ?>" aria-label="Қосу">+</button>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <aside class="food-cart" id="food-cart">
                <div>
                    <b>Алдын ала тапсырыс</b>
                    <span id="cart-count">Әзірге тағам таңдалмады</span>
                </div>
                <div class="cart-total">
                    <strong id="cart-total">0 ₸</strong>
                    <button type="button" class="btn btn-accent btn-sm" id="cart-checkout">Тапсырысты брондауға қосу</button>
                </div>
                <div id="cart-lines" class="cart-lines"></div>
            </aside>
        </section>

        <section class="floor-section" id="floor-plan">
            <div class="experience-heading">
                <div>
                    <span class="eyebrow">YOUR PLACE, YOUR MOMENT</span>
                    <h2>Залдан үстел таңдаңыз</h2>
                    <p class="muted">Күні мен уақытын өзгерткенде бос орындар жаңарады.</p>
                </div>
            </div>
            <div class="floor-toolbar">
                <div class="floor-legend">
                    <span><i class="dot free"></i> Бос</span>
                    <span><i class="dot busy"></i> Бос емес</span>
                    <span><i class="dot chosen"></i> Таңдалды</span>
                </div>
                <button type="button" class="btn btn-ghost btn-sm" id="view3d">◇ 3D-көрініспен таңдау</button>
            </div>
            <div class="floor-plan" id="floor-plan-view" style="min-height:410px;">
                <div class="floor-window"><?= e($currentHall['window']) ?></div>
                <div class="floor-stage" style="top:54%; opacity:0.45;"><span><?= e($currentHall['stage']) ?></span></div>
                <?php
                $coordsList = $currentHall['coords'];
                foreach ($diningTables as $ti => $tb):
                    if (isset($coordsList[$ti])) {
                        $xPos = $coordsList[$ti][0];
                        $yPos = $coordsList[$ti][1];
                    } else {
                        $col = $ti % 4;
                        $row = intdiv($ti, 4);
                        $xPos = 15 + ($col * 23);
                        $yPos = 30 + ($row * 24);
                    }
                ?>
                    <button type="button" class="floor-table <?= $tb['is_free'] ? 'is-free' : 'is-busy' ?>"
                            data-table="<?= (int)$tb['id'] ?>"
                            data-seats="<?= (int)$tb['seats'] ?>"
                            <?= !$tb['is_free'] ? 'disabled' : '' ?>
                            style="--x:<?= $xPos ?>%; --y:<?= $yPos ?>%;">
                        <b><?= e($tb['label']) ?></b>
                        <small><?= (int)$tb['seats'] ?> орын</small>
                    </button>
                <?php endforeach; ?>
                <?php if (!$diningTables): ?><p class="empty">Бұл мейрамханада үстелдер әлі тіркелмеген.</p><?php endif; ?>
            </div>
            <p class="floor-selected" id="floor-selected">Брондау үшін бос үстелді таңдаңыз.</p>
        </section>

        <h2>Картадағы орны</h2>
        <div id="restaurant-map" class="map" data-lat="<?= e($r['lat']) ?>" data-lng="<?= e($r['lng']) ?>" data-name="<?= e($r['name']) ?>"></div>
        <p class="muted small" style="margin-top:8px;">
            <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= e($r['lat']) ?>&mlon=<?= e($r['lng']) ?>#map=17/<?= e($r['lat']) ?>/<?= e($r['lng']) ?>">OpenStreetMap-та ашу</a> ·
            <a target="_blank" rel="noopener" href="<?= e($dgisUrl) ?>">2ГИС-те іздеу</a>
        </p>

        <h2 id="reviews">Пікірлер</h2>
        <?php foreach ($reviewErrors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <?php if (is_logged_in()): ?>
            <form method="post" class="review-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="review">
                <h3><?= $myReview ? 'Пікіріңізді өзгерту' : 'Пікір қалдыру' ?></h3>
                <label>Баға
                    <select name="rating" required>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <option value="<?= $i ?>" <?= ($myReview['rating'] ?? 5) == $i ? 'selected' : '' ?>><?= str_repeat('★', $i) ?> (<?= $i ?>)</option>
                        <?php endfor; ?>
                    </select>
                </label>
                <label>Пікір
                    <textarea name="review_comment" rows="3" maxlength="500" required><?= e($_POST['review_comment'] ?? ($myReview['comment'] ?? '')) ?></textarea>
                </label>
                <button class="btn" type="submit">Жіберу</button>
            </form>
        <?php else: ?>
            <p class="muted"><a href="<?= e(url('login.php?next=restaurant.php%3Fid%3D' . $id)) ?>">Кіріңіз</a>, пікір қалдыру үшін.</p>
        <?php endif; ?>

        <?php foreach ($reviews as $rv): ?>
            <article class="review">
                <div class="review-head">
                    <span class="avatar-sm"><?= e(mb_strtoupper(mb_substr($rv['name'], 0, 1))) ?></span>
                    <div><b><?= e($rv['name']) ?></b><div class="small muted"><?= e(fmt_date($rv['created_at'])) ?></div></div>
                    <?= stars((float)$rv['rating']) ?>
                </div>
                <p><?= nl2br(e($rv['comment'])) ?></p>
                <?php if (is_logged_in() && (is_admin() || (int)$rv['user_id'] === (int)current_user()['id'])): ?>
                    <form method="post" class="inline" data-confirm="Пікірді жоюға сенімдісіз бе?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_review">
                        <input type="hidden" name="review_id" value="<?= (int)$rv['id'] ?>">
                        <button class="link-danger" type="submit">Жою</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>

    <aside class="detail-side">
        <form method="post" class="book-card" id="book">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reserve">
            <input type="hidden" name="selected_table" id="selected-table" value="">
            <input type="hidden" name="preorder_json" id="preorder-json" value="">
            <h3>Брондауды аяқтау</h3>
            <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
            <label>Күні
                <input type="date" name="date" value="<?= e($form['date']) ?>" required data-min-today>
            </label>
            <label>Уақыты
                <select name="time" required>
                    <option value="">Таңдаңыз</option>
                    <?php foreach ($slots as $s): ?>
                        <option value="<?= e($s) ?>" <?= $form['time'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Қонақ саны <small class="muted">(ең көбі <?= $maxSeats ?>)</small>
                <input type="number" name="guests" min="1" max="<?= max(1, $maxSeats) ?>" value="<?= (int)$form['guests'] ?>" required>
            </label>
            <label>Тілек <small class="muted">(міндетті емес)</small>
                <textarea name="comment" rows="2" maxlength="250" placeholder="Мысалы: туған күнге торт әкелеміз"><?= e($form['comment']) ?></textarea>
            </label>
            <?php if (is_logged_in()): ?>
                <button class="btn btn-accent btn-block" type="submit">Брондау</button>
            <?php else: ?>
                <a class="btn btn-accent btn-block" href="<?= e(url('login.php?next=restaurant.php%3Fid%3D' . $id)) ?>">Брондау үшін кіріңіз</a>
            <?php endif; ?>
            <p class="muted small">Алдымен залдан үстел таңдаңыз. Әр брон үстелді 2 сағатқа ұстайды. Бас тарту — «Менің брондарым» бетінде.</p>
        </form>
    </aside>
</section>
<script src="<?= e(url('assets/js/experience.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>