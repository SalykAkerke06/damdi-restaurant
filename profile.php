<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$pdo = db();
$user = current_user();
$errors = [];
$passErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $errors[] = 'Аты 2–60 таңба аралығында болуы керек.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9\s\-()]{10,18}$/', $phone)) {
            $errors[] = 'Телефон нөмірінің форматы дұрыс емес.';
        }
        [$avatar, $upErr] = upload_image($_FILES['avatar'] ?? [], 'avatar');
        if ($upErr) {
            $errors[] = $upErr;
        }
        if (!$errors) {
            if ($avatar) {
                delete_upload($user['avatar']);
                $pdo->prepare('UPDATE users SET name = ?, phone = ?, avatar = ? WHERE id = ?')->execute([$name, $phone ?: null, $avatar, $user['id']]);
            } else {
                $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone ?: null, $user['id']]);
            }
            flash('Профиль жаңартылды.');
            redirect('profile.php');
        }
    }

    if ($action === 'password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([$user['id']]);
        if (!password_verify($old, (string)$st->fetchColumn())) {
            $passErrors[] = 'Ағымдағы құпиясөз қате.';
        }
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            $passErrors[] = 'Жаңа құпиясөз кемінде 8 таңба, әріп пен санды қамтуы керек.';
        }
        if (!$passErrors) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            flash('Құпиясөз өзгертілді.');
            redirect('profile.php');
        }
    }
}

$cnt = $pdo->prepare('SELECT COUNT(*) FROM reservations WHERE user_id = ?');
$cnt->execute([$user['id']]);
$total = (int)$cnt->fetchColumn();

$pageTitle = 'Профиль';
require __DIR__ . '/includes/header.php';
?>
<section class="container page-head"><h1>Профиль</h1></section>
<section class="container profile-grid">
    <form method="post" enctype="multipart/form-data" class="panel">
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <h3>Жеке деректер</h3>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <div class="avatar-row">
            <?php if ($user['avatar']): ?>
                <img class="avatar-lg" src="<?= e(img($user['avatar'])) ?>" alt="Аватар">
            <?php else: ?>
                <span class="avatar-lg"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
            <?php endif; ?>
            <div><b><?= e($user['email']) ?></b><div class="muted small">Рөлі: <?= $user['role'] === 'admin' ? 'әкімші' : 'пайдаланушы' ?> · Брондар: <?= $total ?></div></div>
        </div>
        <label>Аты-жөні <input type="text" name="name" value="<?= e($user['name']) ?>" required maxlength="60"></label>
        <label>Телефон <input type="tel" name="phone" value="<?= e($user['phone']) ?>"></label>
        <label>Аватар <small class="muted">(JPG/PNG/WEBP, ≤ 2 МБ)</small> <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label>
        <button class="btn" type="submit">Сақтау</button>
    </form>

    <form method="post" class="panel">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <h3>Құпиясөзді өзгерту</h3>
        <?php foreach ($passErrors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <label>Ағымдағы құпиясөз <input type="password" name="old_password" required autocomplete="current-password"></label>
        <label>Жаңа құпиясөз <input type="password" name="new_password" required minlength="8" autocomplete="new-password"></label>
        <button class="btn" type="submit">Өзгерту</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
