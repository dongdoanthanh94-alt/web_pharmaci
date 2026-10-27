<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/api_client.php';
require_once __DIR__ . '/../../config/auth_helpers.php';

pharmacy_require_roles(['ADMIN']);

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        http_response_code(403);
        $error = 'Phiên biểu mẫu đã hết hạn. Vui lòng tải lại trang và thử lại.';
    } else {
        try {
            $result = pharmacy_api_request('POST', '/admin/staff', [
                'fullName' => trim((string) ($_POST['full_name'] ?? '')),
                'email' => trim((string) ($_POST['email'] ?? '')),
                'phone' => preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? '')),
                'password' => (string) ($_POST['password'] ?? ''),
                'confirmPassword' => (string) ($_POST['confirm_password'] ?? ''),
            ]);
            if ($result['status'] >= 200 && $result['status'] < 300) {
                $success = is_array($result['body'])
                    ? (string) ($result['body']['message'] ?? 'Tạo tài khoản nhân viên thành công.')
                    : 'Tạo tài khoản nhân viên thành công.';
            } else {
                $error = is_array($result['body'])
                    ? (string) ($result['body']['detail'] ?? 'Không thể tạo tài khoản nhân viên.')
                    : 'Không thể tạo tài khoản nhân viên.';
            }
        } catch (RuntimeException $exception) {
            $error = 'Không thể kết nối đến dịch vụ quản lý tài khoản. Vui lòng thử lại sau.';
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
    <title>Tạo nhân viên | PharmaCare</title>
    <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>
<main class="app-shell" style="display:grid;place-items:center;padding:24px;">
    <section style="width:min(100%,460px);background:#fff;padding:28px;border-radius:16px;box-shadow:0 12px 36px #12203318;">
        <h1>Tạo tài khoản nhân viên bán hàng</h1>
        <p>Quyền SALES_STAFF được gán tự động. Chỉ Admin có thể tạo tài khoản này.</p>
        <?php foreach (['error' => $error, 'success' => $success] as $kind => $message): ?>
            <?php if ($message !== ''): ?>
                <p role="<?= $kind === 'error' ? 'alert' : 'status' ?>"
                   style="padding:10px;border-radius:8px;<?= $kind === 'error' ? 'background:#fff1f0;color:#b42318;' : 'background:#ecfdf3;color:#067647;' ?>">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>
        <?php endforeach; ?>
        <form method="post" action="staff.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <label for="full_name">Họ và tên</label>
            <input id="full_name" name="full_name" type="text" maxlength="150" required autocomplete="name">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" maxlength="254" required autocomplete="email">
            <label for="phone">Số điện thoại</label>
            <input id="phone" name="phone" type="tel" inputmode="numeric" required autocomplete="tel">
            <label for="password">Mật khẩu tạm</label>
            <input id="password" name="password" type="password" minlength="6" maxlength="72" required autocomplete="new-password">
            <label for="confirm_password">Xác nhận mật khẩu</label>
            <input id="confirm_password" name="confirm_password" type="password" minlength="6" maxlength="72" required autocomplete="new-password">
            <button type="submit">Tạo nhân viên</button>
        </form>
        <p><a href="dashboard.php">Quay lại Dashboard</a></p>
    </section>
</main>
</body>
</html>
