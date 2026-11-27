<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/../../../includes/auth_helper.php';

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim((string) ($_POST['identifier'] ?? ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['login_csrf'], $csrfToken)) {
        http_response_code(403);
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Vui lòng nhập tên đăng nhập/email và mật khẩu.';
    } else {
        try {
            $db = getDBConnection();
            $stmt = $db->prepare('SELECT id, username, full_name, email, phone, password_hash, status FROM users WHERE username = ? OR email = ? LIMIT 1');
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Tên đăng nhập/email hoặc mật khẩu không chính xác.';
            } elseif ($user['status'] === 'LOCKED') {
                $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
            } elseif ($user['status'] === 'DISABLED') {
                $error = 'Tài khoản đã bị vô hiệu hóa.';
            } else {
                // Lấy vai trò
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
                unset($_SESSION['login_csrf']);

                logActivity('LOGIN_SUCCESS', 'AUTH', (string)$user['id'], "Đăng nhập thành công với vai trò: " . implode(', ', $roles));

                if (in_array('ADMIN', $roles, true)) {
                    $location = '../../index.php?view=admin';
                } elseif (in_array('PHARMACIST', $roles, true) || in_array('STAFF', $roles, true) || in_array('SALES_STAFF', $roles, true)) {
                    $location = '../../index.php?view=pharmacist-pos';
                } else {
                    $location = '../../index.php?view=home';
                }
                header('Location: ' . $location);
                exit;
            }
        } catch (Exception $exception) {
            $error = 'Không thể kết nối đến cơ sở dữ liệu. Vui lòng thử lại sau.';
            error_log($exception->getMessage());
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập | Tiệm thuốc Thanh Đồng</title>
    <link rel="stylesheet" href="../../assets/css/pharmacy-theme.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        body { background: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .auth-container { display: grid; place-items: center; min-height: 100vh; padding: 20px; }
        .auth-card { width: min(100%, 420px); background: #fff; padding: 32px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; color: #1e293b; }
        .form-control { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
        .btn-submit { width: 100%; padding: 12px; border: none; border-radius: 8px; background: #1250dc; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; transition: background 0.2s; }
        .btn-submit:hover { background: #0c3bb3; }
        .alert-error { padding: 12px; border-radius: 8px; background: #fee2e2; color: #b91c1c; font-size: 13px; margin-bottom: 16px; }
        .alert-success { padding: 12px; border-radius: 8px; background: #dcfce7; color: #15803d; font-size: 13px; margin-bottom: 16px; }
        .demo-accounts { margin-top: 24px; padding: 12px; background: #f1f5f9; border-radius: 8px; font-size: 12px; color: #475569; }
        .demo-accounts table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .demo-accounts td { padding: 4px 6px; }
    </style>
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <div style="text-align: center; margin-bottom: 24px;">
            <div style="font-size: 32px; color: #1250dc;">✚</div>
            <h1 style="font-size: 20px; font-weight: 800; color: #1e293b; margin: 4px 0;">TIỆM THUỐC THANH ĐỒNG</h1>
            <p style="color: #64748b; font-size: 13px; margin: 0;">Đăng nhập hệ thống quản lý nhà thuốc</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['registered'])): ?>
            <div class="alert-success" role="status">Đăng ký tài khoản thành công! Bạn có thể đăng nhập ngay.</div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="identifier">Tên đăng nhập hoặc Email</label>
                <input id="identifier" name="identifier" type="text" class="form-control" required autocomplete="username"
                       placeholder="admin / duocsi / nhanvien / email..."
                       value="<?= htmlspecialchars($identifier, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password"
                       placeholder="Nhập mật khẩu...">
            </div>
            <button type="submit" class="btn-submit">Đăng nhập</button>
        </form>

        <div style="margin-top: 18px; text-align: center; font-size: 13px;">
            <a href="register.php" style="color: #1250dc; font-weight: 600; text-decoration: none;">Tạo tài khoản khách hàng mới</a>
            <span style="color: #cbd5e1; margin: 0 8px;">|</span>
            <a href="../../index.php" style="color: #64748b; text-decoration: none;">Quay lại trang chủ</a>
        </div>

        <div class="demo-accounts">
            <strong>Tài khoản thử nghiệm (Mật khẩu chung: 123456):</strong>
            <table>
                <tr><td>👑 <strong>Admin:</strong></td><td>admin</td></tr>
                <tr><td>🩺 <strong>Dược sĩ:</strong></td><td>duocsi</td></tr>
                <tr><td>🧾 <strong>Nhân viên:</strong></td><td>nhanvien</td></tr>
                <tr><td>👤 <strong>Khách hàng:</strong></td><td>khachhang</td></tr>
            </table>
        </div>
    </div>
</div>
</body>
</html>