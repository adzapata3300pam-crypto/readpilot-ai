<?php

declare(strict_types=1);

require_once __DIR__ . '/auth-guard.php';

$user = $_SESSION['readpilot_user'] ?? null;
if (is_array($user) && !empty($user['id'])) {
    try {
        db()->prepare('INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)')->execute([(int) $user['id'], 'logout', 'Signed out']);
    } catch (PDOException $exception) {
        error_log('Logout audit logging failed: ' . $exception->getMessage());
    }
}
setcookie('readpilot_remember', '', time() - 3600, '/', '', false, true);

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
if (isset($_GET['beacon'])) {
    http_response_code(204);
    exit;
}
header('Location: login.php?logged_out=1');
exit;
