<?php
ini_set('display_errors', '0');   // never show raw errors to users
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again later.');
});

session_set_cookie_params([
    'lifetime' => 0, 'path' => '/',
    'httponly' => true, 'samesite' => 'Lax',   // add 'secure' => true under HTTPS
]);
session_start();
require __DIR__ . '/db.php';

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function log_event(PDO $pdo, ?int $uid, ?string $email, string $event): void {
    $st = $pdo->prepare('INSERT INTO auth_log (user_id, email_attempted, event, ip_address) VALUES (?,?,?,?)');
    $st->execute([$uid, $email !== null ? mb_substr($email, 0, 150) : null, $event, $_SERVER['REMOTE_ADDR'] ?? '']);
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check(): void {
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403); exit('Invalid request.');
    }
}
function require_login(): void {
    if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
}
function require_role(array $roles): void {      // role check on the SERVER
    require_login();
    if (!in_array($_SESSION['role'], $roles, true)) { http_response_code(403); exit('Access denied.'); }
}