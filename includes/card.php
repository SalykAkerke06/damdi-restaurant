<?php
// Мейрамхана карточкасы (тізімдерде қайта қолданылады)
function restaurant_card(array $r, array $q = []): string
{
    $link = url('restaurant.php?' . http_build_query(array_merge(['id' => $r['id']], array_filter($q))));
    $rating = (float)($r['rating'] ?? 0);
    ob_start(); ?>
    <article class="card">
        <a class="card-img" href="<?= e($link) ?>">
            <img src="<?= e(img($r['image'])) ?>" alt="<?= e($r['name']) ?>" loading="lazy">
            <span class="chip chip-float"><?= e($r['cuisine']) ?></span>
        </a>
        <div class="card-body">
            <div class="card-top">
                <h3><a href="<?= e($link) ?>"><?= e($r['name']) ?></a></h3>
                <span class="price"><?= e(price_label((int)$r['price_level'])) ?></span>
            </div>
            <p class="muted">📍 <?= e($r['city_name']) ?>, <?= e($r['address']) ?></p>
            <div class="card-bottom">
                <?php if ($rating > 0): ?>
                    <span class="rating"><?= stars($rating) ?> <b><?= e($rating) ?></b> <small>(<?= (int)$r['reviews_count'] ?>)</small></span>
                <?php else: ?>
                    <span class="muted small">Әлі пікір жоқ</span>
                <?php endif; ?>
                <a class="btn btn-sm" href="<?= e($link) ?>">Брондау</a>
            </div>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

// Рейтинг пен пікір санын есептейтін ортақ SQL бөлігі
const RESTAURANT_SELECT = "SELECT r.*, c.name AS city_name,
    COALESCE((SELECT ROUND(AVG(rv.rating),1) FROM reviews rv WHERE rv.restaurant_id = r.id), 0) AS rating,
    (SELECT COUNT(*) FROM reviews rv WHERE rv.restaurant_id = r.id) AS reviews_count
    FROM restaurants r JOIN cities c ON c.id = r.city_id";
