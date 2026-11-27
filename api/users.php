<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

requireRole(['ADMIN'], true);

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($method === 'GET') {
    $sql = '
        SELECT u.id, u.username, u.full_name AS fullName, u.email, u.phone, u.status, u.created_at AS createdAt,
               GROUP_CONCAT(r.code SEPARATOR ", ") AS role,
               GROUP_CONCAT(r.name SEPARATOR ", ") AS role_name
        FROM users u
        LEFT JOIN user_roles ur ON u.id = ur.user_id
        LEFT JOIN roles r ON ur.role_id = r.id
        GROUP BY u.id
        ORDER BY u.id ASC
    ';
    $users = $db->query($sql)->fetchAll();
    foreach ($users as &$u) {
        $u['roles'] = array_filter(array_map('trim', explode(',', (string)($u['role'] ?? 'CUSTOMER'))));
    }
    unset($u);
    echo json_encode($users, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;

    $username = trim((string)($data['username'] ?? ''));
    $fullName = trim((string)($data['full_name'] ?? ($data['fullName'] ?? '')));
    $email = trim((string)($data['email'] ?? ''));
    $phone = preg_replace('/\D+/', '', (string)($data['phone'] ?? ''));
    $password = (string)($data['password'] ?? '123456');
    $roleCode = strtoupper(trim((string)($data['role'] ?? 'STAFF')));

    if (!in_array($roleCode, ['ADMIN', 'PHARMACIST', 'STAFF', 'CUSTOMER'], true)) {
        $roleCode = 'STAFF';
    }

    if ($username === '' && $email !== '') {
        $username = explode('@', $email)[0];
    }

    if ($username === '' || $fullName === '' || $email === '' || $phone === '') {
        jsonResponse(['success' => false, 'message' => 'Vui lòng điền đầy đủ tên đăng nhập, họ tên, email và số điện thoại.'], 400);
    }

    $check = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1');
    $check->execute([$username, $email, $phone]);
    if ($check->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Tên đăng nhập, email hoặc số điện thoại đã tồn tại.'], 409);
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO users (username, full_name, email, phone, password_hash, status, created_at) VALUES (?, ?, ?, ?, ?, "ACTIVE", NOW())');
        $stmt->execute([$username, $fullName, $email, $phone, $passwordHash]);
        $newUserId = (int)$db->lastInsertId();

        $rStmt = $db->prepare('SELECT id FROM roles WHERE code = ? LIMIT 1');
        $rStmt->execute([$roleCode]);
        $roleRow = $rStmt->fetch();
        $roleId = $roleRow ? (int)$roleRow['id'] : 3;

        $db->prepare('INSERT INTO user_roles (user_id, role_id, assigned_at) VALUES (?, ?, NOW())')->execute([$newUserId, $roleId]);
        $db->commit();

        logActivity('CREATE_USER', 'USERS', (string)$newUserId, "Admin tạo tài khoản {$username} quyền {$roleCode}");

        jsonResponse([
            'success' => true,
            'message' => "Tạo tài khoản {$username} ({$roleCode}) thành công!",
            'userId'  => $newUserId,
        ], 201);
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Create user error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Lỗi tạo tài khoản: ' . $e->getMessage()], 500);
    }
}

if ($method === 'PUT' || $method === 'PATCH') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: [];

    if ($id <= 0) {
        $id = (int)($data['id'] ?? 0);
    }
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID tài khoản không hợp lệ.'], 400);
    }

    $action = (string)($_GET['action'] ?? '');

    // Duyệt tài khoản
    if ($action === 'approve') {
        $db->prepare('UPDATE users SET status = "ACTIVE" WHERE id = ?')->execute([$id]);
        logActivity('APPROVE_USER', 'USERS', (string)$id, "Admin duyệt kích hoạt tài khoản ID {$id}");
        jsonResponse(['success' => true, 'message' => 'Đã kích hoạt tài khoản thành công!']);
    }

    // Đổi trạng thái khóa/mở khóa
    if ($action === 'status' || isset($data['toggle_status'])) {
        $uStmt = $db->prepare('SELECT status FROM users WHERE id = ?');
        $uStmt->execute([$id]);
        $curStatus = $uStmt->fetchColumn();
        $newStatus = ($curStatus === 'ACTIVE') ? 'LOCKED' : 'ACTIVE';
        $db->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
        logActivity('UPDATE_USER_STATUS', 'USERS', (string)$id, "Chuyển trạng thái ID {$id} sang {$newStatus}");
        jsonResponse(['success' => true, 'message' => "Đã chuyển trạng thái sang {$newStatus}."]);
    }

    // Cập nhật thông tin họ tên, email, phone
    $fullName = trim((string)($data['fullName'] ?? ($data['full_name'] ?? '')));
    $email = trim((string)($data['email'] ?? ''));
    $phone = preg_replace('/\D+/', '', (string)($data['phone'] ?? ''));

    if ($fullName !== '' || $email !== '' || $phone !== '') {
        $updateFields = [];
        $params = [];
        if ($fullName !== '') { $updateFields[] = 'full_name = ?'; $params[] = $fullName; }
        if ($email !== '') { $updateFields[] = 'email = ?'; $params[] = $email; }
        if ($phone !== '') { $updateFields[] = 'phone = ?'; $params[] = $phone; }
        $params[] = $id;

        $db->prepare('UPDATE users SET ' . implode(', ', $updateFields) . ' WHERE id = ?')->execute($params);
        logActivity('UPDATE_USER', 'USERS', (string)$id, "Admin cập nhật thông tin tài khoản ID {$id}");
        jsonResponse(['success' => true, 'message' => 'Đã cập nhật thông tin tài khoản thành công!']);
    }

    jsonResponse(['success' => false, 'message' => 'Không có trường nào được cập nhật.'], 400);
}

if ($method === 'DELETE') {
    if ($id <= 0) {
        $id = (int)($_GET['id'] ?? 0);
    }
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID tài khoản không hợp lệ.'], 400);
    }

    if ($id === (int)($_SESSION['user_id'] ?? 0)) {
        jsonResponse(['success' => false, 'message' => 'Không thể xóa tài khoản đang đăng nhập.'], 400);
    }

    $db->prepare('UPDATE users SET status = "DISABLED" WHERE id = ?')->execute([$id]);
    logActivity('DISABLE_USER', 'USERS', (string)$id, "Admin vô hiệu hóa tài khoản ID {$id}");
    jsonResponse(['success' => true, 'message' => 'Đã vô hiệu hóa tài khoản thành công!']);
}
