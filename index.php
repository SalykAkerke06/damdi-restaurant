<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/card.php';

$pdo = db();
$cities =$pdo->query('SELECT c.id, c.name, COUNT(r.id) AS cnt FROM cities c LEFT JOIN restaurants r ON r.city_id = c.id GROUP BY c.id ORDER BY cnt DESC, c.name')->fetchAll();
$allRestaurants =$pdo->query(RESTAURANT_SELECT . ' ORDER BY rating DESC, reviews_count DESC')->fetchAll();

$pageTitle = null;
require __DIR__ . '/includes/header.php';
?>
<section class="home-search-screen">
    <div class="home-glow"></div>
    <div class="home-search-content">
        <span class="eyebrow">DӘMDI · RESTAURANT EXPERIENCE</span>
        <h1>Кешіңізді <em>дәмді</em> өткізіңіз.</h1>
        <p>Қайда, қашан және кіммен баратыныңызды айтыңыз — өзіңізге лайық орынды табыңыз.</p>

        <form class="search-bar home-search-bar" action="<?= e(url('restaurants.php')) ?>" method="get">
            <label>Қайда?
                <select name="city">
                    <option value="">Қала таңдаңыз</option>
                    <?php foreach ($cities as$c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Қашан?
                <input type="date" name="date" data-min-today>
            </label>
            <label>Неше адам?
                <input type="number" name="guests" min="1" max="12" value="2">
            </label>
            <button class="btn btn-accent" type="submit">Орын табу ↗</button>
        </form>

        <button type="button" class="ai-entry" id="ai-open">
            <span class="ai-orb">✦</span>
            <span>
                <b>AI гастрогид</b>
                <small>Көңіл-күйіңізге сай мейрамхана табуға көмектесемін</small>
            </span>
            <span class="ai-arrow">↗</span>
        </button>
    </div>
    <div class="home-bottom-note">
        <span>01 / FIND YOUR PLACE</span>
        <span>Жақсы кеш бір таңдаудан басталады</span>
    </div>
</section>

<div class="ai-modal" id="ai-modal" aria-hidden="true">
    <div class="ai-dialog">
        <button type="button" class="ai-close" id="ai-close">×</button>
        <span class="eyebrow">YOUR PERSONAL GASTRO GUIDE</span>
        <h2>Бүгінгі көңіл-күйіңіз қандай?</h2>
        <p>Қалауыңызды жазыңыз немесе дайын санатты таңдаңыз — AI-кеңесші бюджет пен атмосфераға сай орынды табады.</p>

        <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:10px;">
            <button type="button" class="btn btn-ghost btn-sm ai-chip" data-q="Терезе жанында 2 адамға романтикалық тыныш кеш">🕯 Романтикалық кеш</button>
            <button type="button" class="btn btn-ghost btn-sm ai-chip" data-q="Достармен шулы отырыс, ұлттық немесе кавказ асханасы">🎉 Достармен отырыс</button>
            <button type="button" class="btn btn-ghost btn-sm ai-chip" data-q="Тыныш жер, кофе немесе іскерлік кездесу, бюджет 7000">☕ Іскерлік кездесу</button>
        </div>

        <textarea id="ai-prompt" rows="3" placeholder="Мысалы: Емтиханды тапсырдым, достарыммен тыныш жерде атап өткім келеді. Бюджет 15 000 ₸..."></textarea>
        <button type="button" class="btn btn-accent btn-block" id="ai-suggest" style="margin-top:10px;">Маған орын ұсын</button>
        <div id="ai-results" class="ai-results" style="margin-top:12px;"></div>
    </div>
</div>

<?php
$aiRows = array_map(static fn($x) => [
    'id'          => (int)$x['id'],
    'name'        => $x['name'],
    'cuisine'     => $x['cuisine'],
    'city'        => $x['city_name'],
    'description' => $x['description'],
    'rating'      => (float)$x['rating'],
    'price_level' => (int)($x['price_level'] ?? 2), ],$allRestaurants);
?>
<script>window.DAMDI_RESTAURANTS = <?= json_encode($aiRows, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
<script src="<?= e(url('assets/js/experience.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>