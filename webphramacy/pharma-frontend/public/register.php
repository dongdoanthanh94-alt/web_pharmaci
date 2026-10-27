<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/api_client.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        http_response_code(403);
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.';
    } else {
        try {
            $result = pharmacy_api_request('POST', '/auth/register', [
                'fullName' => trim((string) ($_POST['full_name'] ?? '')),
                'email' => trim((string) ($_POST['email'] ?? '')),
                'phone' => preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? '')),
                'password' => (string) ($_POST['password'] ?? ''),
                'confirmPassword' => (string) ($_POST['confirm_password'] ?? ''),
                'role' => 'CUSTOMER',
            ], false);
            if ($result['status'] >= 200 && $result['status'] < 300) {
                header('Location: login.php?registered=1', true, 303);
                exit;
            }
            $error = is_array($result['body'])
                ? (string) ($result['body']['detail'] ?? 'Không thể tạo tài khoản.')
                : 'Không thể tạo tài khoản.';
        } catch (RuntimeException $exception) {
            $error = 'Không thể kết nối đến dịch vụ đăng ký. Vui lòng thử lại sau.';
            error_log($exception->getMessage());
        }
    }
} else {
    $error = '';
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng ký khách hàng | PharmaCare</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<main class="app-shell" style="display:grid;place-items:center;padding:24px;">
    <section style="width:min(100%,460px);background:#fff;padding:28px;border-radius:16px;box-shadow:0 12px 36px #12203318;">
        <h1>Đăng ký khách hàng</h1>
        <p>Tài khoản công khai chỉ được cấp quyền khách hàng.</p>
        <?php if ($error !== ''): ?>
            <p role="alert" style="padding:10px;border-radius:8px;background:#fff1f0;color:#b42318;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>
        <form method="post" action="register.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <label for="full_name">Họ và tên</label>
            <input id="full_name" name="full_name" type="text" maxlength="150" required autocomplete="name">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" maxlength="254" required autocomplete="email">
            <label for="phone">Số điện thoại</label>
            <input id="phone" name="phone" type="tel" inputmode="numeric" required autocomplete="tel">
            <label for="password">Mật khẩu</label>
            <input id="password" name="password" type="password" minlength="6" maxlength="72" required autocomplete="new-password">
            <label for="confirm_password">Xác nhận mật khẩu</label>
            <input id="confirm_password" name="confirm_password" type="password" minlength="6" maxlength="72" required autocomplete="new-password">
            <button type="submit">Tạo tài khoản khách hàng</button>
        </form>
        <p><a href="login.php">Đã có tài khoản? Đăng nhập</a></p>
        <p><a href="../../index.php">Quay lại trang chủ</a></p>
    </section>
</main>
</body>
</html>
