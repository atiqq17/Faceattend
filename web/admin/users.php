<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
page_start('Manage Users', $user);
?>
<h1>Manage Users</h1>
<p class="muted">This page is built in step 3 of PLAN.md.</p>
<?php page_end();
