<?php
// Shared page layout (thesis 3.4.8): white top bar, dark blue menu with the pages of the role.

const MENU = [
    'admin' => [
        ['Manage users', '/admin/users.php'],
        ['Students, courses and classes', '/admin/academics.php'],
        ['Register face', '/admin/register_face.php'],
    ],
    'lecturer' => [
        ['Dashboard', '/lecturer/index.php'],
        ['Attendance session', '/lecturer/session.php'],
        ['Attendance records', '/lecturer/records.php'],
        ['Reports', '/lecturer/report.php'],
    ],
    'student' => [
        ['My attendance', '/student/index.php'],
    ],
];

const ROLE_LABEL = ['admin' => 'Administrator', 'lecturer' => 'Lecturer', 'student' => 'Student'];

function page_start(string $title, array $user): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> | FaceAttend</title>
<link rel="stylesheet" href="<?= BASE ?>/assets/css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= h(home_url($user['role'])) ?>">FaceAttend</a>
    <div class="who">
        <span title="<?= h($user['full_name']) ?>"><?= ROLE_LABEL[$user['role']] ?></span>
        <form method="post" action="<?= BASE ?>/logout.php">
            <?= csrf_field() ?>
            <button class="link">Log out</button>
        </form>
    </div>
</header>
<div class="shell">
<nav class="menu">
<?php foreach (MENU[$user['role']] as [$label, $path]): ?>
    <a href="<?= BASE . $path ?>"<?= $_SERVER['SCRIPT_NAME'] === BASE . $path ? ' class="active" aria-current="page"' : '' ?>><?= h($label) ?></a>
<?php endforeach; ?>
</nav>
<main class="content">
<?php
}

function page_end(): void
{
    echo "</main>\n</div>\n</body>\n</html>\n";
}
