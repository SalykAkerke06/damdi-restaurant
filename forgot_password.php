<?php
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = mb_strtolower(trim($_POST['email'] ?? ''));
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if ($email === '' || $newPass === '') {
        $errors[] = 'Барлық өрістерді толтырыңыз.';
    } elseif (strlen($newPass) < 6) {
        $errors[] = 'Жаңа құпия сөз кемінде 6 таңбадан тұруы керек.';
    } elseif ($newPass !== $confirmPass) {
        $errors[] = 'Екі құпия сөз бір-біріне сәйкес келмейді.';
    } else {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();

        if ($u) {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$hash, (int)$u['id']]);
            flash('Құпия сөз сәтті жаңартылды! Жаңа құпия сөзбен кіріңіз.');
            redirect('login.php');
        } else {
            $errors[] = 'Бұл Email жүйеде тіркелмеген.';
        }
    }
}

$pageTitle = 'Құпия сөзді қалпына келтіру';
require __DIR__ . '/includes/header.php';
?>
<section class="container auth">
    <div class="auth-card">
        <h1>Құпия сөзді қалпына келтіру</h1>
        <p class="muted" style="margin-bottom:16px;">Тіркелген Email поштаңызды және жаңа құпия сөзді енгізіңіз.</p>

        <?php foreach ($errors as $er): ?>
            <div class="alert alert-error"><?= e($er) ?></div>
        <?php endforeach; ?>

        <form method="post">
            <?= csrf_field() ?>
            <label>Email
                <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
            </label>
            <label>Жаңа құпия сөз
                <input type="password" name="new_password" placeholder="Кемінде 6 таңба" required autocomplete="new-password">
            </label>
            <label>Жаңа құпия сөзді растау
                <input type="password" name="confirm_password" placeholder="Қайта енгізіңіз" required autocomplete="new-password">
            </label>
            <button class="btn btn-block" type="submit">Құпия сөзді сақтау</button>
        </form>

        <p class="muted center" style="margin-top:16px;">
            <a href="<?= e(url('login.php')) ?>">← Кіру бетіне оралу</a>
        </p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>