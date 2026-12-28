<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/layout.php';

$user = require_role('student');
page_start('My Attendance', $user);
?>
<h1>My Attendance</h1>
<p class="muted">This page is built in step 10 of PLAN.md.</p>
<?php page_end();
