<?php
// Әкімші панелінің ішкі мәзірі (айнымалы аттары беттегі айнымалылармен қайшы келмес үшін префикспен)
$adminCur = basename($_SERVER['SCRIPT_NAME']);
$adminItems = [
    'index.php' => 'Шолу', 'restaurants.php' => 'Мейрамханалар', 'reservations.php' => 'Брондар', 'users.php' => 'Пайдаланушылар',
];
$adminSub = ['restaurant_form.php' => 'restaurants.php', 'menu.php' => 'restaurants.php', 'tables.php' => 'restaurants.php'];
$adminActive = $adminSub[$adminCur] ?? $adminCur;
?>
<div class="admin-tabs">
    <?php foreach ($adminItems as $af => $al): ?>
        <a class="<?= $adminActive === $af ? 'active' : '' ?>" href="<?= e(url('admin/' . $af)) ?>"><?= e($al) ?></a>
    <?php endforeach; ?>
</div>
