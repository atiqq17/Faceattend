<?php
// Courses tab of "Students, courses and classes" (FR04).
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/layout.php';

$me = require_role('admin');
$errors = [];
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = [
        'id'   => (int) ($_POST['id'] ?? 0),
        'code' => strtoupper(trim($_POST['code'] ?? '')),
        'name' => trim($_POST['name'] ?? ''),
    ];
    if (!preg_match('/^[A-Z0-9]{3,20}$/', $form['code'])) {
        $errors[] = 'Course code must be 3 to 20 letters or numbers, for example CSC101.';
    }
    if ($form['name'] === '') {
        $errors[] = 'Course name is required.';
    }
    if (!$errors) {
        try {
            if ($form['id']) {
                db()->prepare('UPDATE courses SET code = ?, name = ? WHERE id = ?')->execute([$form['code'], $form['name'], $form['id']]);
                flash('Course updated.');
            } else {
                db()->prepare('INSERT INTO courses (code, name) VALUES (?, ?)')->execute([$form['code'], $form['name']]);
                flash('Course added.');
            }
            redirect('courses.php');
        } catch (PDOException $e) {
            if (!is_duplicate($e)) {
                throw $e;
            }
            $errors[] = 'This course code already exists.';
        }
    }
} elseif (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT id, code, name FROM courses WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $form = $st->fetch() ?: null;
} elseif (isset($_GET['add'])) {
    $form = ['id' => 0, 'code' => '', 'name' => ''];
}

$courses = db()->query('SELECT c.id, c.code, c.name, COUNT(k.id) AS classes
                        FROM courses c LEFT JOIN classes k ON k.course_id = c.id
                        GROUP BY c.id ORDER BY c.code')->fetchAll();

page_start('Courses', $me, '/admin/academics.php');
?>
<div class="page-head">
    <h1>Students, Courses and Classes</h1>
    <a class="btn green" href="courses.php?add=1">+ Add course</a>
</div>
<?php academic_tabs('courses.php'); ?>

<?php if ($form !== null): ?>
<form class="card form" method="post" action="courses.php">
    <h2><?= $form['id'] ? 'Edit course' : 'Add course' ?></h2>
    <?php foreach ($errors as $e): ?><p class="error"><?= h($e) ?></p><?php endforeach; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
    <div class="grid">
        <div><label for="code">Course code</label>
            <input id="code" name="code" value="<?= h($form['code']) ?>" required></div>
        <div><label for="name">Course name</label>
            <input id="name" name="name" value="<?= h($form['name']) ?>" required></div>
    </div>
    <div class="actions">
        <button class="btn primary">Save</button>
        <a class="btn outline" href="courses.php">Cancel</a>
    </div>
</form>
<?php endif; ?>

<div class="card">
<table>
    <thead><tr><th>Code</th><th>Course name</th><th>Classes</th><th class="right">Action</th></tr></thead>
    <tbody>
    <?php foreach ($courses as $c): ?>
        <tr>
            <td class="mono"><?= h($c['code']) ?></td>
            <td><?= h($c['name']) ?></td>
            <td><?= (int) $c['classes'] ?></td>
            <td class="right"><a class="btn small outline" href="courses.php?edit=<?= $c['id'] ?>">Edit</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$courses): ?><tr><td colspan="4" class="muted">No courses yet.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?php page_end();
