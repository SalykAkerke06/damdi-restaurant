<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$pdo = db();
$uid = (int)current_user()['id'];
$id  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$st = $pdo->prepare('SELECT b.*, r.name AS rname, r.open_time, r.close_time
                     FROM reservations b JOIN restaurants r ON r.id = b.restaurant_id
                     WHERE b.id = ? AND b.user_id = ? AND b.status IN ("pending","confirmed")');
$st->execute([$id, $uid]);
$b = $st->fetch();
if (!$b) {
    flash('Брон табылмады немесе оны өзгертуге болмайды.', 'error');
    redirect('my_reservations.php');
}

$errors = [];
$form = [
    'date'    => $b['reservation_date'],
    'time'    => substr($b['reservation_time'], 0, 5),
    'guests'  => (int)$b['guests'],
    'comment' => (string)$b['comment'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = [
        'date'    => trim($_POST['date'] ?? ''),
        'time'    => trim($_POST['time'] ?? ''),
        'guests'  => (int)($_POST['guests'] ?? 0),
        'comment' => trim($_POST['comment'] ?? ''),
    ];
    $errors = validate_reservation($b, $form);
    if (!$errors) {
        // өзін есепке алмай жаңа бос үстел іздейміз
        $table = find_table((int)$b['restaurant_id'], $form['date'], $form['time'], $form['guests'], $id);
        if (!$table) {
            $errors[] = 'Таңдалған уақытқа бос үстел жоқ.';
        } else {
            $pdo->prepare('UPDATE reservations SET table_id = ?, reservation_date = ?, reservation_time = ?, guests = ?, comment = ?, status = "pending"
                           WHERE id = ? AND user_id = ?')
                ->execute([$table['id'], $form['date'], $form['time'] . ':00', $form['guests'], $form['comment'] ?: null, $id, $uid]);
            flash('Брон жаңартылды. Мәртебесі қайтадан «Күтуде».');
            redirect('my_reservations.php');
        }
    }
}

$slots = time_slots($b['open_time'], $b['close_time']);
$pageTitle = 'Бронды өзгерту';
require __DIR__ . '/includes/header.php';
?>
<section class="container auth">
    <div class="auth-card">
        <h1>Бронды өзгерту</h1>
        <p class="muted"><?= e($b['rname']) ?></p>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <label>Күні <input type="date" name="date" value="<?= e($form['date']) ?>" required data-min-today></label>
            <label>Уақыты
                <select name="time" required>
                    <?php foreach ($slots as $s): ?>
                        <option value="<?= e($s) ?>" <?= $form['time'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Қонақ саны <input type="number" name="guests" min="1" max="12" value="<?= (int)$form['guests'] ?>" required></label>
            <label>Тілек <textarea name="comment" rows="2" maxlength="250"><?= e($form['comment']) ?></textarea></label>
            <button class="btn btn-block" type="submit">Сақтау</button>
            <a class="btn btn-ghost btn-block" href="<?= e(url('my_reservations.php')) ?>">Артқа</a>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
