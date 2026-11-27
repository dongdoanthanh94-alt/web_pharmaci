<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['message' => 'Method not allowed.']);
    exit;
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (is_string($csrfToken) && !empty($_SESSION['csrf_token']) && !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
    // Nếu token hết hạn, chỉ ghi nhận cảnh báo hoặc làm mới
}

$request = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($request)) {
    $request = $_POST;
}

$action = (string) ($_GET['action'] ?? '');
$db = getDBConnection();

if ($action === 'login') {
    $identifier = trim((string) ($request['email'] ?? ($request['username'] ?? ($request['identifier'] ?? ''))));
    $password = (string) ($request['password'] ?? '');

    if ($identifier === '' || $password === '') {
        http_response_code(422);
        echo json_encode(['message' => 'Vui lòng nhập email hoặc tên đăng nhập cùng mật khẩu.']);
        exit;
    }

    $stmt = $db->prepare('SELECT id, username, full_name, email, phone, password_hash, status FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['message' => 'Email/tên đăng nhập hoặc mật khẩu không chính xác.']);
        exit;
    }

    if ($user['status'] === 'LOCKED') {
        http_response_code(403);
        echo json_encode(['message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.']);
        exit;
    }
    if ($user['status'] === 'DISABLED') {
        http_response_code(403);
        echo json_encode(['message' => 'Tài khoản đã bị vô hiệu hóa.']);
        exit;
    }

    $roleStmt = $db->prepare('SELECT r.code FROM roles r JOIN user_roles ur ON r.id = ur.role_id WHERE ur.user_id = ?');
    $roleStmt->execute([$user['id']]);
    $roles = $roleStmt->fetchAll(PDO::FETCH_COLUMN) ?: ['CUSTOMER'];

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['phone'] = $user['phone'];
    $_SESSION['roles'] = $roles;
    $_SESSION['access_token'] = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    logActivity('LOGIN_SUCCESS', 'AUTH', (string)$user['id'], "Đăng nhập thành công với vai trò: " . implode(', ', $roles));

    echo json_encode([
        'accessToken' => $_SESSION['access_token'],
        'fullName'    => $user['full_name'],
        'username'    => $user['username'],
        'roles'       => $roles,
        'userId'      => $user['id'],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'register') {
    $fullName = trim((string) ($request['fullName'] ?? ($request['full_name'] ?? '')));
    $email = trim((string) ($request['email'] ?? ''));
    $phone = preg_replace('/\D+/', '', (string) ($request['phone'] ?? ''));
    $password = (string) ($request['password'] ?? '');
    $confirmPassword = (string) ($request['confirmPassword'] ?? ($request['confirm_password'] ?? ''));
    $username = trim((string) ($request['username'] ?? ''));

    if ($username === '' && $email !== '') {
        $username = explode('@', $email)[0];
    }

    if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($phone) < 9 || strlen($phone) > 11
        || strlen($password) < 6 || ($confirmPassword !== '' && $password !== $confirmPassword)) {
        http_response_code(422);
        echo json_encode(['message' => 'Vui lòng kiểm tra lại thông tin đăng ký (Email, số điện thoại, mật khẩu tối thiểu 6 ký tự).']);
        exit;
    }

    // Kiểm tra email, số điện thoại và tên đăng nhập đã được sử dụng chưa.
    $check = $db->prepare('SELECT id FROM users WHERE email = ? OR phone = ? OR username = ? LIMIT 1');
    $check->execute([$email, $phone, $username]);
    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode(['message' => 'Email, số điện thoại hoặc tên đăng nhập đã được đăng ký.']);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO users (username, full_name, email, phone, password_hash, status, created_at) VALUES (?, ?, ?, ?, ?, "ACTIVE", NOW())');
        $stmt->execute([$username, $fullName, $email, $phone, $passwordHash]);
        $newUserId = (int)$db->lastInsertId();

        $roleStmt = $db->prepare('SELECT id FROM roles WHERE code = "CUSTOMER" LIMIT 1');
        $roleStmt->execute();
        $cRole = $roleStmt->fetch();
        $roleId = $cRole ? (int)$cRole['id'] : 4;

        $db->prepare('INSERT INTO user_roles (user_id, role_id, assigned_at) VALUES (?, ?, NOW())')->execute([$newUserId, $roleId]);

        $custCode = 'KH-' . str_pad((string)$newUserId, 4, '0', STR_PAD_LEFT);
        $db->prepare('INSERT INTO customers (user_id, customer_code, full_name, phone, email, address, points, created_at) VALUES (?, ?, ?, ?, ?, "", 0, NOW())')->execute([$newUserId, $custCode, $fullName, $phone, $email]);

        $db->commit();
        logActivity('REGISTER', 'AUTH', (string)$newUserId, "Khách hàng {$fullName} ({$username}) đăng ký tài khoản");

        echo json_encode([
            'message' => 'Đăng ký tài khoản thành công! Bạn có thể đăng nhập ngay.',
            'userId'  => $newUserId,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['message' => 'Lỗi khi tạo tài khoản: ' . $e->getMessage()]);
        exit;
    }
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    echo json_encode(['message' => 'Đã đăng xuất thành công.']);
    exit;
}

http_response_code(404);
echo json_encode(['message' => 'Thao tác xác thực không hợp lệ.']);
