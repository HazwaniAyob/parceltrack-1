<?php
require __DIR__ . '/includes/bootstrap.php';
require_role(['admin']); // Server-side check

$counts = [
    'Registered' => 0,
    'Assigned' => 0,
    'Out for Delivery' => 0,
    'Delivered' => 0,
    'Failed' => 0
];

try {
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM parcels GROUP BY status");
    while ($row = $stmt->fetch()) {
        if (array_key_exists($row['status'], $counts)) {
            $counts[$row['status']] = $row['count'];
        }
    }
} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $error = "Unable to load dashboard data.";
}
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard | ParcelTrack</title><link rel="stylesheet" href="assets/style.css">
<style>
    .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-top: 20px; }
    .stat-card { border: 1px solid #ddd; padding: 15px; border-radius: 8px; text-align: center; background: #fafafa; }
    .stat-card h3 { margin: 0 0 10px 0; font-size: 1rem; color: #555; }
    .stat-card .count { font-size: 2rem; font-weight: bold; color: #0056b3; }
</style>
</head>
<body><div class="card card-wide">
  <div class="brand"><h1>Parcel<span>Track</span></h1><p>Admin Dashboard</p></div>
  
  <?php if (isset($error)): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

  <div class="dashboard-grid">
    <div class="stat-card"><h3>Registered</h3><div class="count"><?= e((string)$counts['Registered']) ?></div></div>
    <div class="stat-card"><h3>Assigned</h3><div class="count"><?= e((string)$counts['Assigned']) ?></div></div>
    <div class="stat-card"><h3>Out for Delivery</h3><div class="count"><?= e((string)$counts['Out for Delivery']) ?></div></div>
    <div class="stat-card"><h3>Delivered</h3><div class="count"><?= e((string)$counts['Delivered']) ?></div></div>
    <div class="stat-card"><h3>Failed</h3><div class="count"><?= e((string)$counts['Failed']) ?></div></div>
  </div>

  <div class="links" style="margin-top: 20px;">
    <a href="admin_assign.php">Assign Parcels</a> | 
    <a href="dashboard.php">Back to Main</a>
  </div>
</div></body></html>