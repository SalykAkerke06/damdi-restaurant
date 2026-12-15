<?php
// Ортақ бет басы. Беттер алдын ала $pageTitle және (қаласа) $needMap айнымалыларын анықтайды.
$user      = current_user();
$flash     = flash();
$pageTitle = isset($pageTitle) ? $pageTitle . ' — ' . SITE_NAME : SITE_NAME . ' — мейрамханаға үстел брондау';
$script    = basename($_SERVER['SCRIPT_NAME']);
$inAdmin   = strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME']), '/admin/') !== false;
$nav = function (string $file, string $label) use ($script, $inAdmin) {
    $active = (!$inAdmin && $script === $file) ? ' class="active"' : '';
    return '<a' . $active . ' href="' . e(url($file)) . '">' . e($label) . '</a>';
};
?>
<!DOCTYPE html>
<html lang="kk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Montserrat:wght@600;700;800&display=swap&subset=cyrillic,cyrillic-ext" rel="stylesheet">
    <?php if (!empty($needMap)): ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>"><span class="brand-mark">Д</span><?= e(SITE_NAME) ?></a>
        <button class="burger" id="burger" aria-label="Мәзір" aria-expanded="false">☰</button>
        <nav class="nav" id="nav">
            <?= $nav('index.php', 'Басты бет') ?>
            <?= $nav('restaurants.php', 'Мейрамханалар') ?>
            <?php if ($user): ?>
                <?= $nav('my_reservations.php', 'Менің брондарым') ?>
                <?php if ($user['role'] === 'admin'): ?>
                    <a class="<?= $inAdmin ? 'active' : '' ?>" href="<?= e(url('admin/index.php')) ?>">Әкімші</a>
                <?php endif; ?>
                <a href="<?= e(url('profile.php')) ?>" class="nav-user">
                    <span class="avatar-sm"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span><?= e($user['name']) ?>
                </a>
                <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm" type="submit">Шығу</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>">Кіру</a>
                <a class="btn btn-sm" href="<?= e(url('register.php')) ?>">Тіркелу</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main>
<?php if ($flash): ?>
    <div class="container"><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['msg']) ?></div></div>
<?php endif; ?>
