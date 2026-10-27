<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/api_client.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['message' => 'Method not allowed.']);
    exit;
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
    http_response_code(403);
    echo json_encode(['message' => 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang.']);
    exit;
}

$request = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($request)) {
    http_response_code(400);
    echo json_encode(['message' => 'Dữ liệu yêu cầu không hợp lệ.']);
    exit;
}

$action = (string) ($_GET['action'] ?? '');
$routes = [
    'login' => '/auth/login',
    'register' => '/auth/register',
    'otp-request' => '/auth/otp/request',
    'otp-verify' => '/auth/otp/verify',
];
if (!isset($routes[$action])) {
    http_response_code(404);
    echo json_encode(['message' => 'Không tìm thấy thao tác xác thực.']);
    exit;
}

if ($action === 'register') {
    $payload = [
        'fullName' => trim((string) ($request['fullName'] ?? '')),
        'email' => trim((string) ($request['email'] ?? '')),
        'phone' => preg_replace('/\D+/', '', (string) ($request['phone'] ?? '')),
        'password' => (string) ($request['password'] ?? ''),
        'confirmPassword' => (string) ($request['confirmPassword'] ?? ''),
        'role' => 'CUSTOMER',
    ];
    if ($payload['fullName'] === '' || !filter_var($payload['email'], FILTER_VALIDATE_EMAIL)
        || !preg_match('/^0[35789][0-9]{8}$/', $payload['phone'])
        || strlen($payload['password']) < 6 || $payload['password'] !== $payload['confirmPassword']) {
        http_response_code(422);
        echo json_encode(['message' => 'Vui lòng kiểm tra lại thông tin đăng ký.']);
        exit;
    }
} elseif ($action === 'login') {
    $payload = [
        'email' => trim((string) ($request['email'] ?? '')),
        'password' => (string) ($request['password'] ?? ''),
    ];
    if (!filter_var($payload['email'], FILTER_VALIDATE_EMAIL) || $payload['password'] === '') {
        http_response_code(422);
        echo json_encode(['message' => 'Vui lòng nhập email hợp lệ và mật khẩu.']);
        exit;
    }
} elseif ($action === 'otp-request') {
    $payload = ['phone' => preg_replace('/[^0-9+]/', '', (string) ($request['phone'] ?? ''))];
} else {
    $payload = [
        'phone' => preg_replace('/[^0-9+]/', '', (string) ($request['phone'] ?? '')),
        'otp' => trim((string) ($request['otp'] ?? '')),
    ];
    if ($payload['phone'] === '' || $payload['otp'] === '') {
        http_response_code(422);
        echo json_encode(['message' => 'Vui lòng nhập số điện thoại và mã OTP.']);
        exit;
    }
}

try {
    $result = pharmacy_api_request('POST', $routes[$action], $payload, false);
    http_response_code($result['status']);
    if (in_array($action, ['login', 'otp-verify'], true)
        && $result['status'] >= 200 && $result['status'] < 300
        && is_array($result['body']) && !empty($result['body']['accessToken'])
        && is_array($result['body']['roles'] ?? null)) {
        session_regenerate_id(true);
        $_SESSION['access_token'] = $result['body']['accessToken'];
        $_SESSION['full_name'] = $result['body']['fullName'] ?? '';
        $_SESSION['roles'] = $result['body']['roles'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    echo json_encode($result['body'], JSON_THROW_ON_ERROR);
} catch (RuntimeException $exception) {
    error_log($exception->getMessage());
    http_response_code(502);
    echo json_encode(['message' => 'Không thể kết nối đến dịch vụ PharmaCare. Vui lòng thử lại sau.']);
}
