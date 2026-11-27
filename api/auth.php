<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

$action = (string) ($_GET['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'];

header('Content-Type: application/json; charset=utf-8');

if ($action === 'login' && $method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;

    $identifier = trim((string)($data['identifier'] ?? ($data['email'] ?? ($data['username'] ?? ''))));
    $password = (string)($data['password'] ?? '');

    if ($identifier === '' || $password === '') {
        jsonResponse(['success' => false, 'message' => 'Vui lòng nhập tên đăng nhập/email và mật khẩu.'], 400);
    }

    $db = getDBConnection();
    // Cho phép đăng nhập bằng cả username hoặc email
    $stmt = $db->prepare('SELECT id, username, full_name, email, phone, password_hash, status FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(['success' => false, 'message' => 'Tài khoản hoặc mật khẩu không chính xác.'], 401);
    }

    if ($user['status'] === 'LOCKED') {
        jsonResponse(['success' => false, 'message' => 'Tài khoản của bạn đã bị tạm khóa. Vui lòng liên hệ quản trị viên.'], 403);
    }
    if ($user['status'] === 'DISABLED') {
        jsonResponse(['success' => false, 'message' => 'Tài khoản đã bị vô hiệu hóa.'], 403);
    }

    if (!password_verify($password, $user['password_hash'])) {
        logActivity('LOGIN_FAILED', 'AUTH', (string)$user['id'], "Đăng nhập thất bại do sai mật khẩu cho tài khoản: {$identifier}");
        jsonResponse(['success' => false, 'message' => 'Tài khoản hoặc mật khẩu không chính xác.'], 401);
    }

    // Lấy danh sách vai trò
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

    jsonResponse([
        'success'      => true,
        'message'      => 'Đăng nhập thành công!',
        'accessToken'  => $_SESSION['access_token'],
        'userId'       => $user['id'],
        'username'     => $user['username'],
        'fullName'     => $user['full_name'],
        'email'        => $user['email'],
        'phone'        => $user['phone'],
        'roles'        => $roles,
        'csrfToken'    => $_SESSION['csrf_token'],
    ]);
}

if ($action === 'register' && $method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;

    $username = trim((string)($data['username'] ?? ''));
    $fullName = trim((string)($data['fullName'] ?? ($data['full_name'] ?? '')));
    $email = trim((string)($data['email'] ?? ''));
    $phone = preg_replace('/\D+/', '', (string)($data['phone'] ?? ''));
    $password = (string)($data['password'] ?? '');
    $confirmPassword = (string)($data['confirmPassword'] ?? ($data['confirm_password'] ?? ''));

    // Nếu người dùng không nhập username thì tự động tạo từ email hoặc số điện thoại
    if ($username === '' && $email !== '') {
        $username = explode('@', $email)[0];
    }

    if ($fullName === '' || $email === '' || $phone === '' || $password === '') {
        jsonResponse(['success' => false, 'message' => 'Vui lòng điền đầy đủ các trường bắt buộc.'], 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'Địa chỉ email không hợp lệ.'], 400);
    }

    if (strlen($phone) < 9 || strlen($phone) > 11) {
        jsonResponse(['success' => false, 'message' => 'Số điện thoại không hợp lệ (9 - 11 chữ số).'], 400);
    }

    if (strlen($password) < 6) {
        jsonResponse(['success' => false, 'message' => 'Mật khẩu phải có độ dài tối thiểu 6 ký tự.'], 400);
    }

    if ($confirmPassword !== '' && $password !== $confirmPassword) {
        jsonResponse(['success' => false, 'message' => 'Mật khẩu xác nhận không khớp.'], 400);
    }

    $db = getDBConnection();

    // Kiểm tra trùng username
    $checkStmt = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $checkStmt->execute([$username]);
    if ($checkStmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Tên đăng nhập đã tồn tại. Vui lòng chọn tên khác.'], 409);
    }

    // Kiểm tra trùng email
    $checkStmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $checkStmt->execute([$email]);
    if ($checkStmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Email này đã được đăng ký tài khoản.'], 409);
    }

    // Kiểm tra trùng số điện thoại
    $checkStmt = $db->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
    $checkStmt->execute([$phone]);
    if ($checkStmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Số điện thoại này đã được đăng ký tài khoản.'], 409);
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $db->beginTransaction();
    try {
        $insertUser = $db->prepare('INSERT INTO users (username, full_name, email, phone, password_hash, status, created_at) VALUES (?, ?, ?, ?, ?, "ACTIVE", NOW())');
        $insertUser->execute([$username, $fullName, $email, $phone, $passwordHash]);
        $newUserId = (int)$db->lastInsertId();

        // Gán vai trò mặc định là CUSTOMER (id = 4)
        $roleStmt = $db->prepare('SELECT id FROM roles WHERE code = "CUSTOMER" LIMIT 1');
        $roleStmt->execute();
        $customerRole = $roleStmt->fetch();
        $roleId = $customerRole ? (int)$customerRole['id'] : 4;

        $insertRole = $db->prepare('INSERT INTO user_roles (user_id, role_id, assigned_at) VALUES (?, ?, NOW())');
        $insertRole->execute([$newUserId, $roleId]);

        // Tạo bản ghi trong bảng customers
        $customerCode = 'KH-' . str_pad((string)$newUserId, 4, '0', STR_PAD_LEFT);
        $insertCust = $db->prepare('INSERT INTO customers (user_id, customer_code, full_name, phone, email, address, points, created_at) VALUES (?, ?, ?, ?, ?, "", 0, NOW())');
        $insertCust->execute([$newUserId, $customerCode, $fullName, $phone, $email]);

        $db->commit();

        logActivity('REGISTER', 'AUTH', (string)$newUserId, "Khách hàng {$fullName} ({$username}) đăng ký tài khoản mới");

        jsonResponse([
            'success' => true,
            'message' => 'Đăng ký tài khoản thành công! Bạn có thể đăng nhập ngay.',
            'userId'  => $newUserId,
        ], 201);
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Register error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Đã xảy ra lỗi khi tạo tài khoản: ' . $e->getMessage()], 500);
    }
}

if ($action === 'logout') {
    $user = getCurrentUser();
    if ($user) {
        logActivity('LOGOUT', 'AUTH', (string)$user['id'], "Người dùng {$user['full_name']} đã đăng xuất");
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    jsonResponse(['success' => true, 'message' => 'Đã đăng xuất thành công.']);
}

if ($action === 'me') {
    $user = getCurrentUser();
    if (!$user) {
        jsonResponse(['authenticated' => false], 200);
    }
    jsonResponse([
        'authenticated' => true,
        'user'          => $user,
        'csrfToken'     => $_SESSION['csrf_token'] ?? '',
    ]);
}

jsonResponse(['success' => false, 'message' => 'Hành động không hợp lệ.'], 404);
