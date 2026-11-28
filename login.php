<?php
require __DIR__ . '/includes/bootstrap.php';
const MAX_ATTEMPTS = 5;
const LOCK_MINUTES = 15;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $generic  = 'Invalid email or password, or account temporarily locked.';

    if (strlen($email) > 150 || strlen($password) > 72) {
        $error = $generic;
    } else {
        $st = $pdo->prepare('SELECT *, (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked FROM users WHERE email = ?');
        $st->execute([$email]);
        $user = $st->fetch();

        if ($user && $user['is_locked']) {
            log_event($pdo, (int)$user['id'], $email, 'login_blocked_locked');
            $error = $generic;
        } elseif ($user && $user['is_active'] && password_verify($password, $user['password_hash'])) {
            $pdo->prepare('UPDATE users SET failed_attempts=0, locked_until=NULL WHERE id=?')->execute([$user['id']]);
            session_regenerate_id(true);          // new session ID on login
            unset($_SESSION['csrf']);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['full_name'];
            log_event($pdo, (int)$user['id'], $email, 'login_success');
            header('Location: dashboard.php'); exit;
        } else {
            if ($user) {
                if ($user['failed_attempts'] + 1 >= MAX_ATTEMPTS) {
                    $pdo->prepare('UPDATE users SET failed_attempts=0, locked_until=DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id=?')
                        ->execute([LOCK_MINUTES, $user['id']]);
                    log_event($pdo, (int)$user['id'], $email, 'account_locked');
                } else {
                    $pdo->prepare('UPDATE users SET failed_attempts=failed_attempts+1 WHERE id=?')->execute([$user['id']]);
                }
            }
            log_event($pdo, $user ? (int)$user['id'] : null, $email, 'login_failed');
            $error = $generic;
        }
    }
}
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><title>Login</title></head><body>
<h1>ParcelTrack Login</h1>
<?php if (!empty($_GET['registered'])): ?><p style="color:green">Registered. Please log in.</p><?php endif; ?>
<?php if ($error): ?><p style="color:red"><?= e($error) ?></p><?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <p><label>Email <input name="email" type="email" maxlength="150"></label></p>
  <p><label>Password <input name="password" type="password"></label></p>
  <button>Login</button> <a href="register.php">Register as seller</a>
</form></body></html>