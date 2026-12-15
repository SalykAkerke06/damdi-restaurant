<?php
// Барлық беттерде ең алдымен қосылатын көмекші функциялар
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

const MENU_CATEGORIES = [
    'starters' => 'Тіскебасарлар',
    'mains'    => 'Негізгі тағамдар',
    'desserts' => 'Тәттілер',
    'drinks'   => 'Сусындар',
];
const MENU_ICONS = ['starters' => '🥗', 'mains' => '🍖', 'desserts' => '🍰', 'drinks' => '🍵'];
const STATUS_LABELS = [
    'pending'   => 'Күтуде',
    'confirmed' => 'Расталды',
    'cancelled' => 'Бас тартылды',
    'completed' => 'Аяқталды',
];

/* ---------- Жалпы ---------- */

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function flash(?string $msg = null, string $type = 'success')
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// Әр мейрамханаға әдемі, нақты интерьер/тағам суретін береді
function img(?string $path, int $seed = 1): string
{
    $restaurantPhotos = [
        'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1000&q=80',
        'https://images.unsplash.com/photo-1552566626-52f8b828add9?auto=format&fit=crop&w=1000&q=80',
        'https://images.unsplash.com/photo-1559339352-11d035aa65de?auto=format&fit=crop&w=1000&q=80',
        'https://images.unsplash.com/photo-1544148103-0773bf10d330?auto=format&fit=crop&w=1000&q=80',
        'https://images.unsplash.com/photo-1550966871-3ed3cdb5ed0c?auto=format&fit=crop&w=1000&q=80',
        'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1000&q=80',
    ];

    if (!$path || str_ends_with($path, '.svg')) {
        return $restaurantPhotos[abs($seed) % count($restaurantPhotos)];
    }
    if (preg_match('~^https?://~', $path)) {
        return $path;
    }
    $localFile = dirname(__DIR__) . '/' . ltrim($path, '/');
    if (is_file($localFile)) {
        return url($path);
    }
    return $restaurantPhotos[abs($seed) % count($restaurantPhotos)];
}

