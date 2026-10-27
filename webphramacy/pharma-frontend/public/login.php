<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/api_client.php';

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['login_csrf'], $csrfToken)) {
        http_response_code(403);
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Vui lòng nhập email hợp lệ và mật khẩu.';
    } else {
        try {
            $result = pharmacy_api_request('POST', '/auth/login', [
                'email' => $email,
                'password' => $password,
            ], false);
            if ($result['status'] >= 200 && $result['status'] < 300
                && is_array($result['body'])
                && !empty($result['body']['accessToken'])
                && is_array($result['body']['roles'] ?? null)) {
                session_regenerate_id(true);
                $_SESSION['access_token'] = $result['body']['accessToken'];
                $_SESSION['full_name'] = $result['body']['fullName'] ?? '';
                $_SESSION['roles'] = $result['body']['roles'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                unset($_SESSION['login_csrf']);
                $roles = $_SESSION['roles'];
                if (in_array('ADMIN', $roles, true)) {
                    $location = 'admin/dashboard.php';
                } elseif (in_array('SALES_STAFF', $roles, true)
                    || in_array('PHARMACIST', $roles, true)) {
                    $location = 'pos/dashboard.php';
                } else {
                    $location = '../../index.php';
                }
                header('Location: ' . $location);
                exit;
            }
            $error = is_array($result['body'])
                ? (string) ($result['body']['detail'] ?? 'Email hoặc mật khẩu không chính xác.')
                : 'Email hoặc mật khẩu không chính xác.';
        } catch (RuntimeException $exception) {
            $error = 'Không thể kết nối đến dịch vụ đăng nhập. Vui lòng thử lại sau.';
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
    <title>Đăng nhập | PharmaCare</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<main class="app-shell" style="display:grid;place-items:center;padding:24px;">
    <section style="width:min(100%,420px);background:#fff;padding:28px;border-radius:16px;box-shadow:0 12px 36px #12203318;">
        <h1 style="margin:0 0 8px;">Đăng nhập</h1>
        <p style="margin:0 0 22px;color:#64748b;">Nhập email và mật khẩu để tiếp tục.</p>
        <?php if ($error !== ''): ?>
            <p role="alert" style="padding:10px;border-radius:8px;background:#fff1f0;color:#b42318;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>
        <form method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">
            <label style="display:block;margin:14px 0 6px;font-weight:600;" for="email">Email</label>
            <input id="email" name="email" type="email" maxlength="254" required autocomplete="username"
                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;padding:11px;border:1px solid #d8dee8;border-radius:8px;">
            <label style="display:block;margin:14px 0 6px;font-weight:600;" for="password">Mật khẩu</label>
            <input id="password" name="password" type="password" maxlength="72" required autocomplete="current-password"
                   style="width:100%;padding:11px;border:1px solid #d8dee8;border-radius:8px;">
            <button type="submit" style="width:100%;margin-top:20px;padding:12px;border:0;border-radius:8px;background:#1250dc;color:white;font-weight:700;">
                Đăng nhập
            </button>
        </form>
        <?php if (isset($_GET['registered'])): ?>
            <p role="status" style="color:#067647;">Đăng ký thành công. Hãy đăng nhập để tiếp tục.</p>
        <?php endif; ?>
        <p style="margin:18px 0 0;"><a href="register.php">Tạo tài khoản khách hàng</a></p>
        <p><a href="../../index.php">Quay lại trang chủ</a></p>
    </section>
</main>
</body>
</html>
