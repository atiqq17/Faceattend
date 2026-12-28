<?php
// Students tab of "Students, courses and classes" (FR04, thesis Figure 3.11).
// Adding a student also creates the student's login account.
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/layout.php';

$me = require_role('admin');
$errors = [];
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = [
        'id'         => (int) ($_POST['id'] ?? 0),
        'student_no' => strtoupper(trim($_POST['student_no'] ?? '')),
        'name'       => trim($_POST['name'] ?? ''),
        'email'      => trim($_POST['email'] ?? ''),
        'username'   => trim($_POST['username'] ?? ''),
    ];
    $password = $_POST['password'] ?? '';

    $errors = check_account($form['username'], $password, $form['id'] === 0, $form['email']);
    if (!preg_match('/^[A-Z0-9]{3,20}$/', $form['student_no'])) {
        $errors[] = 'Student number must be 3 to 20 letters or numbers.';
    }
    if ($form['name'] === '') {
        $errors[] = 'Name is required.';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            if ($form['id']) {
                $st = $pdo->prepare('SELECT user_id FROM students WHERE id = ?');
                $st->execute([$form['id']]);
                $user_id = $st->fetchColumn();
                $pdo->prepare('UPDATE students SET student_no = ?, name = ?, email = ? WHERE id = ?')
                    ->execute([$form['student_no'], $form['name'], $form['email'] ?: null, $form['id']]);
                if ($user_id) {
                    $pdo->prepare('UPDATE users SET username = ?, full_name = ?, email = ? WHERE id = ?')
                        ->execute([$form['username'], $form['name'], $form['email'] ?: null, $user_id]);
                    if ($password !== '') {
                        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                            ->execute([password_hash($password, PASSWORD_DEFAULT), $user_id]);
                    }
                }
                flash('Student updated.');
            } else {
                $pdo->prepare("INSERT INTO users (username, password_hash, full_name, email, role) VALUES (?, ?, ?, ?, 'student')")
                    ->execute([$form['username'], password_hash($password, PASSWORD_DEFAULT), $form['name'], $form['email'] ?: null]);
                $pdo->prepare('INSERT INTO students (user_id, student_no, name, email) VALUES (?, ?, ?, ?)')
                    ->execute([$pdo->lastInsertId(), $form['student_no'], $form['name'], $form['email'] ?: null]);
                flash('Student added.');
            }
            $pdo->commit();
            redirect('academics.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            if (!is_duplicate($e)) {
                throw $e;
            }
            $errors[] = 'This student number or username already exists.';
        }
    }
} elseif (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT s.id, s.student_no, s.name, s.email, u.username
                         FROM students s LEFT JOIN users u ON u.id = s.user_id WHERE s.id = ?');
    $st->execute([(int) $_GET['edit']]);
    $form = $st->fetch() ?: null;
} elseif (isset($_GET['add'])) {
    $form = ['id' => 0, 'student_no' => '', 'name' => '', 'email' => '', 'username' => ''];
}

$students = db()->query('SELECT s.id, s.student_no, s.name, s.email, COALESCE(f.image_count, 0) > 0 AS has_face
                         FROM students s LEFT JOIN face_data f ON f.student_id = s.id
                         ORDER BY s.student_no')->fetchAll();

page_start('Students, Courses and Classes', $me);
?>
<div class="page-head">
    <h1>Students, Courses and Classes</h1>
    <a class="btn green" href="academics.php?add=1">+ Add student</a>
</div>
<?php academic_tabs('academics.php'); ?>

<?php if ($form !== null): ?>
<form class="card form" method="post" action="academics.php">
    <h2><?= $form['id'] ? 'Edit student' : 'Add student' ?></h2>
    <?php foreach ($errors as $e): ?><p class="error"><?= h($e) ?></p><?php endforeach; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
    <div class="grid">
        <div><label for="student_no">Student no.</label>
            <input id="student_no" name="student_no" value="<?= h($form['student_no']) ?>" required></div>
        <div><label for="name">Name</label>
            <input id="name" name="name" value="<?= h($form['name']) ?>" required></div>
        <div><label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= h($form['email']) ?>"></div>
        <div><label for="username">Username (for login)</label>
            <input id="username" name="username" value="<?= h($form['username']) ?>" required></div>
        <div><label for="password"><?= $form['id'] ? 'New password (leave blank to keep)' : 'Password' ?></label>
            <input id="password" name="password" type="password" autocomplete="new-password" <?= $form['id'] ? '' : 'required' ?> minlength="<?= MIN_PASSWORD ?>"></div>
    </div>
    <div class="actions">
        <button class="btn primary">Save</button>
        <a class="btn outline" href="academics.php">Cancel</a>
    </div>
</form>
<?php endif; ?>

<div class="card">
<table>
    <thead><tr><th>Student no.</th><th>Name</th><th>Email</th><th>Face registered</th><th class="right">Action</th></tr></thead>
    <tbody>
    <?php foreach ($students as $s): ?>
        <tr>
            <td class="mono"><?= h($s['student_no']) ?></td>
            <td><?= h($s['name']) ?></td>
            <td><?= h($s['email']) ?></td>
            <td><?= $s['has_face'] ? '<span class="badge yes">Yes</span>' : '<span class="badge no">No</span>' ?></td>
            <td class="right"><a class="btn small outline" href="academics.php?edit=<?= $s['id'] ?>">Edit</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$students): ?><tr><td colspan="5" class="muted">No students yet.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?php page_end();
