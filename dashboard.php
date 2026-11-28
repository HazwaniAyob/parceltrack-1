<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard | ParcelTrack</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="card welcome">
  <div class="brand"><h1>Parcel<span>Track</span></h1></div>
  <h2>Welcome, <?= e($_SESSION['name']) ?></h2>
  <span class="badge"><?= e($_SESSION['role']) ?></span>
  <?php if ($_SESSION['role'] === 'admin'): ?>
    <a class="btn" href="admin_create_rider.php">Create rider account</a>
  <?php endif; ?>
  <a class="btn btn-outline" href="change_password.php">Change password</a>
  <form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button class="btn-outline">Logout</button>
  </form>
</div></body></html>