<?php
// Manage users (FR03, thesis Figure 3.10).
// Administrator and lecturer accounts are made here. Student accounts are made on the
// Students tab, because each one also needs a student record.
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/layout.php';

$me = require_role('admin');
$errors = [];
$form = null;   // the user being added or edited, or null when no form is shown

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);

    if (($_POST['action'] ?? '') === 'delete') {
        if ($id === $me['id']) {
            flash('You cannot delete your own account.', 'error');
        } else {
            try {
                db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
                flash('User deleted.');
            } catch (PDOException $e) {
                flash('This lecturer still teaches a class. Give the class to another lecturer first.', 'error');
            }
        }
        redirect('users.php');
    }

    $form = [
        'id'        => $id,
        'username'  => trim($_POST['username'] ?? ''),
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'role'      => $_POST['role'] ?? '',
    ];
    $password = $_POST['password'] ?? '';

    if ($id) {
        $st = db()->prepare('SELECT role FROM users WHERE id = ?');
        $st->execute([$id]);
        $old_role = $st->fetchColumn();
        if ($old_role === false) {
            redirect('users.php');
        }
        // The role of a student, or of yourself, cannot be changed here.
        if ($old_role === 'student' || $id === $me['id']) {
            $form['role'] = $old_role;
        }
    }

    $errors = check_account($form['username'], $password, $id === 0, $form['email']);
    if ($form['full_name'] === '') {
        $errors[] = 'Full name is required.';
    }
    $allowed_roles = $id && $form['role'] === 'student' ? ['student'] : ['admin', 'lecturer'];
    if (!in_array($form['role'], $allowed_roles, true)) {
        $errors[] = 'Choose a role.';
    }

    if (!$errors) {
        try {
            if ($id) {
                db()->prepare('UPDATE users SET username = ?, full_name = ?, email = ?, role = ? WHERE id = ?')
                    ->execute([$form['username'], $form['full_name'], $form['email'] ?: null, $form['role'], $id]);
                if ($password !== '') {
                    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                }
                flash('User updated.');
            } else {
                db()->prepare('INSERT INTO users (username, password_hash, full_name, email, role) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$form['username'], password_hash($password, PASSWORD_DEFAULT), $form['full_name'], $form['email'] ?: null, $form['role']]);
                flash('User added.');
            }
            redirect('users.php');
        } catch (PDOException $e) {
            if (!is_duplicate($e)) {
                throw $e;
            }
            $errors[] = 'This username is already taken.';
        }
    }
} elseif (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT id, username, full_name, email, role FROM users WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $form = $st->fetch() ?: null;
} elseif (isset($_GET['add'])) {
    $form = ['id' => 0, 'username' => '', 'full_name' => '', 'email' => '', 'role' => 'lecturer'];
}

$users = db()->query('SELECT id, username, full_name, role FROM users ORDER BY role, full_name')->fetchAll();

page_start('Manage Users', $me);
?>
<div class="page-head">
    <h1>Manage Users</h1>
    <a class="btn green" href="users.php?add=1">+ Add user</a>
</div>

<?php if ($form !== null):
    $role_locked = $form['id'] && ($form['role'] === 'student' || $form['id'] === $me['id']); ?>
<form class="card form" method="post" action="users.php">
    <h2><?= $form['id'] ? 'Edit user' : 'Add user' ?></h2>
    <?php foreach ($errors as $e): ?><p class="error"><?= h($e) ?></p><?php endforeach; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
    <div class="grid">
        <div><label for="username">Username</label>
            <input id="username" name="username" value="<?= h($form['username']) ?>" required></div>
        <div><label for="full_name">Full name</label>
            <input id="full_name" name="full_name" value="<?= h($form['full_name']) ?>" required></div>
        <div><label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= h($form['email']) ?>"></div>
        <div><label for="role">Role</label>
            <?php if ($role_locked): ?>
                <input id="role" value="<?= ROLE_LABEL[$form['role']] ?>" disabled>
                <input type="hidden" name="role" value="<?= h($form['role']) ?>">
            <?php else: ?>
                <select id="role" name="role">
                    <option value="lecturer"<?= $form['role'] === 'lecturer' ? ' selected' : '' ?>>Lecturer</option>
                    <option value="admin"<?= $form['role'] === 'admin' ? ' selected' : '' ?>>Administrator</option>
                </select>
            <?php endif; ?></div>
        <div><label for="password"><?= $form['id'] ? 'New password (leave blank to keep)' : 'Password' ?></label>
            <input id="password" name="password" type="password" autocomplete="new-password" <?= $form['id'] ? '' : 'required' ?> minlength="<?= MIN_PASSWORD ?>"></div>
    </div>
    <?php if (!$form['id']): ?><p class="muted small">Student accounts are added on the Students tab of "Students, courses and classes".</p><?php endif; ?>
    <div class="actions">
        <button class="btn primary">Save</button>
        <a class="btn outline" href="users.php">Cancel</a>
    </div>
</form>
<?php endif; ?>

<div class="card">
<table>
    <thead><tr><th>No.</th><th>Username</th><th>Full name</th><th>Role</th><th class="right">Action</th></tr></thead>
    <tbody>
    <?php foreach ($users as $i => $u): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td class="mono"><?= h($u['username']) ?></td>
            <td><?= h($u['full_name']) ?></td>
            <td><?= ROLE_LABEL[$u['role']] ?></td>
            <td class="right nowrap">
                <a class="btn small outline" href="users.php?edit=<?= $u['id'] ?>">Edit</a>
                <?php if ((int) $u['id'] !== (int) $me['id']): ?>
                <form class="inline" method="post" action="users.php" onsubmit="return confirm('Delete <?= h($u['username']) ?>?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <button class="btn small danger">Delete</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php page_end();
