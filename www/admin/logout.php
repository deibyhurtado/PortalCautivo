<?php
require __DIR__ . '/../lib/config.php';
require __DIR__ . '/../lib/session.php';
boot_session();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'] ?? false, $p['httponly'] ?? true);
}
session_destroy();
header('Location: ' . ADMIN_BASE . '/login.php');
exit;
