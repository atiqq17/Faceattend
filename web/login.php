<?php
// Login page for all roles (FR01, thesis Figure 3.9).
require __DIR__ . '/includes/auth.php';

if ($user = current_user()) {
    header('Location: ' . home_url($user['role']));
    exit;
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $st = db()->prepare('SELECT id, password_hash, role FROM users WHERE username = ?');
    $st->execute([$username]);
    $row = $st->fetch();
    if ($row && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
        session_regenerate_id(true);   // new session id after login
        $_SESSION['uid'] = $row['id'];
        header('Location: ' . home_url($row['role']));
        exit;
    }
    $error = 'Wrong username or password.';   // same message for both, so usernames cannot be guessed
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | FaceAttend</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>
<body class="login-page">
<form class="login-box" method="post" autocomplete="on">
    <h1>FaceAttend</h1>
    <p class="subtitle">Student Attendance Management System</p>
    <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?= csrf_field() ?>
    <label for="username">Username</label>
    <input id="username" name="username" placeholder="Enter your username" value="<?= h($username) ?>" required autofocus autocomplete="username">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" placeholder="Enter your password" required autocomplete="current-password">
    <button class="btn primary">Login</button>
    <p class="hint">Forgot your password? Contact the administrator.</p>
</form>
</body>
</html>
