<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/layout.php';

$user = require_role('lecturer');
page_start('Lecturer Dashboard', $user);
?>
<h1>Lecturer Dashboard</h1>
<p class="muted">This page is built in step 8 of PLAN.md.</p>
<?php page_end();
