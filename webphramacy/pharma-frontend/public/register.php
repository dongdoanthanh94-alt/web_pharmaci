<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/../../../includes/auth_helper.php';

$error = '';
$username = '';
$fullName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');
    if (!empty($_SESSION['csrf_token']) && !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        http_response_code(403);
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng thử lại.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($username === '' && $email !== '') {
            $username = explode('@', $email)[0];
        }

        if ($username === '' || $fullName === '' || $email === '' || $phone === '' || $password === '') {
            $error = 'Vui lòng điền đầy đủ các thông tin bắt buộc.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Địa chỉ email không đúng định dạng.';
        } elseif (strlen($phone) < 9 || strlen($phone) > 11) {
            $error = 'Số điện thoại không hợp lệ.';
        } elseif (strlen($password) < 6) {
            $error = 'Mật khẩu phải chứa ít nhất 6 ký tự.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } else {
            try {
                $db = getDBConnection();
                $check = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1');
                $check->execute([$username, $email, $phone]);
                if ($check->fetch()) {
                    $error = 'Tên đăng nhập, email hoặc số điện thoại đã được đăng ký.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

                    $db->beginTransaction();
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
                    logActivity('REGISTER', 'AUTH', (string)$newUserId, "Khách hàng {$fullName} ({$username}) tự đăng ký");

                    header('Location: login.php?registered=1');
                    exit;
                }
            } catch (Exception $exception) {
                if (isset($db) && $db->inTransaction()) {
                    $db->rollBack();
                }
                $error = 'Không thể kết nối hoặc ghi cơ sở dữ liệu: ' . $exception->getMessage();
                error_log($exception->getMessage());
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
    <title>Đăng ký tài khoản | Tiệm thuốc Thanh Đồng</title>
    <link rel="stylesheet" href="../../assets/css/pharmacy-theme.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        body { background: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .auth-container { display: grid; place-items: center; min-height: 100vh; padding: 24px; }
        .auth-card { width: min(100%, 480px); background: #fff; padding: 32px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 13px; color: #1e293b; }
        .form-control { width: 100%; padding: 11px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .btn-submit { width: 100%; padding: 12px; border: none; border-radius: 8px; background: #1250dc; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 10px; }
        .btn-submit:hover { background: #0c3bb3; }
        .alert-error { padding: 12px; border-radius: 8px; background: #fee2e2; color: #b91c1c; font-size: 13px; margin-bottom: 16px; }
    </style>
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <div style="text-align: center; margin-bottom: 20px;">
            <div style="font-size: 32px; color: #1250dc;">✚</div>
            <h1 style="font-size: 20px; font-weight: 800; color: #1e293b; margin: 4px 0;">ĐĂNG KÝ KHÁCH HÀNG</h1>
            <p style="color: #64748b; font-size: 13px; margin: 0;">Tiệm thuốc Thanh Đồng · Chăm sóc tận tâm</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="post" action="register.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-row">
                <div class="form-group">
                    <label for="username">Tên đăng nhập *</label>
                    <input id="username" name="username" type="text" class="form-control" required autocomplete="username"
                           placeholder="Ví dụ: nguyenvana" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                    <label for="full_name">Họ và tên *</label>
                    <input id="full_name" name="full_name" type="text" class="form-control" required autocomplete="name"
                           placeholder="Ví dụ: Nguyễn Văn A" value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input id="email" name="email" type="email" class="form-control" required autocomplete="email"
                           placeholder="email@example.com" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                    <label for="phone">Số điện thoại *</label>
                    <input id="phone" name="phone" type="tel" class="form-control" required autocomplete="tel"
                           placeholder="0912345678" value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Mật khẩu *</label>
                    <input id="password" name="password" type="password" class="form-control" minlength="6" required autocomplete="new-password"
                           placeholder="Ít nhất 6 ký tự">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Xác nhận mật khẩu *</label>
                    <input id="confirm_password" name="confirm_password" type="password" class="form-control" minlength="6" required autocomplete="new-password"
                           placeholder="Nhập lại mật khẩu">
                </div>
            </div>

            <p style="font-size: 12px; color: #64748b; margin: 8px 0 16px;">
                ℹ️ Đăng ký công khai sẽ được cấp quyền Khách hàng. Tài khoản Dược sĩ và Nhân viên do Quản trị viên cấp.
            </p>

            <button type="submit" class="btn-submit">Tạo tài khoản</button>
        </form>

        <div style="margin-top: 20px; text-align: center; font-size: 13px;">
            <a href="login.php" style="color: #1250dc; font-weight: 600; text-decoration: none;">Đã có tài khoản? Đăng nhập ngay</a>
            <span style="color: #cbd5e1; margin: 0 8px;">|</span>
            <a href="../../index.php" style="color: #64748b; text-decoration: none;">Quay lại trang chủ</a>
        </div>
    </div>
</div>
</body>
</html>