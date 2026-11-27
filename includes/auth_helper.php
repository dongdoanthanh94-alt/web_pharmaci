<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('pharmacy_session');
    session_set_cookie_params([
        'lifetime' => 86400 * 7,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Luôn đồng bộ dữ liệu người dùng mới nhất từ MySQL để đảm bảo chuẩn UTF-8
if (!empty($_SESSION['user_id'])) {
    try {
        $syncDb = getDBConnection();
        $syncStmt = $syncDb->prepare('SELECT full_name, email, phone, status FROM users WHERE id = ? LIMIT 1');
        $syncStmt->execute([(int)$_SESSION['user_id']]);
        if ($syncUser = $syncStmt->fetch()) {
            $_SESSION['full_name'] = $syncUser['full_name'];
            $_SESSION['email'] = $syncUser['email'];
            $_SESSION['phone'] = $syncUser['phone'];
        }
    } catch (\Throwable $e) {
        // Bỏ qua nếu chưa kết nối được DB
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Trả về thông tin người dùng đang đăng nhập hoặc null
 * @return array<string, mixed>|null
 */
function getCurrentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'        => (int) $_SESSION['user_id'],
        'username'  => (string) ($_SESSION['username'] ?? ''),
        'full_name' => (string) ($_SESSION['full_name'] ?? ''),
        'email'     => (string) ($_SESSION['email'] ?? ''),
        'phone'     => (string) ($_SESSION['phone'] ?? ''),
        'roles'     => (array) ($_SESSION['roles'] ?? []),
    ];
}

/**
 * Kiểm tra xem người dùng hiện tại có vai trò trong danh sách cho phép không
 * @param array<string> $allowedRoles
 */
function userHasAnyRole(array $allowedRoles): bool
{
    $roles = $_SESSION['roles'] ?? [];
    if (!is_array($roles)) {
        return false;
    }
    return count(array_intersect($allowedRoles, $roles)) > 0;
}

/**
 * Bắt buộc người dùng phải đăng nhập và có vai trò phù hợp
 * @param array<string> $allowedRoles
 */
function requireRole(array $allowedRoles, bool $isApi = false): void
{
    $user = getCurrentUser();
    if ($user === null) {
        if ($isApi) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để thực hiện thao tác này.']);
            exit;
        }
        header('Location: pharma-frontend/public/login.php');
        exit;
    }

    if (!userHasAnyRole($allowedRoles)) {
        if ($isApi) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền thực hiện thao tác này.']);
            exit;
        }
        http_response_code(403);
        exit('Bạn không có quyền truy cập trang này.');
    }
}

/**
 * Ghi log thao tác hệ thống vào bảng activity_logs
 */
function logActivity(string $action, string $module, ?string $recordId = null, ?string $details = null): void
{
    try {
        $db = getDBConnection();
        $userId = $_SESSION['user_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $stmt = $db->prepare('INSERT INTO activity_logs (user_id, action, module, record_id, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$userId, $action, $module, $recordId, $details, $ip]);
    } catch (Exception $e) {
        error_log('Failed to log activity: ' . $e->getMessage());
    }
}

/**
 * Phản hồi JSON chuẩn
 */
function jsonResponse(mixed $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
