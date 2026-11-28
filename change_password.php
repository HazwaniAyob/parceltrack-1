<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$errors = []; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = $_POST['current'] ?? '';
    $new     = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    $row = $st->fetch();

    if (!$row || !password_verify($current, $row['password_hash'])) {
        $errors[] = 'Current password is incorrect.';
    }
    if (strlen($new) < 10 || strlen($new) > 72) $errors[] = 'New password must be 10 to 72 characters.';
    if ($new !== $confirm) $errors[] = 'New passwords do not match.';
    if ($new === $current && $new !== '') $errors[] = 'New password must be different from the current one.';

    if (!$errors) {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_BCRYPT), $_SESSION['user_id']]);
        session_regenerate_id(true);       // new session ID after a password change
        log_event($pdo, (int)$_SESSION['user_id'], null, 'password_changed');
        $success = 'Password changed successfully.';
    }
}
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Change Password | ParcelTrack</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="card">
  <div class="brand"><h1>Parcel<span>Track</span></h1><p>Change your password</p></div>
  <?php if ($success): ?><div class="alert alert-ok"><?= e($success) ?></div><?php endif; ?>
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="current">Current password</label>
    <input id="current" name="current" type="password">
    <label for="new">New password (min 10 characters)</label>
    <input id="new" name="new" type="password">
    <label for="confirm">Confirm new password</label>
    <input id="confirm" name="confirm" type="password">
    <button>Change password</button>
  </form>
  <div class="links"><a href="dashboard.php">Back to dashboard</a></div>
</div></body></html>