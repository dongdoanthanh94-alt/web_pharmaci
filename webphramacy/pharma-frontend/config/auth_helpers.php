<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function pharmacy_user_has_any_role(array $allowedRoles): bool
{
    $roles = $_SESSION['roles'] ?? [];
    return is_array($roles) && count(array_intersect($allowedRoles, $roles)) > 0;
}

function pharmacy_require_roles(array $allowedRoles, ?string $loginPath = null): void
{
    if ($loginPath === null) {
        $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $loginPath = preg_match('~/(admin|pos)/[^/]+$~', $scriptPath)
            ? '../login.php'
            : 'login.php';
    }
    if (empty($_SESSION['access_token'])) {
        header('Location: ' . $loginPath, true, 302);
        exit;
    }
    if (!pharmacy_user_has_any_role($allowedRoles)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Bạn không có quyền truy cập trang này.';
        exit;
    }
}
