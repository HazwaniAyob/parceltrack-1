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
    <!-- Admin Links -->
    <a class="btn" href="admin_create_rider.php">Create rider account</a>
    <a class="btn btn-outline" href="admin_dashboard.php" style="margin-top: 10px;">Admin Dashboard</a>
    <a class="btn btn-outline" href="admin_assign.php" style="margin-top: 10px;">Assign Parcels</a>
  <?php endif; ?>

  <!-- Rider Links (This will only show if a Rider logs in) -->
  <?php if ($_SESSION['role'] === 'rider'): ?>
    <a class="btn" href="rider_parcels.php">My Deliveries</a>
  <?php endif; ?>

  <a class="btn btn-outline" href="change_password.php" style="margin-top: 10px;">Change password</a>
  
  <form method="post" action="logout.php" style="margin-top: 10px;">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button class="btn-outline" style="width: 100%;">Logout</button>
  </form>
</div></body></html>