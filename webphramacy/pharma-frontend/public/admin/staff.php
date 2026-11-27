<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../../includes/auth_helper.php';

requireRole(['ADMIN']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');
    if (!empty($_SESSION['csrf_token']) && !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        http_response_code(403);
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $role = strtoupper(trim((string) ($_POST['role'] ?? 'STAFF')));

        if ($username === '' && $email !== '') {
            $username = explode('@', $email)[0];
        }

        if ($username === '' || $fullName === '' || $email === '' || $phone === '' || $password === '') {
            $error = 'Vui lòng điền đầy đủ các thông tin.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Địa chỉ email không hợp lệ.';
        } elseif (strlen($password) < 6 || $password !== $confirmPassword) {
            $error = 'Mật khẩu tối thiểu 6 ký tự và phải trùng khớp.';
        } else {
            try {
                $db = getDBConnection();
                $check = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1');
                $check->execute([$username, $email, $phone]);
                if ($check->fetch()) {
                    $error = 'Tên đăng nhập, email hoặc số điện thoại đã tồn tại.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

                    $db->beginTransaction();
                    $stmt = $db->prepare('INSERT INTO users (username, full_name, email, phone, password_hash, status, created_at) VALUES (?, ?, ?, ?, ?, "ACTIVE", NOW())');
                    $stmt->execute([$username, $fullName, $email, $phone, $passwordHash]);
                    $newUserId = (int)$db->lastInsertId();

                    $rStmt = $db->prepare('SELECT id FROM roles WHERE code = ? LIMIT 1');
                    $rStmt->execute([$role]);
                    $roleRow = $rStmt->fetch();
                    $roleId = $roleRow ? (int)$roleRow['id'] : 3;

                    $db->prepare('INSERT INTO user_roles (user_id, role_id, assigned_at) VALUES (?, ?, NOW())')->execute([$newUserId, $roleId]);
                    $db->commit();

                    logActivity('CREATE_STAFF', 'USERS', (string)$newUserId, "Admin tạo nhân sự {$fullName} ({$username}) quyền {$role}");
                    $success = "Tạo tài khoản {$fullName} ({$username}) thành công với vai trò {$role}!";
                }
            } catch (Exception $e) {
                if (isset($db) && $db->inTransaction()) {
                    $db->rollBack();
                }
                $error = 'Lỗi hệ thống: ' . $e->getMessage();
            }
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tạo nhân sự | Tiệm thuốc Thanh Đồng</title>
    <link rel="stylesheet" href="../../assets/css/pharmacy-theme.css">
    <style>
        body { background: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .form-wrap { display: grid; place-items: center; min-height: 100vh; padding: 24px; }
        .form-box { width: min(100%, 500px); background: #fff; padding: 32px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; }
        .field { margin-bottom: 14px; }
        .field label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #1e293b; }
        .field input, .field select { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .btn-submit { width: 100%; padding: 12px; border: none; border-radius: 8px; background: #1250dc; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 10px; }
        .alert-err { padding: 12px; border-radius: 8px; background: #fee2e2; color: #b91c1c; font-size: 13px; margin-bottom: 16px; }
        .alert-suc { padding: 12px; border-radius: 8px; background: #dcfce7; color: #15803d; font-size: 13px; margin-bottom: 16px; }
    </style>
</head>
<body>
<div class="form-wrap">
    <div class="form-box">
        <h2 style="font-size: 18px; font-weight: 800; color: #1e293b; margin: 0 0 6px;">TẠO TÀI KHOẢN NHÂN SỰ</h2>
        <p style="color: #64748b; font-size: 13px; margin: 0 0 20px;">Dành riêng cho Quản trị viên cấp quyền Nhân viên / Dược sĩ</p>

        <?php if ($error !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="alert-suc"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" action="staff.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <div class="grid-2">
                <div class="field">
                    <label>Tên đăng nhập *</label>
                    <input name="username" type="text" required placeholder="nhanvien_01">
                </div>
                <div class="field">
                    <label>Vai trò hệ thống *</label>
                    <select name="role">
                        <option value="STAFF">🧾 Nhân viên bán hàng</option>
                        <option value="PHARMACIST">🩺 Dược sĩ</option>
                        <option value="ADMIN">👑 Quản trị viên</option>
                    </select>
                </div>
            </div>
            <div class="field">
                <label>Họ và tên *</label>
                <input name="full_name" type="text" required placeholder="Nguyễn Văn B">
            </div>
            <div class="grid-2">
                <div class="field">
                    <label>Email *</label>
                    <input name="email" type="email" required placeholder="staff@tiemthuocthanhdong.vn">
                </div>
                <div class="field">
                    <label>Số điện thoại *</label>
                    <input name="phone" type="tel" required placeholder="0912345678">
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label>Mật khẩu tạm *</label>
                    <input name="password" type="password" minlength="6" required placeholder="Ít nhất 6 ký tự">
                </div>
                <div class="field">
                    <label>Xác nhận mật khẩu *</label>
                    <input name="confirm_password" type="password" minlength="6" required placeholder="Nhập lại mật khẩu">
                </div>
            </div>
            <button type="submit" class="btn-submit">＋ Tạo tài khoản nhân sự</button>
        </form>

        <p style="margin-top: 18px; text-align: center;">
            <a href="../../index.php?view=admin" style="color: #1250dc; font-size: 13px; text-decoration: none; font-weight: 600;">← Quay lại Bảng điều khiển Admin</a>
        </p>
    </div>
</div>
</body>
</html>