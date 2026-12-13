<?php
require __DIR__ . '/includes/bootstrap.php';
require_role(['rider']);              // only riders, checked on the server

const MAX_PHOTO = 2097152;                              // 2 MB
const PHOTO_DIR = __DIR__ . '/../../private/uploads';   // outside the web root

// whitelist: the only next steps allowed from each current status
$next = [
  'Assigned'         => ['Out for Delivery'],
  'Out for Delivery' => ['Delivered', 'Failed'],
];

function load_parcel(PDO $pdo, $id) {
    if (!$id) return false;
    // ownership check: the parcel must be assigned to THIS rider (id from the session)
    $st = $pdo->prepare('SELECT id, tracking_number, status FROM parcels WHERE id = ? AND assigned_rider_id = ?');
    $st->execute([$id, $_SESSION['user_id']]);
    return $st->fetch();
}

// returns [saved file name, error message]
function save_photo(array $f): array {
    if (!isset($f['error']) || is_array($f['error'])) return [null, 'Upload failed.'];
    if ($f['error'] === UPLOAD_ERR_NO_FILE) return [null, 'Please attach a proof-of-delivery photo.'];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return [null, 'Photo is too large (max 2 MB).'];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Upload failed. Please try again.'];
    if ($f['size'] > MAX_PHOTO) return [null, 'Photo is too large (max 2 MB).'];
    if (!is_uploaded_file($f['tmp_name'])) return [null, 'Upload failed.'];

    // check the REAL content, not the file name or the type the browser claims
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    if ($ext === null || @getimagesize($f['tmp_name']) === false) {
        return [null, 'Only real JPG or PNG photos are allowed.'];
    }

    if (!is_dir(PHOTO_DIR) && !mkdir(PHOTO_DIR, 0755, true)) {
        error_log('Upload folder missing and could not be created');
        return [null, 'Could not save the photo.'];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;     // new random name, the original name is never used
    if (!move_uploaded_file($f['tmp_name'], PHOTO_DIR . '/' . $name)) {
        error_log('move_uploaded_file failed');
        return [null, 'Could not save the photo.'];
    }
    return [$name, null];
}

$id = filter_var($_POST['id'] ?? $_GET['id'] ?? '', FILTER_VALIDATE_INT);
$parcel = load_parcel($pdo, $id);
if (!$parcel) {                       // same message whether it does not exist or is not yours
    http_response_code(404);
    exit('Parcel not found.');
}

$errors = []; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new     = $_POST['status'] ?? '';
    $allowed = $next[$parcel['status']] ?? [];
    if (!in_array($new, $allowed, true)) $errors[] = 'Invalid status change.';

    $photo = null;
    // Delivered and Failed both need a proof-of-delivery photo
    if (!$errors && in_array($new, ['Delivered', 'Failed'], true)) {
        [$photo, $photoError] = save_photo($_FILES['photo'] ?? []);
        if ($photoError) $errors[] = $photoError;
    }

    if (!$errors) {
        $pdo->beginTransaction();
        $up = $pdo->prepare('UPDATE parcels SET status = ?, pod_photo = COALESCE(?, pod_photo)
                             WHERE id = ? AND assigned_rider_id = ? AND status = ?');
        $up->execute([$new, $photo, $parcel['id'], $_SESSION['user_id'], $parcel['status']]);
        if ($up->rowCount() === 1) {
            $pdo->prepare('INSERT INTO status_history (parcel_id,status,changed_by) VALUES (?,?,?)')
                ->execute([$parcel['id'], $new, $_SESSION['user_id']]);
            $pdo->commit();
            log_event($pdo, (int)$_SESSION['user_id'], null, 'status_updated');
            $success = 'Status updated.';
            $parcel = load_parcel($pdo, $parcel['id']);
        } else {
            $pdo->rollBack();
            if ($photo) @unlink(PHOTO_DIR . '/' . $photo);   // do not keep a photo for a failed update
            $errors[] = 'Could not update this parcel.';
        }
    }
}
$choices = $next[$parcel['status']] ?? [];
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Update Delivery | ParcelTrack</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="card">
  <div class="brand"><h1>Parcel<span>Track</span></h1><p>Update delivery status</p></div>
  <?php if ($success): ?><div class="alert alert-ok"><?= e($success) ?></div><?php endif; ?>
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <p><strong><?= e($parcel['tracking_number']) ?></strong><br>Current status: <span class="badge"><?= e($parcel['status']) ?></span></p>
  <?php if ($choices): ?>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int)$parcel['id'] ?>">
    <label for="status">New status</label>
    <select id="status" name="status">
      <?php foreach ($choices as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
    </select>
    <?php if (in_array('Delivered', $choices, true)): ?>
      <label for="photo">Proof-of-delivery photo (JPG or PNG, max 2 MB)</label>
      <input id="photo" name="photo" type="file" accept="image/jpeg,image/png">
      <p class="hint">Required when you choose Delivered or Failed.</p>
    <?php endif; ?>
    <button>Update status</button>
  </form>
  <?php else: ?>
    <div class="alert alert-ok">This delivery is finished. No more updates.</div>
  <?php endif; ?>
  <div class="links"><a href="rider_parcels.php">Back to my deliveries</a></div>
</div></body></html>