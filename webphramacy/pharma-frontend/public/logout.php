<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/auth_helper.php';

$user = getCurrentUser();
if ($user) {
    logActivity('LOGOUT', 'AUTH', (string)$user['id'], "Người dùng {$user['full_name']} đăng xuất khỏi hệ thống");
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

header('Location: login.php');
exit;
