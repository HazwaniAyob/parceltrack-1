<?php
require __DIR__ . '/includes/bootstrap.php';
require_role(['admin']);  //only admins, checked on the server

$errors = []; $success = '';

//active riders (also used to check the submitted rider id)
$riders = $pdo->query("SELECT id, full_name FROM users WHERE role='rider' AND is_active=1 ORDER BY full_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $parcel_id = filter_var($_POST['parcel_id'] ?? '', FILTER_VALIDATE_INT);
    $rider_id  = filter_var($_POST['rider_id'] ?? '', FILTER_VALIDATE_INT);

    if (!$parcel_id || !$rider_id) {
        $errors[] = 'Choose a parcel and a rider.';
    } else {
        $st = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='rider' AND is_active=1");
        $st->execute([$rider_id]);
        if (!$st->fetch()) $errors[] = 'Invalid rider.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        $up = $pdo->prepare("UPDATE parcels SET assigned_rider_id=?, status='Assigned' WHERE id=? AND status='Registered'");
        $up->execute([$rider_id, $parcel_id]);
        if ($up->rowCount() === 1) {
            $pdo->prepare('INSERT INTO status_history (parcel_id,status,changed_by) VALUES (?,?,?)')
                ->execute([$parcel_id, 'Assigned', $_SESSION['user_id']]);
            $pdo->commit();
            log_event($pdo, (int)$_SESSION['user_id'], null, 'parcel_assigned');
            $success = 'Parcel assigned.';
        } else {
            $pdo->rollBack();
            $errors[] = 'That parcel is not available for assignment.';
        }
    }
}

// only the fields the admin needs here, no name/phone/address (data minimisation, P3)
$parcels = $pdo->query("SELECT id, tracking_number, weight FROM parcels WHERE status='Registered' ORDER BY created_at")->fetchAll();
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Assign Parcels | ParcelTrack</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="card">
  <div class="brand"><h1>Parcel<span>Track</span></h1><p>Assign a parcel to a rider</p></div>
  <?php if ($success): ?><div class="alert alert-ok"><?= e($success) ?></div><?php endif; ?>
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

      <?php if (empty($parcels)): ?>
      <div class="alert alert-ok" style="background-color: #e2e3e5; color: #383d41; border-color: #d6d8db;">
          There are currently no registered parcels to assign. 
          <br><br>
          <a href="dashboard.php" style="font-weight: bold;">Wait for a seller to register one.</a>
      </div>
  <?php else: ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label for="parcel_id">Parcel</label>
        <select id="parcel_id" name="parcel_id">
          <?php foreach ($parcels as $p): ?>
            <option value="<?= (int)$p['id'] ?>"><?= e($p['tracking_number']) ?> (<?= e((string)$p['weight']) ?> kg)</option>
          <?php endforeach; ?>
        </select>
        <label for="rider_id">Rider</label>
        <select id="rider_id" name="rider_id">
          <?php foreach ($riders as $r): ?>
            <option value="<?= (int)$r['id'] ?>"><?= e($r['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <button>Assign</button>
      </form>
  <?php endif; ?>
        <option value="<?= (int)$p['id'] ?>"><?= e($p['tracking_number']) ?> (<?= e((string)$p['weight']) ?> kg)</option>
      <?php endforeach; ?>
    </select>
    <label for="rider_id">Rider</label>
    <select id="rider_id" name="rider_id">
      <?php foreach ($riders as $r): ?>
        <option value="<?= (int)$r['id'] ?>"><?= e($r['full_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button>Assign</button>
  </form>
  <div class="links" style="margin-top: 15px;">
    <a href="admin_dashboard.php" style="font-weight: bold; color: #0056b3;">📊 Go to Admin Dashboard</a> | 
    <a href="dashboard.php">Back to Main</a>
</div>
</div></body></html>