// Әр тағамның атауына қарай жеке әдемі фотосурет береді
function menu_photo(?string $category, ?string $name = null, int $id = 0): string
{
    $n = mb_strtolower(trim((string)$name));

    $exactPhotos = [
        // Грузин / Кавказ асханасы
        'пхали' => 'https://images.unsplash.com/photo-1540420773420-3366772f4999?auto=format&fit=crop&w=600&q=80',
        'лобио' => 'https://images.unsplash.com/photo-1547592166-23ac45744acd?auto=format&fit=crop&w=600&q=80',
        'сулугуни' => 'https://images.unsplash.com/photo-1528207776546-365bb710ee93?auto=format&fit=crop&w=600&q=80',
        'хачапури' => 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=600&q=80',
        'хинкали' => 'https://images.unsplash.com/photo-1496116218417-1a781b1c416c?auto=format&fit=crop&w=600&q=80',
        'шашлық' => 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?auto=format&fit=crop&w=600&q=80',
        'чахохбили' => 'https://images.unsplash.com/photo-1598515214211-89d3c73ae83b?auto=format&fit=crop&w=600&q=80',
        'чурчхела' => 'https://images.unsplash.com/photo-1548943487-a2e4e43b4853?auto=format&fit=crop&w=600&q=80',
        'пахлава' => 'https://images.unsplash.com/photo-1519676867240-f03562e64548?auto=format&fit=crop&w=600&q=80',
        'баклава' => 'https://images.unsplash.com/photo-1519676867240-f03562e64548?auto=format&fit=crop&w=600&q=80',
        'тархун' => 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=600&q=80',
        'боржоми' => 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?auto=format&fit=crop&w=600&q=80',

        // Қазақ ұлттық асханасы
        'қазы' => 'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=600&q=80',
        'ащы салат' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=600&q=80',
        'бауырсақ' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?auto=format&fit=crop&w=600&q=80',
        'бешбармақ' => 'https://images.unsplash.com/photo-1603360946369-dc9bb6258143?auto=format&fit=crop&w=600&q=80',
        'қуырдақ' => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=600&q=80',
        'лағман' => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?auto=format&fit=crop&w=600&q=80',
        'қазан-кәуап' => 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?auto=format&fit=crop&w=600&q=80',
        'чак-чак' => 'https://images.unsplash.com/photo-1551024601-bec78aea704b?auto=format&fit=crop&w=600&q=80',
        'жент' => 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=600&q=80',
        'қымыз' => 'https://images.unsplash.com/photo-1550583724-b2692b85b150?auto=format&fit=crop&w=600&q=80',
        'шұбат' => 'https://images.unsplash.com/photo-1550583724-b2692b85b150?auto=format&fit=crop&w=600&q=80',
        'шай' => 'https://images.unsplash.com/photo-1544787219-7f47ccb76574?auto=format&fit=crop&w=600&q=80',

        // Итальян / Еуропа асханасы
        'брускетта' => 'https://images.unsplash.com/photo-1572695157366-5e585ab2b69f?auto=format&fit=crop&w=600&q=80',
        'капрезе' => 'https://images.unsplash.com/photo-1592417817098-8fd3d9eb14a5?auto=format&fit=crop&w=600&q=80',
        'карпаччо' => 'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=600&q=80',
        'карбонара' => 'https://images.unsplash.com/photo-1612874742237-6526221588e3?auto=format&fit=crop&w=600&q=80',
        'паста' => 'https://images.unsplash.com/photo-1563379926898-05f4575a45d8?auto=format&fit=crop&w=600&q=80',
        'лазанья' => 'https://images.unsplash.com/photo-1574894709920-11b28e7367e3?auto=format&fit=crop&w=600&q=80',
        'пицца' => 'https://images.unsplash.com/photo-1574071318508-1cdbab80d002?auto=format&fit=crop&w=600&q=80',
        'ризотто' => 'https://images.unsplash.com/photo-1476124369491-e7addf5db371?auto=format&fit=crop&w=600&q=80',
        'тирамису' => 'https://images.unsplash.com/photo-1571877227200-a0d98ea607e9?auto=format&fit=crop&w=600&q=80',
        'панна котта' => 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=600&q=80',
        'цезарь' => 'https://images.unsplash.com/photo-1550304943-4f24f54ddde9?auto=format&fit=crop&w=600&q=80',
        'стейк' => 'https://images.unsplash.com/photo-1600891964092-4316c288032e?auto=format&fit=crop&w=600&q=80',
        'лосос' => 'https://images.unsplash.com/photo-1467003909585-2f8a72700288?auto=format&fit=crop&w=600&q=80',
        'чизкейк' => 'https://images.unsplash.com/photo-1533134242443-d4fd215305ad?auto=format&fit=crop&w=600&q=80',
        'крем-брюле' => 'https://images.unsplash.com/photo-1470124182917-cc6e71b22ecc?auto=format&fit=crop&w=600&q=80',

        // Жапон асханасы
        'мисо' => 'https://images.unsplash.com/photo-1547592166-23ac45744acd?auto=format&fit=crop&w=600&q=80',
        'эдамаме' => 'https://images.unsplash.com/photo-1615361200141-f45040f367be?auto=format&fit=crop&w=600&q=80',
        'гёдза' => 'https://images.unsplash.com/photo-1496116218417-1a781b1c416c?auto=format&fit=crop&w=600&q=80',
        'ролл' => 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?auto=format&fit=crop&w=600&q=80',
        'рамэн' => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?auto=format&fit=crop&w=600&q=80',
        'темпура' => 'https://images.unsplash.com/photo-1581184953963-d15972933db1?auto=format&fit=crop&w=600&q=80',
        'моти' => 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?auto=format&fit=crop&w=600&q=80',
        'матча' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=600&q=80',

        // Түрік және сусындар
        'кебаб' => 'https://images.unsplash.com/photo-1529006557810-274b9b2fc783?auto=format&fit=crop&w=600&q=80',
        'искендер' => 'https://images.unsplash.com/photo-1529006557810-274b9b2fc783?auto=format&fit=crop&w=600&q=80',
        'пиде' => 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=600&q=80',
        'кюнефе' => 'https://images.unsplash.com/photo-1519676867240-f03562e64548?auto=format&fit=crop&w=600&q=80',
        'кофе' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=600&q=80',
        'эспрессо' => 'https://images.unsplash.com/photo-1510591509098-f4fdc6d0ff04?auto=format&fit=crop&w=600&q=80',
        'капучино' => 'https://images.unsplash.com/photo-1534778101976-62847782c213?auto=format&fit=crop&w=600&q=80',
        'лимонад' => 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=600&q=80',
        'шырын' => 'https://images.unsplash.com/photo-1613478223719-2ab802602423?auto=format&fit=crop&w=600&q=80',
        'айран' => 'https://images.unsplash.com/photo-1550583724-b2692b85b150?auto=format&fit=crop&w=600&q=80',
        'су' => 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?auto=format&fit=crop&w=600&q=80',
    ];

    foreach ($exactPhotos as $keyword => $photoUrl) {
        if ($n !== '' && str_contains($n, $keyword)) {
            return $photoUrl;
        }
    }

    $categoryFallbacks = [
        'starters' => 'https://images.unsplash.com/photo-1540420773420-3366772f4999?auto=format&fit=crop&w=600&q=80',
        'mains'    => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=600&q=80',
        'desserts' => 'https://images.unsplash.com/photo-1551024601-bec78aea704b?auto=format&fit=crop&w=600&q=80',
        'drinks'   => 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=600&q=80',
    ];

    return $categoryFallbacks[$category] ?? $categoryFallbacks['mains'];
}

function price_label(int $lvl): string
{
    return str_repeat('₸', max(1, min(3, $lvl)));
}

