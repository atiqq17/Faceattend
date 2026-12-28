<?php
// Enrolments tab of "Students, courses and classes" (FR05): which students join which class.
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/layout.php';

$me = require_role('admin');

$classes = db()->query('SELECT k.id, CONCAT(c.code, " – ", k.name) AS label
                        FROM classes k JOIN courses c ON c.id = k.course_id
                        ORDER BY c.code, k.name')->fetchAll(PDO::FETCH_KEY_PAIR);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $class_id = (int) ($_POST['class_id'] ?? 0);
    $student_ids = array_map('intval', (array) ($_POST['student_ids'] ?? []));
    if (isset($classes[$class_id]) && $student_ids) {
        if (($_POST['action'] ?? '') === 'remove') {
            $st = db()->prepare('DELETE FROM enrolments WHERE class_id = ? AND student_id = ?');
            $message = 'Student removed from the class.';
        } else {
            // IGNORE: a student who is already enrolled, or no longer exists, is skipped.
            $st = db()->prepare('INSERT IGNORE INTO enrolments (class_id, student_id) SELECT ?, id FROM students WHERE id = ?');
            $message = count($student_ids) . ' student(s) enrolled.';
        }
        foreach ($student_ids as $sid) {
            $st->execute([$class_id, $sid]);
        }
        flash($message);
    }
    redirect('enrolments.php?class_id=' . $class_id);
}

$class_id = (int) ($_GET['class_id'] ?? array_key_first($classes) ?? 0);
$enrolled = $others = [];
if (isset($classes[$class_id])) {
    $st = db()->prepare('SELECT s.id, s.student_no, s.name, (e.student_id IS NOT NULL) AS enrolled
                         FROM students s LEFT JOIN enrolments e ON e.student_id = s.id AND e.class_id = ?
                         ORDER BY s.student_no');
    $st->execute([$class_id]);
    foreach ($st as $s) {
        $s['enrolled'] ? $enrolled[] = $s : $others[] = $s;
    }
}

page_start('Enrolments', $me, '/admin/academics.php');
?>
<div class="page-head"><h1>Students, Courses and Classes</h1></div>
<?php academic_tabs('enrolments.php'); ?>

<?php if (!$classes): ?>
    <p class="muted">Add a class on the Classes tab first.</p>
<?php else: ?>
<form class="filter" method="get" action="enrolments.php">
    <label for="class_id">Class</label>
    <select id="class_id" name="class_id" onchange="this.form.submit()">
        <?php foreach ($classes as $id => $label): ?>
            <option value="<?= $id ?>"<?= $id === $class_id ? ' selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
    </select>
    <noscript><button class="btn small outline">Show</button></noscript>
</form>

<div class="two-col">
    <div class="card">
        <h2 class="card-title">Enrolled (<?= count($enrolled) ?>)</h2>
        <table>
            <thead><tr><th>Student no.</th><th>Name</th><th class="right">Action</th></tr></thead>
            <tbody>
            <?php foreach ($enrolled as $s): ?>
                <tr>
                    <td class="mono"><?= h($s['student_no']) ?></td>
                    <td><?= h($s['name']) ?></td>
                    <td class="right">
                        <form class="inline" method="post" action="enrolments.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="class_id" value="<?= $class_id ?>">
                            <input type="hidden" name="student_ids[]" value="<?= $s['id'] ?>">
                            <button class="btn small danger">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$enrolled): ?><tr><td colspan="3" class="muted">No students in this class yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <form class="card" method="post" action="enrolments.php">
        <h2 class="card-title">Not enrolled (<?= count($others) ?>)</h2>
        <?= csrf_field() ?>
        <input type="hidden" name="class_id" value="<?= $class_id ?>">
        <table>
            <thead><tr><th class="check">Add</th><th>Student no.</th><th>Name</th></tr></thead>
            <tbody>
            <?php foreach ($others as $s): ?>
                <tr>
                    <td class="check"><input type="checkbox" name="student_ids[]" value="<?= $s['id'] ?>" id="s<?= $s['id'] ?>"></td>
                    <td class="mono"><label for="s<?= $s['id'] ?>" class="plain"><?= h($s['student_no']) ?></label></td>
                    <td><?= h($s['name']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$others): ?><tr><td colspan="3" class="muted">All students are enrolled.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php if ($others): ?><div class="actions pad"><button class="btn primary">Enrol selected students</button></div><?php endif; ?>
    </form>
</div>
<?php endif; ?>
<?php page_end();
