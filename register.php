<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['name']  = trim($_POST['name'] ?? '');
    $old['email'] = mb_strtolower(trim($_POST['email'] ?? ''));
    $old['phone'] = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    // Серверде тексеру
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 60) {
        $errors[] = 'Аты 2–60 таңба аралығында болуы керек.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email дұрыс емес.';
    }
    if ($old['phone'] !== '' && !preg_match('/^\+?[0-9\s\-()]{10,18}$/', $old['phone'])) {
        $errors[] = 'Телефон нөмірінің форматы дұрыс емес.';
    }
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
        $errors[] = 'Құпиясөз кемінде 8 таңба, әріп пен санды қамтуы керек.';
    }
    if ($pass !== $pass2) {
        $errors[] = 'Құпиясөздер сәйкес емес.';
    }
    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$old['email']]);
        if ($st->fetch()) {
            $errors[] = 'Бұл email тіркелген. Кіріп көріңіз.';
        }
    }
    if (!$errors) {
        $st = db()->prepare('INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, "user")');
        $st->execute([$old['name'], $old['email'], $old['phone'] ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)db()->lastInsertId();
        flash('Тіркелу сәтті аяқталды. Қош келдіңіз!');
        redirect('index.php');
    }
}

$pageTitle = 'Тіркелу';
require __DIR__ . '/includes/header.php';
?>
<section class="container auth">
    <div class="auth-card">
        <h1>Тіркелу</h1>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <label>Аты-жөні
                <input type="text" name="name" value="<?= e($old['name']) ?>" required maxlength="60" autocomplete="name">
            </label>
            <label>Email
                <input type="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email">
            </label>
            <label>Телефон <small class="muted">(міндетті емес)</small>
                <input type="tel" name="phone" value="<?= e($old['phone']) ?>" placeholder="+7 700 000 00 00" autocomplete="tel">
            </label>
            <label>Құпиясөз
                <input type="password" name="password" required minlength="8" autocomplete="new-password">
            </label>
            <label>Құпиясөзді қайталаңыз
                <input type="password" name="password2" required minlength="8" autocomplete="new-password">
            </label>
            <button class="btn btn-block" type="submit">Тіркелу</button>
        </form>
        <p class="muted center">Аккаунтыңыз бар ма? <a href="<?= e(url('login.php')) ?>">Кіру</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
