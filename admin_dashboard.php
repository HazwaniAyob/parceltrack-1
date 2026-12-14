<?php
require __DIR__ . '/includes/bootstrap.php';
require_role(['admin']);

// 1. Fetch Status Counts
$counts = ['Registered'=>0, 'Assigned'=>0, 'Out for Delivery'=>0, 'Delivered'=>0, 'Failed'=>0];
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM parcels GROUP BY status");
while ($row = $stmt->fetch()) {
    if (array_key_exists($row['status'], $counts)) {
        $counts[$row['status']] = $row['count'];
    }
}

// 2. Fetch Rider Workload (for the CSS chart)
$riderQuery = "
    SELECT u.full_name, COUNT(p.id) as active_parcels 
    FROM users u 
    LEFT JOIN parcels p ON u.id = p.assigned_rider_id AND p.status IN ('Assigned', 'Out for Delivery')
    WHERE u.role = 'rider' AND u.is_active = 1
    GROUP BY u.id 
    ORDER BY active_parcels DESC 
    LIMIT 5
";
$riderStats = $pdo->query($riderQuery)->fetchAll();

// 3. Fetch "Needs Attention" (Failed in last 24h OR stuck Out for Delivery)
$alertQuery = "
    SELECT p.id, p.tracking_number, p.status, u.full_name as rider, MAX(h.created_at) as last_update
    FROM parcels p
    JOIN users u ON p.assigned_rider_id = u.id
    JOIN status_history h ON h.parcel_id = p.id
    WHERE p.status = 'Failed' 
       OR (p.status = 'Out for Delivery' AND h.created_at < NOW() - INTERVAL 24 HOUR)
    GROUP BY p.id
    ORDER BY last_update DESC
    LIMIT 5
";
$alerts = $pdo->query($alertQuery)->fetchAll();
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard | ParcelTrack</title><link rel="stylesheet" href="assets/style.css">
<style>
    /* Dashboard-specific styling */
    .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 15px; margin-bottom: 30px; }
    .stat-card { 
        border: 1px solid #ddd; padding: 20px; border-radius: 8px; text-align: center; background: #fff; 
        text-decoration: none; color: inherit; display: block; transition: all 0.2s ease-in-out;
    }
    .stat-card:hover { transform: translateY(-3px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); border-color: #0056b3; }
    .stat-card h3 { margin: 0 0 10px 0; font-size: 1rem; color: #555; }
    .stat-card .count { font-size: 2.2rem; font-weight: bold; color: #0056b3; }
    
    .chart-section { margin-bottom: 30px; background: #fff; padding: 20px; border-radius: 8px; border: 1px solid #ddd; }
    .bar-row { display: flex; align-items: center; margin-bottom: 10px; }
    .bar-label { width: 120px; font-size: 0.9rem; font-weight: bold; }
    .bar-container { flex-grow: 1; background: #eee; border-radius: 4px; height: 20px; margin-left: 10px; overflow: hidden; }
    .bar-fill { background: #0056b3; height: 100%; border-radius: 4px; color: white; font-size: 0.8rem; text-align: right; padding-right: 5px; line-height: 20px; min-width: 20px;}

    .alert-section { background: #fff; padding: 20px; border-radius: 8px; border: 1px solid #f5c6cb; border-left: 5px solid #dc3545; }
    .alert-section h2 { color: #dc3545; margin-top: 0; font-size: 1.2rem;}
</style>
</head>
<body><div class="card card-wide">
  <div class="brand"><h1>Parcel<span>Track</span></h1><p>Admin Dashboard</p></div>
  
  <!-- 1. KPI CARDS -->
  <div class="dashboard-grid">
    <a href="admin_parcels.php?status=Registered" class="stat-card">
        <h3>Registered</h3><div class="count"><?= $counts['Registered'] ?></div>
    </a>
    <a href="admin_parcels.php?status=Assigned" class="stat-card">
        <h3>Assigned</h3><div class="count"><?= $counts['Assigned'] ?></div>
    </a>
    <a href="admin_parcels.php?status=Out+for+Delivery" class="stat-card">
        <h3>Out for Delivery</h3><div class="count"><?= $counts['Out for Delivery'] ?></div>
    </a>
    <a href="admin_parcels.php?status=Delivered" class="stat-card">
        <h3>Delivered</h3><div class="count"><?= $counts['Delivered'] ?></div>
    </a>
    <a href="admin_parcels.php?status=Failed" class="stat-card">
        <h3>Failed</h3><div class="count"><?= $counts['Failed'] ?></div>
    </a>
  </div>

  <!-- 2. RIDER WORKLOAD CHART -->
  <div class="chart-section">
      <h2>Active Parcel Workload by Rider</h2>
      <?php if (empty($riderStats)): ?>
          <p>No active riders found.</p>
      <?php else: ?>
          <?php foreach ($riderStats as $rider): 
              // Calculate percentage width (max 10 parcels for visual scale)
              $width = min(100, ($rider['active_parcels'] / 10) * 100); 
              if ($rider['active_parcels'] > 0 && $width < 10) $width = 10; // Minimum visual width
          ?>
              <div class="bar-row">
                  <div class="bar-label"><?= e($rider['full_name']) ?></div>
                  <div class="bar-container">
                      <div class="bar-fill" style="width: <?= $width ?>%;">
                          <?= $rider['active_parcels'] ?>
                      </div>
                  </div>
              </div>
          <?php endforeach; ?>
      <?php endif; ?>
  </div>

  <!-- 3. NEEDS ATTENTION ALERTS -->
  <div class="alert-section">
      <h2>🚨 Needs Attention</h2>
      <?php if (empty($alerts)): ?>
          <p style="color: green;">All clear! No failed or severely delayed parcels.</p>
      <?php else: ?>
          <table style="width:100%; text-align:left; border-collapse: collapse;">
              <tr style="border-bottom: 1px solid #ddd;">
                  <th>Tracking No</th><th>Rider</th><th>Issue</th><th>Last Update</th>
              </tr>
              <?php foreach ($alerts as $alert): ?>
              <tr>
                  <td style="padding: 8px 0;"><strong><?= e($alert['tracking_number']) ?></strong></td>
                  <td><?= e($alert['rider']) ?></td>
                  <td>
                      <span style="color: <?= $alert['status'] === 'Failed' ? 'red' : 'orange' ?>; font-weight: bold;">
                          <?= e($alert['status']) ?>
                      </span>
                  </td>
                  <td><?= date('d M, H:i', strtotime($alert['last_update'])) ?></td>
              </tr>
              <?php endforeach; ?>
          </table>
      <?php endif; ?>
  </div>

  <div class="links" style="margin-top: 20px;">
    <a href="admin_assign.php">Assign Parcels</a> | 
    <a href="dashboard.php">Back to Main</a>
  </div>
</div></body></html>
