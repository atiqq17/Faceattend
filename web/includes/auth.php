<?php
// Login session, role checks and form protection. Include at the top of every page.
require_once __DIR__ . '/db.php';

const BASE = '/faceattend';

session_name('FASESSID');
session_set_cookie_params(['path' => BASE, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

function h(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// The logged-in user, read from the database on each request,
// so a deleted account or a changed role takes effect at once.
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (isset($_SESSION['uid'])) {
            $st = db()->prepare('SELECT id, username, full_name, role FROM users WHERE id = ?');
            $st->execute([$_SESSION['uid']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

function home_url(string $role): string
{
    $home = [
        'admin'    => '/admin/users.php',
        'lecturer' => '/lecturer/index.php',
        'student'  => '/student/index.php',
    ];
    return BASE . $home[$role];
}

// Stop the page unless the user is logged in with one of the given roles (FR02, TC03).
function require_role(string ...$roles): array
{
    $user = current_user();
    if (!$user) {
        header('Location: ' . BASE . '/login.php');
        exit;
    }
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Access denied. <a href="' . h(home_url($user['role'])) . '">Back to my page</a>');
    }
    return $user;
}

// Every POST form carries this token, so other websites cannot submit forms as the user.
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('This form has expired. Go back, reload the page and try again.');
    }
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
