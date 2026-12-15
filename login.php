<?php
require_once __DIR__ . '/includes/functions.php';

$next = $_GET['next'] ?? $_POST['next'] ?? '';
if (!preg_match('~^[a-z_/]+\.php(\?[A-Za-z0-9=&_%\-]*)?$~', $next)) {
    $next = 'index.php';
}
if (is_logged_in()) {
    redirect($next);
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = mb_strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    $st = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u && password_verify($pass, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id'];
        flash('Жүйеге сәтті кірдіңіз.');
        redirect($next);
    }
    $errors[] = 'Email немесе құпиясөз қате.';
}

$pageTitle = 'Кіру';
require __DIR__ . '/includes/header.php';
?>
<section class="container auth">
    <div class="auth-card">
        <h1>Жүйеге кіру</h1>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <label>Email
                <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
            </label>
            <label>Құпиясөз
                <div class="password-field">
                    <input id="login-password" type="password" name="password" required autocomplete="current-password">
                    <button class="password-toggle" type="button" data-toggle-password="login-password" aria-label="Құпиясөзді көрсету">Көрсету</button>
                </div>
            </label>
            <button class="btn btn-block" type="submit">Кіру</button>
        </form>
        <div style="display:flex; justify-content:space-between; margin-top:16px; font-size:0.92rem;">
            <a href="<?= e(url('forgot_password.php')) ?>" style="font-weight:600;">Құпия сөзді ұмыттыңыз ба?</a>
            <span>Әлі тіркелмедіңіз бе? <a href="<?= e(url('register.php')) ?>" style="font-weight:600;">Тіркелу</a></span>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>