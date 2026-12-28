<?php
// Classes tab of "Students, courses and classes" (FR04): each class of a course and its lecturer.
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/layout.php';

$me = require_role('admin');
$errors = [];
$form = null;

$courses = db()->query('SELECT id, code, name FROM courses ORDER BY code')->fetchAll();
$lecturers = db()->query("SELECT id, full_name FROM users WHERE role = 'lecturer' ORDER BY full_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = [
        'id'          => (int) ($_POST['id'] ?? 0),
        'course_id'   => (int) ($_POST['course_id'] ?? 0),
        'name'        => trim($_POST['name'] ?? ''),
        'lecturer_id' => (int) ($_POST['lecturer_id'] ?? 0),
    ];
    if (!in_array($form['course_id'], array_map('intval', array_column($courses, 'id')), true)) {
        $errors[] = 'Choose a course.';
    }
    if ($form['name'] === '' || mb_strlen($form['name']) > 50) {
        $errors[] = 'Class name is required (up to 50 characters), for example Class A.';
    }
    if (!in_array($form['lecturer_id'], array_map('intval', array_column($lecturers, 'id')), true)) {
        $errors[] = 'Choose a lecturer.';
    }
    if (!$errors) {
        try {
            if ($form['id']) {
                db()->prepare('UPDATE classes SET course_id = ?, name = ?, lecturer_id = ? WHERE id = ?')
                    ->execute([$form['course_id'], $form['name'], $form['lecturer_id'], $form['id']]);
                flash('Class updated.');
            } else {
                db()->prepare('INSERT INTO classes (course_id, name, lecturer_id) VALUES (?, ?, ?)')
                    ->execute([$form['course_id'], $form['name'], $form['lecturer_id']]);
                flash('Class added.');
            }
            redirect('classes.php');
        } catch (PDOException $e) {
            if (!is_duplicate($e)) {
                throw $e;
            }
            $errors[] = 'This course already has a class with this name.';
        }
    }
} elseif (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT id, course_id, name, lecturer_id FROM classes WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $form = $st->fetch() ?: null;
} elseif (isset($_GET['add'])) {
    $form = ['id' => 0, 'course_id' => 0, 'name' => '', 'lecturer_id' => 0];
}

$classes = db()->query('SELECT k.id, c.code, k.name, u.full_name AS lecturer, COUNT(e.student_id) AS students
                        FROM classes k
                        JOIN courses c ON c.id = k.course_id
                        JOIN users u ON u.id = k.lecturer_id
                        LEFT JOIN enrolments e ON e.class_id = k.id
                        GROUP BY k.id ORDER BY c.code, k.name')->fetchAll();

page_start('Classes', $me, '/admin/academics.php');
?>
<div class="page-head">
    <h1>Students, Courses and Classes</h1>
    <a class="btn green" href="classes.php?add=1">+ Add class</a>
</div>
<?php academic_tabs('classes.php'); ?>

<?php if ($form !== null): ?>
<form class="card form" method="post" action="classes.php">
    <h2><?= $form['id'] ? 'Edit class' : 'Add class' ?></h2>
    <?php foreach ($errors as $e): ?><p class="error"><?= h($e) ?></p><?php endforeach; ?>
    <?php if (!$courses || !$lecturers): ?><p class="error">Add at least one course and one lecturer first.</p><?php endif; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
    <div class="grid">
        <div><label for="course_id">Course</label>
            <select id="course_id" name="course_id" required>
                <option value="">Choose a course</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= $c['id'] ?>"<?= (int) $form['course_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= h($c['code'] . ' – ' . $c['name']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div><label for="name">Class name</label>
            <input id="name" name="name" value="<?= h($form['name']) ?>" placeholder="Class A" required></div>
        <div><label for="lecturer_id">Lecturer</label>
            <select id="lecturer_id" name="lecturer_id" required>
                <option value="">Choose a lecturer</option>
                <?php foreach ($lecturers as $l): ?>
                    <option value="<?= $l['id'] ?>"<?= (int) $form['lecturer_id'] === (int) $l['id'] ? ' selected' : '' ?>><?= h($l['full_name']) ?></option>
                <?php endforeach; ?>
            </select></div>
    </div>
    <div class="actions">
        <button class="btn primary">Save</button>
        <a class="btn outline" href="classes.php">Cancel</a>
    </div>
</form>
<?php endif; ?>

<div class="card">
<table>
    <thead><tr><th>Course</th><th>Class</th><th>Lecturer</th><th>Students</th><th class="right">Action</th></tr></thead>
    <tbody>
    <?php foreach ($classes as $k): ?>
        <tr>
            <td class="mono"><?= h($k['code']) ?></td>
            <td><?= h($k['name']) ?></td>
            <td><?= h($k['lecturer']) ?></td>
            <td><?= (int) $k['students'] ?></td>
            <td class="right nowrap">
                <a class="btn small outline" href="enrolments.php?class_id=<?= $k['id'] ?>">Students</a>
                <a class="btn small outline" href="classes.php?edit=<?= $k['id'] ?>">Edit</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$classes): ?><tr><td colspan="5" class="muted">No classes yet.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?php page_end();
