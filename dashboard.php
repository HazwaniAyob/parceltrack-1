<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Dashboard</title></head><body>
<h1>Welcome, <?= e($_SESSION['name']) ?> (<?= e($_SESSION['role']) ?>)</h1>
<?php if ($_SESSION['role'] === 'admin'): ?><a href="admin_create_rider.php">Create rider account</a><?php endif; ?>
    <p><a href="change_password.php">Change password</a></p>
<form method="post" action="logout.php">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button>Logout</button>
</form></body></html>