function stars(float $r): string
{
    $full = (int)round($r);
    return '<span class="stars" aria-label="Рейтинг ' . e($r) . '">' . str_repeat('★', $full) . str_repeat('☆', 5 - $full) . '</span>';
}

function fmt_date(string $d): string
{
    return date('d.m.Y', strtotime($d));
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Қауіпсіздік белгісі жарамсыз. Бетті жаңартып, қайта көріңіз.');
    }
}

/* ---------- Аутентификация және рөлдер ---------- */

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT id, name, email, phone, role, avatar FROM users WHERE id = ?');
            $st->execute([$_SESSION['user_id']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('Бұл бетке кіру үшін жүйеге кіріңіз.', 'error');
        redirect('login.php?next=' . urlencode(basename($_SERVER['SCRIPT_NAME']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')));
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        flash('Бұл бөлімге тек әкімшіге рұқсат.', 'error');
        redirect('index.php');
    }
}

/* ---------- Файл жүктеу (тексерумен) ---------- */

function upload_image(array $f, string $prefix): array
{
    if (!isset($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Файлды жүктеу кезінде қате шықты.'];
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        return [null, 'Файл көлемі 2 МБ-тан аспауы керек.'];
    }
    $info = @getimagesize($f['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($allowed[$info[2]])) {
        return [null, 'Тек JPG, PNG немесе WEBP форматындағы суреттерге рұқсат.'];
    }
    $dir = dirname(__DIR__) . '/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Файлды сақтау мүмкін болмады.'];
    }
    return ['uploads/' . $name, null];
}

function delete_upload(?string $path): void
{
    if ($path && strpos($path, 'uploads/') === 0) {
        $file = dirname(__DIR__) . '/' . $path;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

/* ---------- Беттерге бөлу ---------- */

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}

function pagination_html(array $p): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $link = function (int $n, string $label, bool $active = false, bool $disabled = false) {
        if ($disabled) {
            return '<span class="page disabled">' . $label . '</span>';
        }
        $q = http_build_query(array_merge($_GET, ['page' => $n]));
        return '<a class="page' . ($active ? ' active' : '') . '" href="?' . e($q) . '">' . $label . '</a>';
    };
    $html = '<nav class="pagination" aria-label="Беттер">';
    $html .= $link($p['page'] - 1, '‹', false, $p['page'] <= 1);
    for ($i = 1; $i <= $p['pages']; $i++) {
        $html .= $link($i, (string)$i, $i === $p['page']);
    }
    $html .= $link($p['page'] + 1, '›', false, $p['page'] >= $p['pages']);
    return $html . '</nav>';
}

/* ---------- Брондау логикасы ---------- */

function time_slots(string $open, string $close): array
{
    $slots = [];
    $t = strtotime($open);
    $end = strtotime($close) - 3600;
    while ($t <= $end) {
        $slots[] = date('H:i', $t);
        $t += 1800;
    }
    return $slots;
}

function find_table(int $restaurantId, string $date, string $time, int $guests, int $excludeId = 0): ?array
{
    $sql = "SELECT t.* FROM dining_tables t
            WHERE t.restaurant_id = ? AND t.seats >= ?
              AND NOT EXISTS (
                SELECT 1 FROM reservations r
                WHERE r.table_id = t.id AND r.reservation_date = ?
                  AND r.status IN ('pending','confirmed')
                  AND r.reservation_time > SUBTIME(?, '02:00:00')
                  AND r.reservation_time < ADDTIME(?, '02:00:00')
                  AND r.id <> ?)
            ORDER BY t.seats ASC, t.id ASC LIMIT 1";
    $st = db()->prepare($sql);
    $st->execute([$restaurantId, $guests, $date, $time . ':00', $time . ':00', $excludeId]);
    return $st->fetch() ?: null;
}

function validate_reservation(array $r, array $in): array
{
    $errors = [];
    $d = DateTime::createFromFormat('Y-m-d', $in['date']);
    if (!$d || $d->format('Y-m-d') !== $in['date']) {
        $errors[] = 'Күнді дұрыс таңдаңыз.';
    } elseif ($in['date'] < date('Y-m-d')) {
        $errors[] = 'Өткен күнге брондауға болмайды.';
    } elseif ($in['date'] > date('Y-m-d', strtotime('+90 days'))) {
        $errors[] = 'Брондауды тек 90 күн алдын ала жасауға болады.';
    }
    if (!in_array($in['time'], time_slots($r['open_time'], $r['close_time']), true)) {
        $errors[] = 'Уақытты тізімнен таңдаңыз.';
    } elseif ($in['date'] === date('Y-m-d') && $in['time'] <= date('H:i')) {
        $errors[] = 'Бұл уақыт өтіп кетті.';
    }
    if ($in['guests'] < 1 || $in['guests'] > 12) {
        $errors[] = 'Қонақ саны 1-ден 12-ге дейін болуы керек.';
    }
    if (mb_strlen($in['comment']) > 250) {
        $errors[] = 'Пікір 250 таңбадан аспауы керек.';
    }
    return $errors;
}