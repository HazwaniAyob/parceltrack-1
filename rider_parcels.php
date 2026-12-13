<?php
require __DIR__ . '/includes/bootstrap.php';
require_role(['rider']);              // only riders, checked on the server

// the rider's own id comes from the session, never from the URL or the form
$st = $pdo->prepare("SELECT id, tracking_number, recipient_name, phone, address, status
                     FROM parcels WHERE assigned_rider_id = ? ORDER BY created_at");
$st->execute([$_SESSION['user_id']]);
$parcels = $st->fetchAll();
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Deliveries | ParcelTrack</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="card card-wide">
  <div class="brand"><h1>Parcel<span>Track</span></h1><p>My assigned deliveries</p></div>
  <?php if (!$parcels): ?>
    <div class="alert alert-ok">No parcels assigned to you yet.</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <tr><th>Tracking no.</th><th>Recipient</th><th>Phone</th><th>Address</th><th>Status</th><th>Action</th></tr>
      <?php foreach ($parcels as $p): ?>
      <tr>
        <td><?= e($p['tracking_number']) ?></td>
        <td><?= e($p['recipient_name']) ?></td>
        <td><?= e($p['phone']) ?></td>
        <td><?= e($p['address']) ?></td>
        <td><?= e($p['status']) ?></td>
        <td><a href="rider_update.php?id=<?= (int)$p['id'] ?>">Update</a></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php endif; ?>
  <div class="links"><a href="dashboard.php">Back to dashboard</a></div>
</div></body></html>