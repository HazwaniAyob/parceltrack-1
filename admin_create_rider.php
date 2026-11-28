<?php
require __DIR__ . '/includes/bootstrap.php';
require_role(['admin']);          // server-side check: only admins get in

$errors = []; $success = ''; $name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name     = trim($_POST['full_name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Enter a name (max 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Enter a valid email.';
    if (strlen($password) < 10 || strlen($password) > 72) $errors[] = 'Password must be 10 to 72 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            $errors[] = 'This email cannot be registered.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            // role is forced to 'rider' on the server, never taken from the form
            $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)')
                ->execute([$name, $email, $hash, 'rider']);
            log_event($pdo, (int)$_SESSION['user_id'], $email, 'rider_created');
            $success = 'Rider account created.';
            $name = $email = '';
        }
    }
}
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create Rider | ParcelTrack</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="card">
  <div class="brand"><h1>Parcel<span>Track</span></h1><p>Create a rider account</p></div>
  <?php if ($success): ?><div class="alert alert-ok"><?= e($success) ?></div><?php endif; ?>
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="full_name">Rider's full name</label>
    <input id="full_name" name="full_name" maxlength="100" value="<?= e($name) ?>">
    <label for="email">Email</label>
    <input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>">
    <label for="password">Password (min 10 characters)</label>
    <input id="password" name="password" type="password">
    <label for="confirm">Confirm password</label>
    <input id="confirm" name="confirm" type="password">
    <button>Create rider</button>
  </form>
  <div class="links"><a href="dashboard.php">Back to dashboard</a></div>
</div></body></html>