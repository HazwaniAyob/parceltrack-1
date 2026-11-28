<?php
require __DIR__ . '/includes/bootstrap.php';
$errors = []; $name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name     = trim($_POST['full_name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($name === '' || mb_strlen($name) > 100)  $errors[] = 'Enter your name (max 100 characters).';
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
            // role is set here on the server, never taken from the form
            $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)')
                ->execute([$name, $email, $hash, 'seller']);
            header('Location: login.php?registered=1'); exit;
        }
    }
}
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Register</title></head><body>
<h1>Seller Registration</h1>
<?php foreach ($errors as $err): ?><p style="color:red"><?= e($err) ?></p><?php endforeach; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <p><label>Full name <input name="full_name" maxlength="100" value="<?= e($name) ?>"></label></p>
  <p><label>Email <input name="email" type="email" maxlength="150" value="<?= e($email) ?>"></label></p>
  <p><label>Password (min 10) <input name="password" type="password"></label></p>
  <p><label>Confirm <input name="confirm" type="password"></label></p>
  <button>Register</button>
</form></body></html>
