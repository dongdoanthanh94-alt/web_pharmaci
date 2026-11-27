<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/../includes/auth_helper.php';

$requestedView = (string) ($_GET['view'] ?? 'home');
$knownViews = [
    'home', 'prescription', 'reminder', 'orders', 'wiki', 'cart-view',
    'pharmacist-pos', 'warehouse-fefo', 'warehouse-manager', 'admin', 'reports', 'inventory',
];
if (!in_array($requestedView, $knownViews, true)) {
    $requestedView = 'home';
}
$viewRoles = [
    'admin' => ['ADMIN'],
    'reports' => ['ADMIN'],
    'pharmacist-pos' => ['SALES_STAFF', 'STAFF', 'PHARMACIST', 'ADMIN'],
    'prescription' => ['CUSTOMER', 'SALES_STAFF', 'STAFF', 'PHARMACIST', 'ADMIN'],
    'reminder' => ['CUSTOMER', 'STAFF', 'SALES_STAFF', 'PHARMACIST', 'ADMIN'],
    'orders' => ['CUSTOMER', 'SALES_STAFF', 'STAFF', 'PHARMACIST', 'ADMIN'],
    'warehouse-fefo' => ['SALES_STAFF', 'STAFF', 'PHARMACIST', 'WAREHOUSE', 'ADMIN'],
    'warehouse-manager' => ['PHARMACIST', 'ADMIN'],
    'inventory' => ['SALES_STAFF', 'STAFF', 'PHARMACIST', 'WAREHOUSE', 'ADMIN'],
];
if (isset($viewRoles[$requestedView])) {
    if (empty($_SESSION['access_token']) && empty($_SESSION['user_id'])) {
        header('Location: pharma-frontend/public/login.php', true, 302);
        exit;
    }
    $curRoles = $_SESSION['roles'] ?? [];
    if (!array_intersect($viewRoles[$requestedView], $curRoles)) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập trang này.');
    }
}

// Tải dữ liệu thời gian thực trực tiếp từ MySQL database
$db = getDBConnection();

// Đồng bộ họ tên và thông tin người dùng từ MySQL để đảm bảo chuẩn UTF-8
if (!empty($_SESSION['user_id'])) {
    try {
        $syncStmt = $db->prepare('SELECT full_name, email, phone FROM users WHERE id = ? LIMIT 1');
        $syncStmt->execute([(int)$_SESSION['user_id']]);
        if ($syncRow = $syncStmt->fetch()) {
            $_SESSION['full_name'] = $syncRow['full_name'];
            $_SESSION['email'] = $syncRow['email'];
            $_SESSION['phone'] = $syncRow['phone'];
        }
    } catch (\Throwable $e) {}
}

$apiBaseUrl = '../api';
$authSession = [
    'accessToken' => $_SESSION['access_token'] ?? null,
    'userId' => $_SESSION['user_id'] ?? null,
    'username' => $_SESSION['username'] ?? null,
    'fullName' => $_SESSION['full_name'] ?? null,
    'roles' => $_SESSION['roles'] ?? ['CUSTOMER'],
    'csrfToken' => $_SESSION['csrf_token'] ?? '',
    'initialView' => $requestedView,
];
$pageTitle = 'Tiệm thuốc Thanh Đồng - Chăm sóc sức khỏe tận tâm & Uy tín';

$medsStmt = $db->query('
    SELECT m.id, m.name, m.active_ingredient AS ingredient,
    m.strength, m.dosage_form,
           CASE WHEN m.requires_prescription = 1 THEN "Rx" ELSE "OTC" END AS type,
           CAST(m.sale_price AS UNSIGNED) AS price, m.unit, m.description AS `desc`,
           m.image, m.barcode, m.code,
           COALESCE(SUM(i.quantity), 0) AS stock,
           COALESCE(MIN(i.batch_number), "PAR-2601-A") AS batch,
           COALESCE(DATE_FORMAT(MIN(i.expiry_date), "%d/%m/%Y"), "15/12/2026") AS expiry,
           CASE WHEN m.status = "ACTIVE" THEN true ELSE false END AS active
    FROM medicines m
    LEFT JOIN inventory i ON m.id = i.medicine_id
    GROUP BY m.id
    ORDER BY m.id ASC
');
$dbMedicines = $medsStmt->fetchAll();

$ordersStmt = $db->query('
    SELECT o.id, o.order_code,
           COALESCE(c.full_name, "Khách lẻ") AS customerName,
           COALESCE(c.phone, "") AS phone,
           CAST(o.final_amount AS UNSIGNED) AS total,
           o.payment_method AS payment,
           o.order_status AS status,
           DATE_FORMAT(o.order_date, "%H:%i Hôm nay") AS time,
           COALESCE(o.shipping_address, "Nhận tại quầy") AS address,
           COALESCE((SELECT GROUP_CONCAT(CONCAT(m.name, " x ", od.quantity) SEPARATOR ", ") FROM order_details od JOIN medicines m ON od.medicine_id = m.id WHERE od.order_id = o.id), "Sản phẩm thuốc") AS items
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.id
    ORDER BY o.id DESC
');
$dbOrders = $ordersStmt->fetchAll();

$rxStmt = $db->query('
    SELECT p.id, p.customer_name AS customerName, p.phone, p.status,
           DATE_FORMAT(p.created_at, "%H:%i Hôm nay") AS createdAt,
           COALESCE(p.symptoms_note, "") AS note,
           COALESCE(p.image_path, "img/Decolgen.jpg") AS image,
           SHA2(CONCAT(p.id, p.customer_name, p.phone), 256) AS cipherHash
    FROM prescriptions p
    ORDER BY p.id DESC
');
$dbPrescriptions = $rxStmt->fetchAll();

$remStmt = $db->query('
    SELECT r.id, r.session_time AS session, r.reminder_time AS time,
           r.medicine_name AS name, r.dosage AS dose,
           CASE WHEN r.is_taken = 1 THEN true ELSE false END AS taken
    FROM reminders r
    ORDER BY r.reminder_time ASC
');
$dbReminders = $remStmt->fetchAll();

$logStmt = $db->query('
    SELECT DATE_FORMAT(a.created_at, "%H:%i:%s") AS time,
           a.action AS event,
           COALESCE(u.full_name, "Hệ thống") AS user,
           COALESCE(a.details, "") AS detail
    FROM activity_logs a
    LEFT JOIN users u ON a.user_id = u.id
    ORDER BY a.id DESC
    LIMIT 30
');
$dbLogs = $logStmt->fetchAll();

$usersStmt = $db->query('
    SELECT u.id, u.username, u.phone, u.full_name AS fullName, u.email,
           COALESCE((SELECT r.code FROM roles r JOIN user_roles ur ON r.id = ur.role_id WHERE ur.user_id = u.id LIMIT 1), "CUSTOMER") AS role,
           u.status, DATE_FORMAT(u.created_at, "%d/%m/%Y") AS createdAt
    FROM users u
    ORDER BY u.id ASC
');
$dbUsers = $usersStmt->fetchAll();

$invStmt = $db->query('
    SELECT i.*, m.name AS medicine_name, m.unit, m.dosage_form,
           DATEDIFF(i.expiry_date, CURRENT_DATE) AS days_left,
           CASE
               WHEN i.expiry_date < CURRENT_DATE THEN "EXPIRED"
               WHEN DATEDIFF(i.expiry_date, CURRENT_DATE) <= 90 THEN "NEAR_EXPIRY"
               ELSE "NORMAL"
           END AS fefo_status
    FROM inventory i
    JOIN medicines m ON i.medicine_id = m.id
    WHERE m.status = "ACTIVE"
    ORDER BY i.expiry_date ASC, i.quantity ASC
');
$dbInventory = $invStmt->fetchAll();

$todayRevStmt = $db->query('SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE DATE(order_date) = CURRENT_DATE');
$todayRev = (float)$todayRevStmt->fetchColumn();
if ($todayRev <= 0) {
    $todayRev = (float)$db->query('SELECT COALESCE(SUM(final_amount), 0) FROM orders')->fetchColumn();
}
$totalOrderCount = count($dbOrders);
$totalMedsCount = count($dbMedicines);
$totalUsersCount = count($dbUsers);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <!-- Các tệp định kiểu -->
    <link rel="stylesheet" href="assets/css/pharmacy-theme.css?v=20261125">
    <script>
        window.PHARMACY_API_BASE_URL = <?= json_encode($apiBaseUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.PHARMACY_AUTH_SESSION = <?= json_encode($authSession, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.INITIAL_MEDICINES = <?= json_encode($dbMedicines, JSON_UNESCAPED_UNICODE) ?>;
        window.INITIAL_ORDERS = <?= json_encode($dbOrders, JSON_UNESCAPED_UNICODE) ?>;
        window.INITIAL_PRESCRIPTIONS = <?= json_encode($dbPrescriptions, JSON_UNESCAPED_UNICODE) ?>;
        window.INITIAL_REMINDERS = <?= json_encode($dbReminders, JSON_UNESCAPED_UNICODE) ?>;
        window.INITIAL_LOGS = <?= json_encode($dbLogs, JSON_UNESCAPED_UNICODE) ?>;
        window.INITIAL_USERS = <?= json_encode($dbUsers, JSON_UNESCAPED_UNICODE) ?>;
    </script>
</head>
<body>

    <!-- 1. Thanh tiện ích phía trên -->
    <div class="lc-topbar">
        <div class="lc-topbar-left">
            <span class="lc-topbar-badge">★ CAM KẾT 100% THUỐC CHÍNH HÃNG</span>
            <span>📞 Tổng đài tư vấn miễn cước: <strong>1800 6928</strong></span>
            <span>📍 Cơ sở đạt chuẩn GPP - Bộ Y Tế</span>
        </div>
        <div class="lc-topbar-right">
            <span id="authStatusLabel">Chưa đăng nhập:</span>
            <button class="lc-role-pill" id="roleSwitchBtn" onclick="toggleRoleDropdown()">
                <span id="currentRoleLabel">👤 Khách hàng (Bệnh nhân)</span>
                <span style="font-size: 9px;">▼</span>
            </button>
            <div id="roleDropdown" style="display:none;position:absolute;top:32px;right:24px;background:#fff;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,0.15);padding:8px;z-index:999;border:1px solid #e2e8f0;min-width:210px;">
                <div style="padding:8px 12px;font-size:12px;font-weight:700;color:#1e293b;cursor:pointer;border-radius:6px;" onclick="window.lcApp.switchRole('CUSTOMER'); toggleRoleDropdown();">
                    👤 Khách hàng (Customer)
                </div>
                <div class="auth-role-option" data-role-option="PHARMACIST" style="display:none;padding:8px 12px;font-size:12px;font-weight:700;color:#1250DC;cursor:pointer;border-radius:6px;" onclick="window.lcApp.switchRole('PHARMACIST'); toggleRoleDropdown();">
                    🩺 Dược sĩ (Pharmacist POS & Thẩm định)
                </div>
                <div class="auth-role-option" data-role-option="SALES_STAFF" style="display:none;padding:8px 12px;font-size:12px;font-weight:700;color:#059669;cursor:pointer;border-radius:6px;" onclick="window.lcApp.switchRole('SALES_STAFF'); toggleRoleDropdown();">
                    🧾 Nhân viên bán hàng
                </div>
                <div class="auth-role-option" data-role-option="WAREHOUSE" style="display:none;padding:8px 12px;font-size:12px;font-weight:700;color:#059669;cursor:pointer;border-radius:6px;" onclick="window.lcApp.switchRole('WAREHOUSE'); toggleRoleDropdown();">
                    📦 Nhân viên kho
                </div>
                <div class="auth-role-option" data-role-option="ADMIN" style="display:none;padding:8px 12px;font-size:12px;font-weight:700;color:#7E22CE;cursor:pointer;border-radius:6px;border-top:1px solid #f1f5f9;margin-top:4px;" onclick="window.lcApp.switchRole('ADMIN'); toggleRoleDropdown();">
                    👑 Quản trị viên (Admin Dashboard)
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Phần đầu trang và thương hiệu Thanh Đồng -->
    <header class="lc-header">
        <div class="lc-header-inner">
            <!-- Logo thương hiệu -->
            <a href="#" class="lc-brand" onclick="window.lcApp.setView('home')">
                <div class="lc-brand-logo">✚</div>
                <div class="lc-brand-text">
                    <span class="lc-brand-sub">TIỆM THUỐC UY TÍN</span>
                    <span class="lc-brand-title">THANH <span>ĐỒNG</span></span>
                </div>
            </a>

            <!-- Thanh tìm kiếm có chức năng gợi ý trực tiếp -->
            <div class="lc-search-wrap">
                <div class="lc-search-box">
                    <span class="lc-search-icon">🔍</span>
                    <input type="text" id="lcSearchInput" class="lc-search-input" placeholder="Tìm tên thuốc, dược chất, triệu chứng bệnh..." autocomplete="off">
                    <button class="lc-search-btn">Tìm kiếm</button>
                </div>
                <div class="lc-search-dropdown" id="lcSearchDropdown"></div>
            </div>

            <!-- Các nút thao tác -->
            <div class="lc-actions">
                <button class="lc-action-btn btn-pill" data-view="prescription" onclick="window.lcApp.setView('prescription')">
                    <span>📷</span> Tải đơn thuốc
                </button>
                <button class="lc-action-btn" data-view="reminder" onclick="window.lcApp.setView('reminder')">
                    <span>⏰</span> Lịch uống thuốc
                </button>
                <button class="lc-action-btn" data-view="cart-view" onclick="window.lcApp.setView('cart-view')">
                    <span>🛒</span> Giỏ hàng <span class="lc-badge-count" id="cartBadgeCount">0</span>
                </button>
                <button class="lc-action-btn" onclick="window.lcApp.openLoginModal()">
                    <span>👤</span> Đăng nhập
                </button>
                <button class="lc-action-btn" onclick="window.lcApp.openRegisterModal()">
                    <span>＋</span> Đăng ký
                </button>
                <button class="lc-action-btn" id="logoutBtn" style="display:none;" onclick="window.lcApp.logout()">
                    <span>↪</span> Đăng xuất
                </button>
            </div>
        </div>
    </header>

    <!-- 3. Điều hướng danh mục -->
    <nav class="lc-nav">
        <div class="lc-nav-inner">
            <button class="lc-tab active" data-view="home" onclick="window.lcApp.setView('home')">🏠 Trang chủ</button>
            <button class="lc-tab" data-view="prescription" onclick="window.lcApp.setView('prescription')">📋 Đơn thuốc điện tử</button>
            <button class="lc-tab" data-view="reminder" onclick="window.lcApp.setView('reminder')">⏰ Lịch nhắc uống thuốc</button>
            <button class="lc-tab" data-view="orders" onclick="window.lcApp.setView('orders')">🛍️ Quản lý đơn hàng</button>
            <button class="lc-tab" data-view="wiki" onclick="window.lcApp.setView('wiki')">📖 Cẩm nang sức khỏe</button>
            <button class="lc-tab role-pharmacist" style="display:none;" data-view="pharmacist-pos" onclick="window.lcApp.setView('pharmacist-pos')">💻 Bán hàng POS</button>
            <button class="lc-tab role-warehouse" style="display:none;" data-view="warehouse-fefo" onclick="window.lcApp.setView('warehouse-fefo')">📦 Tồn kho FEFO</button>
            <button class="lc-tab role-warehouse-manager" style="display:none;" data-view="warehouse-manager" onclick="window.lcApp.setView('warehouse-manager')">🏬 Kho được phân công</button>
            <button class="lc-tab role-admin" style="display:none;" data-view="admin" onclick="window.lcApp.setView('admin')">👑 Quản trị Admin</button>
        </div>
    </nav>

    <!-- 4. Khu vực nội dung chính -->
    <main class="lc-container">

        <!-- ================= MÀN HÌNH 1: TRANG CHỦ ================= -->
        <section id="view-home" class="lc-view-section">
            <!-- Biểu ngữ nổi bật -->
            <div class="lc-hero-banner">
                <div class="lc-hero-content">
                    <h1>MUA THUỐC THEO ĐƠN DỄ DÀNG</h1>
                    <p>Chụp hoặc tải ảnh đơn thuốc để được Dược sĩ Tiệm thuốc Thanh Đồng tư vấn chuẩn xác, kê đúng liều và giao tận nhà siêu tốc trong 2 giờ.</p>
                    <div class="lc-hero-cta">
                        <button class="lc-btn-primary" onclick="window.lcApp.setView('prescription')">
                            <span>📷</span> Chụp / Tải đơn thuốc ngay
                        </button>
                        <button class="lc-btn-outline" onclick="window.lcApp.setView('reminder')">
                            <span>⏰</span> Thiết lập lịch uống thuốc
                        </button>
                    </div>
                </div>
            </div>

            <!-- Danh mục và lối tắt truy cập -->
            <div class="lc-section-header">
                <div class="lc-section-title">Danh mục thuốc & Dược phẩm nổi bật</div>
                <div style="font-size: 13px; color: var(--lc-blue); font-weight: 700; cursor: pointer;" onclick="window.lcApp.setView('cart-view')">Xem giỏ hàng →</div>
            </div>

            <div class="lc-category-grid" aria-label="Danh mục thuốc">
                <article class="lc-category-card">
                    <img src="img/Panadol%20Extra.jpg" alt="Thuốc giảm đau, hạ sốt">
                    <strong>Giảm đau, hạ sốt</strong>
                </article>
                <article class="lc-category-card">
                    <img src="img/Enterogermina%20(Men%20vi%20sinh).jpg" alt="Thuốc và men vi sinh hỗ trợ tiêu hóa">
                    <strong>Tiêu hóa</strong>
                </article>
                <article class="lc-category-card">
                    <img src="img/Augmentin.jpg" alt="Thuốc kháng sinh">
                    <strong>Kháng sinh</strong>
                </article>
                <article class="lc-category-card">
                    <img src="img/B%E1%BB%95%20ph%E1%BA%BF%20Nam%20H%C3%A0,%20Siro%20B%E1%BA%A3o%20Thanh.jpg" alt="Sản phẩm hỗ trợ hô hấp">
                    <strong>Hô hấp</strong>
                </article>
                <article class="lc-category-card">
                    <img src="img/Loratadine%2010mg.jpg" alt="Thuốc chống dị ứng">
                    <strong>Chống dị ứng</strong>
                </article>
                <article class="lc-category-card">
                    <img src="img/N%C6%B0%E1%BB%9Bc%20mu%E1%BB%91i%20sinh%20l%C3%BD%20NaCl%200.9%25.jpg" alt="Nước muối sinh lý chăm sóc mắt, mũi, họng">
                    <strong>Chăm sóc mắt, mũi, họng</strong>
                </article>
            </div>

            <!-- Danh sách sản phẩm được đồng bộ trực tiếp từ MySQL -->
            <div class="lc-product-grid">
                <?php foreach ($dbMedicines as $med): ?>
                <div class="lc-product-card" role="button" tabindex="0" onclick="window.lcApp.openProductDetail(<?= (int)$med['id'] ?>)" onkeydown="if(event.key==='Enter'||event.key===' ')window.lcApp.openProductDetail(<?= (int)$med['id'] ?>)">
                    <?php if ($med['type'] === 'Rx'): ?>
                        <span class="lc-rx-badge">Thuốc kê đơn (Rx)</span>
                    <?php else: ?>
                        <span class="lc-otc-badge">Không kê đơn (OTC)</span>
                    <?php endif; ?>
                    <div class="lc-product-img">
                        <?php if (!empty($med['image']) && file_exists(__DIR__ . '/' . $med['image'])): ?>
                            <img src="<?= htmlspecialchars($med['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($med['name'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            💊
                        <?php endif; ?>
                    </div>
                    <div class="lc-product-name"><?= htmlspecialchars($med['name'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="lc-product-sub"><?= htmlspecialchars($med['ingredient'] . ($med['desc'] ? ' · ' . $med['desc'] : ''), ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="lc-product-price"><?= number_format((float)$med['price'], 0, ',', '.') ?> ₫ <small>/ <?= htmlspecialchars($med['unit'], ENT_QUOTES, 'UTF-8') ?></small></div>
                    <?php if ($med['type'] === 'Rx'): ?>
                        <button class="lc-add-cart-btn" onclick="event.stopPropagation(); window.lcApp.setView('prescription')">📋 Cần gửi đơn thuốc</button>
                    <?php else: ?>
                        <button class="lc-add-cart-btn" onclick="event.stopPropagation(); window.lcApp.addToCart(<?= (int)$med['id'] ?>)">＋ Thêm vào giỏ</button>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ================= MÀN HÌNH 2: TẢI ĐƠN THUỐC (CAMERA VÀ TỆP) ================= -->
        <section id="view-prescription" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div class="lc-section-title">Số hóa & Tải lên đơn thuốc y tế</div>
                <div style="font-size:12px;color:var(--lc-text-muted);">
                    Bảo mật chuẩn y tế HIPAA · Mã hóa E2EE AES-256-GCM
                </div>
            </div>

            <div class="lc-upload-layout">
                <!-- Bên trái: tải tệp lên hoặc chụp ảnh -->
                <div>
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:12px;">1. Chọn ảnh từ máy hoặc chụp trực tiếp</h3>
                    <div class="lc-upload-zone" id="uploadZone">
                        <div id="uploadPlaceholder">
                            <div class="lc-upload-icon">📷</div>
                            <strong style="font-size:15px;color:var(--lc-blue);margin-bottom:6px;">Tải lên ảnh chụp đơn thuốc</strong>
                            <p style="font-size:13px;color:var(--lc-text-muted);margin-bottom:16px;">Kéo thả ảnh hoặc tài liệu PDF vào đây (Tối đa 10MB)</p>
                            <input type="file" id="prescriptionFileInput" accept="image/*,application/pdf" style="display:none;" onchange="handleFileSelect(event)">
                            <button type="button" class="lc-btn-primary" onclick="document.getElementById('prescriptionFileInput').click()">
                                📁 Chọn tệp từ máy
                            </button>
                        </div>

                        <!-- Vùng hiển thị hình ảnh trực tiếp từ camera -->
                        <video id="cameraVideo" class="lc-camera-preview" autoplay playsinline style="display:none;"></video>
                        <canvas id="photoCanvas" style="display:none;"></canvas>
                        <img id="capturedPhotoPreview" class="lc-camera-preview" style="display:none;" alt="Ảnh đơn thuốc">

                        <div style="margin-top:14px;display:flex;gap:10px;">
                            <button type="button" class="lc-btn-outline" id="startCameraBtn" style="color:var(--lc-blue);border-color:var(--lc-blue);">
                                📷 Chụp trực tiếp từ Camera
                            </button>
                            <button type="button" class="lc-btn-primary" id="capturePhotoBtn" style="display:none;">
                                📸 Bấm chụp ngay
                            </button>
                        </div>
                    </div>

                    <!-- Nhãn bảo mật mã hóa đầu cuối -->
                    <div id="encryptionStatusBadge" class="lc-e2ee-badge">
                        <span>🛡️</span>
                        <div>
                            <strong>Bảo mật y tế toàn diện:</strong> Dữ liệu và hình ảnh đơn thuốc được mã hóa bảo mật bằng khóa AES-256-GCM trước khi lưu trữ trên Cloud Vault.
                        </div>
                    </div>
                </div>

                <!-- Bên phải: biểu mẫu thông tin người bệnh -->
                <div>
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:12px;">2. Thông tin bệnh nhân & Dặn dò</h3>
                    <form id="prescriptionUploadForm" style="display:flex;flex-direction:column;gap:16px;">
                        <div>
                            <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Họ và tên người bệnh:</label>
                            <input type="text" id="patientName" required placeholder="Ví dụ: Nguyễn Thị Mai" style="width:100%;padding:10px 14px;border:1px solid var(--lc-border);border-radius:8px;font-size:14px;outline:none;">
                        </div>
                        <div>
                            <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Số điện thoại nhận tư vấn (Bắt buộc):</label>
                            <input type="tel" id="patientPhone" required placeholder="Ví dụ: 0901 234 567" style="width:100%;padding:10px 14px;border:1px solid var(--lc-border);border-radius:8px;font-size:14px;outline:none;">
                        </div>
                        <div>
                            <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Ghi chú triệu chứng lâm sàng / Lời dặn của bác sĩ:</label>
                            <textarea id="patientNote" rows="4" placeholder="Ví dụ: Bác sĩ dặn uống sau khi ăn no, có tiền sử dị ứng thuốc Penicillin..." style="width:100%;padding:10px 14px;border:1px solid var(--lc-border);border-radius:8px;font-size:14px;outline:none;font-family:inherit;"></textarea>
                        </div>

                        <div style="display:flex;align-items:center;justify-content:center;padding:12px;border:1px solid var(--lc-border);border-radius:12px;background:#f8fafc;">
                            <div style="text-align:center;">
                                <img src="img/zalo-tuvan-qr.png"
                                     alt="QR Zalo tư vấn dược sĩ"
                                     width="220" height="220"
                                     style="display:block;margin:0 auto 10px;border-radius:14px;background:#fff;padding:8px;border:1px solid #e2e8f0;box-shadow:0 8px 22px rgba(15,23,42,0.08);">
                                <div style="font-size:12px;font-weight:800;color:var(--lc-blue-dark);margin-bottom:4px;">Quét mã để kết bạn Zalo tư vấn</div>
                                <div style="font-size:12px;color:var(--lc-text-muted);line-height:1.5;">Dược sĩ sẽ hỗ trợ bạn trực tiếp qua Zalo.</div>
                            </div>
                        </div>

                        <button type="submit" class="lc-btn-primary" style="padding:14px;font-size:15px;justify-content:center;margin-top:8px;">
                            🚀 Gửi đơn thuốc bảo mật & Nhận tư vấn 5 phút
                        </button>
                    </form>
                </div>
            </div>

            <!-- Danh sách theo dõi đơn thuốc -->
            <div class="lc-section-header" style="margin-top:32px;">
                <div class="lc-section-title">Lịch sử đơn thuốc đã gửi</div>
            </div>
            <div id="customerPrescriptionList"></div>
        </section>

        <!-- ================= MÀN HÌNH 3: LỊCH NHẮC UỐNG THUỐC ================= -->
        <section id="view-reminder" class="lc-view-section" style="display:none;">
            <!-- Biểu ngữ theo dõi việc tuân thủ lịch uống thuốc -->
            <div class="lc-adherence-card">
                <div>
                    <h2 style="font-size:22px;font-weight:800;margin-bottom:6px;">Tiến độ tuân thủ uống thuốc hôm nay</h2>
                    <p style="font-size:14px;opacity:0.9;">Duy trì đúng giờ giúp thuốc phát huy tối đa hiệu quả điều trị.</p>
                </div>
                <div class="lc-adherence-bar-wrap">
                    <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;">
                        <span>Tỷ lệ hoàn thành</span>
                        <span id="adherencePercent">75%</span>
                    </div>
                    <div class="lc-adherence-bar">
                        <div id="adherenceProgressBar" class="lc-adherence-fill" style="width: 75%;"></div>
                    </div>
                </div>
                <button class="lc-btn-primary" style="background:#fff;color:var(--lc-blue-dark);" onclick="openAddReminderModal()">
                    ＋ Thêm giờ uống
                </button>
            </div>

            <!-- Lịch nhắc uống thuốc buổi sáng, trưa và tối -->
            <div class="lc-reminder-grid">
                <!-- Buổi sáng -->
                <div class="lc-reminder-col lc-col-morning">
                    <div class="lc-col-header">
                        <h3>☀️ Buổi Sáng</h3>
                        <span class="lc-col-time">07:00 - 08:30</span>
                    </div>
                    <div id="remindersMorning"></div>
                </div>

                <!-- Buổi trưa -->
                <div class="lc-reminder-col lc-col-noon">
                    <div class="lc-col-header">
                        <h3>🌤️ Buổi Trưa</h3>
                        <span class="lc-col-time">11:30 - 13:00</span>
                    </div>
                    <div id="remindersNoon"></div>
                </div>

                <!-- Buổi tối -->
                <div class="lc-reminder-col lc-col-evening">
                    <div class="lc-col-header">
                        <h3>🌙 Buổi Tối</h3>
                        <span class="lc-col-time">18:30 - 20:30</span>
                    </div>
                    <div id="remindersEvening"></div>
                </div>
            </div>
        </section>

        <!-- ================= MÀN HÌNH 5: QUẢN LÝ ĐƠN HÀNG ================= -->
        <section id="view-orders" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div class="lc-section-title">🛍️ Quản lý Đơn hàng & Lịch sử mua sắm</div>
                <div style="display:flex;gap:8px;">
                    <button class="lc-btn-sm lc-btn-success" onclick="window.lcApp.setView('cart-view')">＋ Tạo đơn hàng mới</button>
                </div>
            </div>

            <div id="ordersListContainer"></div>
        </section>

        <!-- ================= MÀN HÌNH 6: GIỎ HÀNG VÀ THANH TOÁN ================= -->
        <section id="view-cart-view" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div class="lc-section-title">🛒 Giỏ hàng & Thanh toán trực tuyến</div>
                <button class="lc-btn-outline" style="font-size:12px;padding:6px 14px;" onclick="window.lcApp.setView('home')">← Tiếp tục xem thuốc</button>
            </div>

            <div class="lc-cart-container">
                <!-- Bên trái: danh sách sản phẩm trong giỏ -->
                <div class="lc-cart-box">
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:16px;">Sản phẩm trong giỏ</h3>
                    <div id="cartItemsList"></div>
                </div>

                <!-- Bên phải: tổng kết và thanh toán -->
                <div class="lc-cart-box" style="height:fit-content;">
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:16px;">Tóm tắt đơn hàng</h3>
                    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:10px;">
                        <span style="color:#64748b;">Tạm tính:</span>
                        <strong id="cartPageSubtotal">0 ₫</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:10px;">
                        <span style="color:#64748b;">Phí vận chuyển:</span>
                        <strong id="cartPageShipping" style="color:#16a34a;">Miễn phí</strong>
                    </div>
                    <div style="border-top:1px solid var(--lc-border);padding-top:12px;margin-top:12px;display:flex;justify-content:space-between;font-size:18px;font-weight:800;color:var(--lc-blue);">
                        <span>Tổng thanh toán:</span>
                        <span id="cartPageTotal">0 ₫</span>
                    </div>

                    <div style="margin-top:20px;">
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:6px;">Địa chỉ nhận thuốc:</label>
                        <input type="text" id="checkoutAddress" value="Nhận tại quầy hoặc giao hỏa tốc 2 giờ" style="width:100%;padding:10px;border:1px solid var(--lc-border);border-radius:8px;font-size:13px;margin-bottom:16px;">
                    </div>

                    <div style="margin-bottom:18px;">
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:8px;">Phương thức thanh toán:</label>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;cursor:pointer;background:#fff;font-size:13px;">
                                <input type="radio" name="cartPaymentMethod" value="CASH" checked style="accent-color:var(--lc-blue);">
                                <div>
                                    <strong style="color:#0f172a;">💵 Thanh toán bằng tiền mặt</strong>
                                    <div style="font-size:11px;color:#64748b;">Thanh toán khi nhận hàng (COD) hoặc trực tiếp tại quầy thuốc</div>
                                </div>
                            </label>
                            <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;cursor:pointer;background:#fff;font-size:13px;">
                                <input type="radio" name="cartPaymentMethod" value="VIETQR" style="accent-color:var(--lc-blue);">
                                <div>
                                    <strong style="color:#0f172a;">📱 Quét mã VietQR / Chuyển khoản ngân hàng</strong>
                                    <div style="font-size:11px;color:#64748b;">Mã QR chuyển khoản MB Bank 24/7 (Miễn phí)</div>
                                </div>
                            </label>
                            <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;cursor:pointer;background:#fff;font-size:13px;">
                                <input type="radio" name="cartPaymentMethod" value="VNPAY" style="accent-color:var(--lc-blue);">
                                <div>
                                    <strong style="color:#0f172a;">🏦 Cổng thanh toán VNPay Sandbox</strong>
                                    <div style="font-size:11px;color:#64748b;">Thẻ ATM nội địa, QR Pay, Thẻ quốc tế Visa/Master</div>
                                </div>
                            </label>
                            <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;cursor:pointer;background:#fff;font-size:13px;">
                                <input type="radio" name="cartPaymentMethod" value="MOMO" style="accent-color:var(--lc-blue);">
                                <div>
                                    <strong style="color:#0f172a;">👛 Ví điện tử MoMo</strong>
                                    <div style="font-size:11px;color:#64748b;">Thanh toán qua ví điện tử MoMo an toàn</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <button class="lc-btn-primary" style="width:100%;justify-content:center;padding:12px;" onclick="window.lcApp.checkoutCart()">
                        ✓ Tiến hành thanh toán
                    </button>
                </div>
            </div>
        </section>

        <!-- ================= MÀN HÌNH 7: CẨM NANG Y KHOA ================= -->
        <section id="view-wiki" class="lc-view-section" style="display:none;">
            <div class="lc-hero-banner" style="padding:24px 32px;margin-bottom:20px;">
                <div>
                    <h2>GÓC SỨC KHỎE & HƯỚNG DẪN SỬ DỤNG THUỐC</h2>
                    <p style="margin-bottom:0;">Thông tin y khoa chính thống được biên soạn và kiểm duyệt bởi đội ngũ Dược sĩ Tiệm thuốc Thanh Đồng.</p>
                </div>
            </div>

            <div class="lc-wiki-grid" id="wikiArticlesContainer"></div>
        </section>

        <!-- ================= MÀN HÌNH 8: BÁN HÀNG TẠI QUẦY VÀ THẨM ĐỊNH ĐƠN ================= -->
        <section id="view-pharmacist-pos" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div class="lc-section-title">Quầy bán lẻ POS & Thẩm định đơn thuốc trực tuyến</div>
                <span style="font-size:12px;background:#e0f2fe;color:#0369a1;padding:4px 10px;border-radius:999px;font-weight:700;">
                    Dược sĩ: DS. Nguyễn Minh Long · Quầy #01
                </span>
            </div>

            <div class="lc-pos-layout">
                <div>
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:12px;">Đơn thuốc khách hàng đang chờ duyệt</h3>
                    <div id="pharmacistQueueList"></div>

                    <div style="margin-top:24px;background:#fff;padding:20px;border-radius:12px;border:1px solid var(--lc-border);">
                        <h3 style="font-size:16px;font-weight:700;margin-bottom:12px;">Quét mã vạch bán lẻ POS (Phím tắt F3)</h3>
                        <div style="display:flex;gap:10px;">
                            <input type="text" placeholder="Quét mã vạch hoặc nhập barcode..." style="flex:1;padding:10px 14px;border:1px solid var(--lc-border);border-radius:8px;font-size:14px;">
                            <button class="lc-btn-primary">Quét mã</button>
                        </div>
                    </div>
                </div>

                <div class="lc-cart-panel">
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:16px;">Hóa đơn bán hàng #POS-2026</h3>
                    <div style="border-bottom:1px solid var(--lc-border);padding-bottom:12px;margin-bottom:12px;">
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
                            <span>Paracetamol 500mg x 20</span>
                            <strong>50.000 ₫</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px;">
                            <span>Vitamin C 1000mg x 1</span>
                            <strong>45.000 ₫</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:13px;">
                            <span>Nước muối sinh lý x 2</span>
                            <strong>24.000 ₫</strong>
                        </div>
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:18px;font-weight:800;color:var(--lc-blue);margin-bottom:20px;">
                        <span>Tổng tiền:</span>
                        <span>119.000 ₫</span>
                    </div>

                    <h4 style="font-size:13px;font-weight:700;margin-bottom:10px;">Chọn cổng thanh toán đa kênh:</h4>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px;">
                        <button class="lc-btn-outline" style="color:var(--lc-blue);border-color:var(--lc-blue);font-size:12px;padding:8px;" onclick="window.lcApp.openPaymentModal('VNPay', 119000)">
                            🏦 VNPay (HMAC-512)
                        </button>
                        <button class="lc-btn-outline" style="color:#a50064;border-color:#a50064;font-size:12px;padding:8px;" onclick="window.lcApp.openPaymentModal('MoMo', 119000)">
                            👛 Ví MoMo
                        </button>
                        <button class="lc-btn-outline" style="color:#059669;border-color:#059669;font-size:12px;padding:8px;" onclick="window.lcApp.openPaymentModal('VietQR', 119000)">
                            📱 VietQR Napas
                        </button>
                        <button class="lc-btn-primary" style="font-size:12px;padding:8px;" onclick="window.lcApp.openPaymentModal('CASH', 119000)">
                            💵 Tiền mặt
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= MÀN HÌNH 9: QUẢN LÝ KHO THEO NGUYÊN TẮC FEFO ================= -->
        <section id="view-warehouse-fefo" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div class="lc-section-title">Quản lý kho dược phẩm theo nguyên tắc FEFO</div>
                <button class="lc-btn-primary" onclick="alert('Mở form nhập lô thuốc mới')">＋ Nhập kho lô thuốc</button>
            </div>

            <div style="background:#fff;border-radius:12px;border:1px solid var(--lc-border);overflow:hidden;box-shadow:var(--shadow-sm);">
                <div style="background:#eff6ff;padding:12px 18px;font-size:13px;color:#1e40af;font-weight:600;display:flex;align-items:center;gap:8px;">
                    <span>ℹ</span> Nguyên tắc FEFO (First Expired, First Out) tự động ưu tiên xuất các lô có hạn dùng gần nhất để hạn chế tối đa thuốc quá hạn hủy bỏ.
                </div>
                <table style="width:100%;border-collapse:collapse;font-size:13px;text-align:left;">
                    <thead style="background:#f8fafc;border-bottom:1px solid var(--lc-border);color:var(--lc-text-muted);">
                        <tr>
                            <th style="padding:14px;">TÊN THUỐC</th>
                            <th style="padding:14px;">MÃ LÔ HÀNG</th>
                            <th style="padding:14px;">HẠN SỬ DỤNG</th>
                            <th style="padding:14px;">TỒN KHO</th>
                            <th style="padding:14px;">TRẠNG THÁI FEFO</th>
                            <th style="padding:14px;">THAO TÁC</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dbInventory)): ?>
                        <tr><td colspan="6" style="padding:14px;text-align:center;color:#64748b;">Chưa có lô thuốc nào trong kho.</td></tr>
                        <?php else: ?>
                        <?php foreach ($dbInventory as $inv): ?>
                        <tr style="border-bottom:1px solid var(--lc-border);">
                            <td style="padding:14px;"><strong><?= htmlspecialchars($inv['medicine_name'], ENT_QUOTES, 'UTF-8') ?></strong><br><small style="color:#64748b;"><?= htmlspecialchars($inv['dosage_form'] ?? '', ENT_QUOTES, 'UTF-8') ?></small></td>
                            <td style="padding:14px;font-family:monospace;font-weight:700;"><?= htmlspecialchars($inv['batch_number'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:14px;font-weight:700;<?= ($inv['days_left'] <= 90) ? 'color:#dc2626;' : '' ?>">
                                <?= date('d/m/Y', strtotime($inv['expiry_date'])) ?>
                                <?php if ($inv['days_left'] < 0): ?>
                                    <span style="color:#dc2626;">(Đã hết hạn)</span>
                                <?php elseif ($inv['days_left'] <= 90): ?>
                                    <span style="color:#dc2626;">(Còn <?= (int)$inv['days_left'] ?> ngày)</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:14px;font-weight:700;"><?= (int)$inv['quantity'] ?> <?= htmlspecialchars($inv['unit'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="padding:14px;">
                                <?php if ($inv['days_left'] < 0): ?>
                                    <span style="background:#fee2e2;color:#dc2626;padding:3px 8px;border-radius:4px;font-weight:700;font-size:11px;">Quá hạn (Cần hủy)</span>
                                <?php elseif ($inv['days_left'] <= 90): ?>
                                    <span style="background:#fee2e2;color:#dc2626;padding:3px 8px;border-radius:4px;font-weight:700;font-size:11px;">Ưu tiên xuất trước (Cận date)</span>
                                <?php elseif ($inv['quantity'] <= $inv['min_threshold']): ?>
                                    <span style="background:#fef3c7;color:#d97706;padding:3px 8px;border-radius:4px;font-weight:700;font-size:11px;">Tồn dưới định mức</span>
                                <?php else: ?>
                                    <span style="background:#dcfce7;color:#16a34a;padding:3px 8px;border-radius:4px;font-weight:700;font-size:11px;">Bình thường</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:14px;"><button class="lc-btn-outline" style="padding:4px 8px;font-size:11px;" onclick="alert('Lô: <?= htmlspecialchars($inv['batch_number'], ENT_QUOTES, 'UTF-8') ?> · Vị trí: <?= htmlspecialchars($inv['location'], ENT_QUOTES, 'UTF-8') ?>')">Vị trí</button></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ================= MÀN HÌNH 10: BẢNG QUẢN TRỊ VIÊN ================= -->
        <section id="view-admin" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div>
                    <div class="lc-section-title">👑 Bảng điều khiển Quản trị Hệ thống (Admin Control Panel)</div>
                    <div style="font-size:12px;color:var(--lc-text-muted);">Quản lý tổng thể: Doanh số, Danh mục thuốc, Người dùng & Nhật ký bảo mật</div>
                </div>
                <div>
                    <button class="lc-btn-primary" onclick="window.lcApp.openAddMedicineModal()">＋ Thêm thuốc mới</button>
                </div>
            </div>

            <!-- Các thẻ điều hướng phụ trong trang quản trị -->
            <div class="lc-subnav">
                <button class="lc-subtab active" data-admintab="kpi" onclick="window.lcApp.switchAdminTab('kpi')">📊 Báo cáo & Doanh số</button>
                <button class="lc-subtab" data-admintab="medicines" onclick="window.lcApp.switchAdminTab('medicines')">💊 Danh mục thuốc (CRUD)</button>
                <button class="lc-subtab" data-admintab="users" onclick="window.lcApp.switchAdminTab('users')">👥 Người dùng & Phân quyền (RBAC)</button>
                <button class="lc-subtab" data-admintab="warehouses" onclick="window.lcApp.switchAdminTab('warehouses')">🏬 Kho & Dược sĩ phụ trách</button>
                <button class="lc-subtab" data-admintab="logs" onclick="window.lcApp.switchAdminTab('logs')">🛡️ Nhật ký Bảo mật & Mã hóa E2EE</button>
            </div>

            <!-- Thẻ 1: các chỉ số hoạt động -->
            <div id="admin-panel-kpi" class="lc-admin-subpanel">
                <div class="lc-kpi-grid">
                    <div class="lc-kpi-card">
                        <div class="lc-kpi-icon lc-kpi-blue">💰</div>
                        <div>
                            <div class="lc-kpi-title">Doanh thu hôm nay</div>
                            <div class="lc-kpi-value" id="adminKpiRevenue"><?= number_format($todayRev, 0, ',', '.') ?> ₫</div>
                            <div class="lc-kpi-trend lc-trend-up">↗ Cập nhật từ MySQL</div>
                        </div>
                    </div>
                    <div class="lc-kpi-card">
                        <div class="lc-kpi-icon lc-kpi-green">🛍️</div>
                        <div>
                            <div class="lc-kpi-title">Tổng đơn hàng</div>
                            <div class="lc-kpi-value" id="adminKpiOrders"><?= $totalOrderCount ?></div>
                            <div class="lc-kpi-trend lc-trend-up">↗ Đơn hàng hệ thống</div>
                        </div>
                    </div>
                    <div class="lc-kpi-card">
                        <div class="lc-kpi-icon lc-kpi-yellow">💊</div>
                        <div>
                            <div class="lc-kpi-title">Mặt hàng kinh doanh</div>
                            <div class="lc-kpi-value" id="adminKpiMeds"><?= $totalMedsCount ?></div>
                            <div class="lc-kpi-trend">Đang lưu kho FEFO</div>
                        </div>
                    </div>
                    <div class="lc-kpi-card">
                        <div class="lc-kpi-icon lc-kpi-purple">👥</div>
                        <div>
                            <div class="lc-kpi-title">Tài khoản nhân sự</div>
                            <div class="lc-kpi-value" id="adminKpiUsers"><?= $totalUsersCount ?></div>
                            <div class="lc-kpi-trend">Phân quyền 4 nhóm</div>
                        </div>
                    </div>
                </div>

                <div style="background:#fff;border:1px solid var(--lc-border);border-radius:12px;padding:24px;margin-bottom:20px;">
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:12px;">Biểu đồ tăng trưởng doanh số 7 ngày qua</h3>
                    <div style="height:160px;display:flex;align-items:flex-end;gap:20px;padding-top:20px;border-bottom:1px solid #cbd5e1;">
                        <div style="flex:1;text-align:center;"><div style="height:70px;background:#93c5fd;border-radius:6px 6px 0 0;"></div><small>T2</small></div>
                        <div style="flex:1;text-align:center;"><div style="height:90px;background:#93c5fd;border-radius:6px 6px 0 0;"></div><small>T3</small></div>
                        <div style="flex:1;text-align:center;"><div style="height:65px;background:#93c5fd;border-radius:6px 6px 0 0;"></div><small>T4</small></div>
                        <div style="flex:1;text-align:center;"><div style="height:110px;background:#93c5fd;border-radius:6px 6px 0 0;"></div><small>T5</small></div>
                        <div style="flex:1;text-align:center;"><div style="height:130px;background:#93c5fd;border-radius:6px 6px 0 0;"></div><small>T6</small></div>
                        <div style="flex:1;text-align:center;"><div style="height:150px;background:#3b82f6;border-radius:6px 6px 0 0;"></div><small>T7</small></div>
                        <div style="flex:1;text-align:center;"><div style="height:160px;background:#1d4ed8;border-radius:6px 6px 0 0;"></div><small>CN</small></div>
                    </div>
                </div>
            </div>

            <!-- Thẻ 2: quản lý thông tin thuốc -->
            <div id="admin-panel-medicines" class="lc-admin-subpanel" style="display:none;">
                <table class="lc-data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>TÊN THUỐC & HOẠT CHẤT</th>
                            <th>LOẠI</th>
                            <th>GIÁ NIÊM YẾT</th>
                            <th>TỒN KHO (LÔ)</th>
                            <th>HẠN DÙNG (FEFO)</th>
                            <th>TRẠNG THÁI</th>
                            <th>THAO TÁC</th>
                        </tr>
                    </thead>
                    <tbody id="adminMedicineTableBody"></tbody>
                </table>
            </div>

            <!-- Thẻ 3: người dùng và phân quyền theo vai trò -->
            <div id="admin-panel-users" class="lc-admin-subpanel" style="display:none;">
                <p style="margin:0 0 16px;">
                    <a class="lc-btn-primary" href="pharma-frontend/public/admin/staff.php">
                        ＋ Tạo tài khoản nhân viên bán hàng
                    </a>
                </p>
                <table class="lc-data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>HỌ VÀ TÊN</th>
                            <th>SỐ ĐIỆN THOẠI</th>
                            <th>EMAIL</th>
                            <th>PHÂN QUYỀN</th>
                            <th>NGÀY TẠO</th>
                            <th>TRẠNG THÁI</th>
                            <th>HÀNH ĐỘNG</th>
                        </tr>
                    </thead>
                    <tbody id="adminUserTableBody"></tbody>
                </table>
            </div>

            <div id="admin-panel-warehouses" class="lc-admin-subpanel" style="display:none;">
                <div class="lc-warehouse-admin-intro">
                    <strong>Gán dược sĩ quản lý kho</strong>
                    <span>Chỉ tài khoản Dược sĩ đã đăng ký và được quản trị viên duyệt mới có thể phụ trách kho.</span>
                </div>
                <form id="createWarehouseForm" class="lc-warehouse-create-form">
                    <input name="name" type="text" maxlength="150" placeholder="Tên kho hàng" required>
                    <input name="address" type="text" placeholder="Địa chỉ kho" required>
                    <label>Nhắc hạn trước <input name="minimumExpiryAlertDays" type="number" min="1" value="90" required> ngày</label>
                    <button class="lc-btn-primary" type="submit">＋ Tạo kho</button>
                </form>
                <div id="adminWarehouseList" class="lc-warehouse-admin-list"></div>
            </div>

            <!-- Thẻ 4: bảo mật và nhật ký hoạt động -->
            <div id="admin-panel-logs" class="lc-admin-subpanel" style="display:none;">
                <div style="background:#eff6ff;padding:12px 16px;border-radius:8px;font-size:12px;color:#1e40af;margin-bottom:14px;">
                    🛡️ <strong>Hệ thống An toàn thông tin:</strong> Tự động ghi nhận mọi sự kiện mã hóa AES-256-GCM, đối soát thanh toán và phê duyệt đơn thuốc theo chuẩn HIPAA.
                </div>
                <table class="lc-data-table">
                    <thead>
                        <tr>
                            <th>THỜI GIAN</th>
                            <th>LOẠI SỰ KIỆN</th>
                            <th>NGƯỜI THỰC HIỆN</th>
                            <th>CHI TIẾT NGHIỆP VỤ</th>
                        </tr>
                    </thead>
                    <tbody id="adminLogTableBody"></tbody>
                </table>
            </div>
        </section>

        <section id="view-warehouse-manager" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div>
                    <div class="lc-section-title">🏬 Kho được phân công</div>
                    <div id="managedWarehouseName" style="font-size:12px;color:var(--lc-text-muted);">Đang tải thông tin kho...</div>
                </div>
                <button class="lc-btn-outline" onclick="window.lcApp.refreshManagedWarehouse()">↻ Làm mới</button>
            </div>
            <div id="warehouseAlertList" class="lc-warehouse-alerts"></div>
            <div class="lc-warehouse-admin-intro">
                <strong>Phiếu chờ duyệt</strong>
                <span>Duyệt nhập kho, xuất kho hoặc hủy lô hết hạn. Tồn kho chỉ thay đổi sau khi phê duyệt.</span>
            </div>
            <div id="warehouseApprovalList" class="lc-warehouse-approval-list"></div>
            <div class="lc-warehouse-admin-intro">
                <strong>Tồn kho theo lô — FEFO</strong>
                <span>Các lô sắp hết hạn và mặt hàng dưới ngưỡng tối thiểu được cảnh báo tự động.</span>
            </div>
            <div class="lc-table-wrap">
                <table class="lc-data-table">
                    <thead><tr><th>THUỐC</th><th>MÃ LÔ</th><th>HẠN DÙNG</th><th>TỒN</th><th>NGƯỠNG TỐI THIỂU</th></tr></thead>
                    <tbody id="managedWarehouseInventory"></tbody>
                </table>
            </div>
        </section>

    </main>

    <!-- 5. Hộp thoại chi tiết sản phẩm -->
    <div class="lc-modal-backdrop" id="productDetailModal">
        <div class="lc-product-detail-modal">
            <button class="lc-modal-close lc-product-detail-close" onclick="window.lcApp.closeModal('productDetailModal')" aria-label="Đóng">×</button>
            <div id="productDetailBody"></div>
        </div>
    </div>

    <!-- 6. Hộp thoại thêm thuốc dành cho quản trị viên -->
    <div class="lc-modal-backdrop" id="addMedicineModal">
        <div class="lc-modal">
            <div class="lc-modal-header">
                <h3 style="font-size:18px;font-weight:800;color:var(--lc-blue);">Thêm thuốc mới vào danh mục</h3>
                <button class="lc-modal-close" onclick="window.lcApp.closeModal('addMedicineModal')">×</button>
            </div>
            <form onsubmit="window.lcApp.saveNewMedicine(event)" style="display:flex;flex-direction:column;gap:12px;">
                <div>
                    <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Tên thuốc thương mại:</label>
                    <input type="text" id="newMedName" required placeholder="Ví dụ: Berberin 100mg" style="width:100%;padding:8px 12px;border:1px solid var(--lc-border);border-radius:6px;font-size:13px;">
                </div>
                <div>
                    <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Hoạt chất chính:</label>
                    <input type="text" id="newMedIngredient" required placeholder="Ví dụ: Berberin clorid" style="width:100%;padding:8px 12px;border:1px solid var(--lc-border);border-radius:6px;font-size:13px;">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div>
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Giá bán lẻ (VNĐ):</label>
                        <input type="number" id="newMedPrice" required placeholder="Ví dụ: 15000" style="width:100%;padding:8px 12px;border:1px solid var(--lc-border);border-radius:6px;font-size:13px;">
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Đơn vị tính:</label>
                        <input type="text" id="newMedUnit" required placeholder="viên / hộp / chai" style="width:100%;padding:8px 12px;border:1px solid var(--lc-border);border-radius:6px;font-size:13px;">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div>
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Phân loại đơn thuốc:</label>
                        <select id="newMedType" style="width:100%;padding:8px 12px;border:1px solid var(--lc-border);border-radius:6px;font-size:13px;">
                            <option value="OTC">Không kê đơn (OTC)</option>
                            <option value="Rx">Thuốc kê đơn (Rx)</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Số lượng nhập kho:</label>
                        <input type="number" id="newMedStock" required placeholder="100" style="width:100%;padding:8px 12px;border:1px solid var(--lc-border);border-radius:6px;font-size:13px;">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div>
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Mã lô sản xuất:</label>
                        <input type="text" id="newMedBatch" required placeholder="BER-2511-A" style="width:100%;padding:8px 12px;border:1px solid var(--lc-border);border-radius:6px;font-size:13px;">
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:700;display:block;margin-bottom:4px;">Hạn sử dụng (FEFO):</label>
                        <input type="text" id="newMedExpiry" required placeholder="30/11/2027" style="width:100%;padding:8px 12px;border:1px solid var(--lc-border);border-radius:6px;font-size:13px;">
                    </div>
                </div>
                <button type="submit" class="lc-btn-primary" style="justify-content:center;padding:12px;margin-top:6px;">
                    Lưu thuốc vào danh mục
                </button>
            </form>
        </div>
    </div>

    <!-- 6. Hộp thoại thanh toán qua nhiều kênh -->
    <div class="lc-modal-backdrop" id="paymentModal">
        <div class="lc-modal">
            <div class="lc-modal-header">
                <h3 id="paymentModalTitle" style="font-size:18px;font-weight:800;color:var(--lc-blue);">Cổng thanh toán</h3>
                <button class="lc-modal-close" onclick="window.lcApp.closeModal('paymentModal')">×</button>
            </div>
            <div id="paymentModalBody"></div>
        </div>
    </div>

    <!-- 7. Hộp thoại đăng nhập bằng email và mật khẩu -->
    <div class="lc-modal-backdrop" id="loginModal">
        <div class="lc-modal">
            <div class="lc-modal-header">
                <h3 style="font-size:18px;font-weight:800;color:var(--lc-blue);">Đăng nhập</h3>
                <button class="lc-modal-close" onclick="window.lcApp.closeModal('loginModal')">×</button>
            </div>
            <form id="loginForm" class="lc-register-form">
                <label>Email
                    <input id="loginEmail" name="email" type="email" maxlength="254" required autocomplete="username">
                </label>
                <label>Mật khẩu
                    <span class="lc-password-input"><input id="loginPassword" name="password" type="password" maxlength="72" required autocomplete="current-password"><button type="button" data-toggle-password="loginPassword">Hiện</button></span>
                </label>
                <div id="loginMessage" class="lc-form-message error" role="alert" aria-live="polite"></div>
                <button type="submit" class="lc-btn-primary" style="width:100%;justify-content:center;">Đăng nhập</button>
                <button type="button" class="lc-btn-outline" style="width:100%;justify-content:center;margin-top:10px;" onclick="window.lcApp.closeModal('loginModal'); window.lcApp.openRegisterModal();">
                    Chưa có tài khoản? Đăng ký
                </button>
            </form>
        </div>
    </div>

    <div class="lc-modal-backdrop" id="registerModal">
        <div class="lc-modal">
            <div class="lc-modal-header">
                <h3 style="font-size:18px;font-weight:800;color:var(--lc-blue);">Đăng ký tài khoản</h3>
                <button class="lc-modal-close" onclick="window.lcApp.closeModal('registerModal')">×</button>
            </div>
            <form id="registerForm" class="lc-register-form">
                <label>Họ và tên<input id="registerFullName" name="fullName" type="text" maxlength="150" required autocomplete="name"></label>
                <label>Email<input id="registerEmail" name="email" type="email" maxlength="254" required autocomplete="email"></label>
                <label>Số điện thoại<input id="registerPhone" name="phone" type="tel" inputmode="numeric" maxlength="14" placeholder="0912345678" required autocomplete="tel"></label>
                <label>Mật khẩu
                    <span class="lc-password-input"><input id="registerPassword" name="password" type="password" minlength="6" maxlength="72" required autocomplete="new-password"><button type="button" data-toggle-password="registerPassword">Hiện</button></span>
                </label>
                <label>Xác nhận mật khẩu
                    <span class="lc-password-input"><input id="registerConfirmPassword" name="confirmPassword" type="password" minlength="6" maxlength="72" required autocomplete="new-password"><button type="button" data-toggle-password="registerConfirmPassword">Hiện</button></span>
                </label>
                <p class="lc-register-note">Tài khoản đăng ký công khai được cấp quyền Khách hàng. Tài khoản nhân viên do Admin tạo.</p>
                <div id="registerMessage" class="lc-form-message" role="status" aria-live="polite"></div>
                <button type="submit" class="lc-btn-primary" style="width:100%;justify-content:center;">Tạo tài khoản</button>
            </form>
        </div>
    </div>

    <!-- 8. Hộp thoại thêm lịch nhắc uống thuốc -->
    <div class="lc-modal-backdrop" id="addReminderModal">
        <div class="lc-modal">
            <div class="lc-modal-header">
                <h3 style="font-size:18px;font-weight:800;color:var(--lc-blue);">Thêm thuốc vào lịch nhắc</h3>
                <button class="lc-modal-close" onclick="window.lcApp.closeModal('addReminderModal')">×</button>
            </div>
            <form onsubmit="handleCreateReminder(event)" style="display:flex;flex-direction:column;gap:14px;">
                <div>
                    <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Tên thuốc:</label>
                    <input type="text" id="remMedName" required placeholder="Ví dụ: Panadol Extra" style="width:100%;padding:10px 14px;border:1px solid var(--lc-border);border-radius:8px;font-size:14px;">
                </div>
                <div>
                    <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Buổi uống:</label>
                    <select id="remSession" style="width:100%;padding:10px 14px;border:1px solid var(--lc-border);border-radius:8px;font-size:14px;">
                        <option value="MORNING">☀️ Buổi Sáng (07:00 - 08:30)</option>
                        <option value="NOON">🌤️ Buổi Trưa (11:30 - 13:00)</option>
                        <option value="EVENING">🌙 Buổi Tối (18:30 - 20:30)</option>
                    </select>
                </div>
                <div>
                    <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Liều lượng & Hướng dẫn:</label>
                    <input type="text" id="remDose" required placeholder="Ví dụ: 1 viên · Uống sau ăn no" style="width:100%;padding:10px 14px;border:1px solid var(--lc-border);border-radius:8px;font-size:14px;">
                </div>
                <div>
                    <label style="font-size:13px;font-weight:700;display:block;margin-bottom:6px;">Giờ nhắc cụ thể:</label>
                    <input type="time" id="remTime" value="08:00" style="width:100%;padding:10px 14px;border:1px solid var(--lc-border);border-radius:8px;font-size:14px;">
                </div>
                <button type="submit" class="lc-btn-primary" style="justify-content:center;padding:12px;">
                    Lưu lịch nhắc uống thuốc
                </button>
            </form>
        </div>
    </div>

    <!-- Vùng hiển thị thông báo nhanh -->
    <div class="lc-toast" id="lcToast"></div>

    <!-- 9. Chân trang thương hiệu Thanh Đồng -->
    <footer class="lc-footer">
        <div class="lc-footer-inner">
            <div class="lc-footer-col">
                <h4>VỀ TIỆM THUỐC THANH ĐỒNG</h4>
                <ul>
                    <li>Giới thiệu tiệm thuốc uy tín</li>
                    <li>Hệ thống cơ sở đạt chuẩn GPP</li>
                    <li>Chính sách bảo mật thông tin y tế</li>
                    <li>Quy chế hoạt động e-Pharmacy</li>
                </ul>
            </div>
            <div class="lc-footer-col">
                <h4>DỊCH VỤ KHÁCH HÀNG</h4>
                <ul>
                    <li>Tư vấn sử dụng thuốc theo đơn</li>
                    <li>Lịch nhắc uống thuốc cá nhân</li>
                    <li>Chính sách đổi trả trong 30 ngày</li>
                    <li>Giao hàng tận nơi trong 2 giờ</li>
                </ul>
            </div>
            <div class="lc-footer-col">
                <h4>TỔNG ĐÀI HỖ TRỢ</h4>
                <ul>
                    <li>Tư vấn mua thuốc: <strong>1800 6928</strong> (Miễn phí)</li>
                    <li>Góp ý, khiếu nại: <strong>1800 6928</strong></li>
                    <li>Email hỗ trợ: support@tiemthuocthanhdong.vn</li>
                </ul>
            </div>
            <div class="lc-footer-col">
                <h4>CHỨNG NHẬN BẢO MẬT & ĐỐI TÁC</h4>
                <ul>
                    <li>Bộ Y Tế - Chuẩn GPP Nhà thuốc</li>
                    <li>Bảo mật dữ liệu y tế HIPAA Compliance</li>
                    <li>Thanh toán đối tác: VNPay, MoMo, Napas</li>
                </ul>
            </div>
        </div>
        <div class="lc-footer-bottom">
            © 2026 Hệ Thống Tiệm Thuốc Thanh Đồng · Phát triển theo mô hình MVC kiến trúc phân lớp chuẩn doanh nghiệp
        </div>
    </footer>

    <!-- Các tệp mã JavaScript -->
    <script src="assets/js/pharmacy-interactions.js?v=20261125"></script>
    <script>
        function toggleRoleDropdown() {
            const dropdown = document.getElementById('roleDropdown');
            dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
        }

        function handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('capturedPhotoPreview');
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    document.getElementById('uploadPlaceholder').style.display = 'none';
                };
                reader.readAsDataURL(file);
            }
        }

        function openAddReminderModal() {
            document.getElementById('addReminderModal').classList.add('show');
        }

        function handleCreateReminder(e) {
            e.preventDefault();
            const name = document.getElementById('remMedName').value;
            const session = document.getElementById('remSession').value;
            const dose = document.getElementById('remDose').value;
            const time = document.getElementById('remTime').value;

            alert('Đã thêm thành công lịch nhắc cho: ' + name);
            window.lcApp.closeModal('addReminderModal');
        }

        /* Tính năng OTP mô phỏng cũ được chủ động vô hiệu hóa.
        function handleVerifyOtpLegacy() {
            const otp = document.getElementById('otpCodeInput').value;
            if (otp === '888888') {
                alert('Đăng nhập thành công! Phiên làm việc được bảo mật với JWT Bearer Token.');
                window.lcApp.closeModal('otpModal');
            } else {
                alert('Mã OTP không đúng. Vui lòng nhập 888888');
            }

        }
        */

        async function handleVerifyOtp() {
            const phone = document.getElementById('otpPhoneInput').value.replace(/\D/g, '');
            const otp = document.getElementById('otpCodeInput').value.trim();
            const button = document.getElementById('verifyOtpBtn');
            button.disabled = true;
            try {
                await window.lcApp.verifyOtp(phone, otp);
                document.getElementById('requestOtpBtn').disabled = false;
                document.getElementById('requestOtpBtn').style.display = 'flex';
                document.getElementById('otpInputWrap').style.display = 'none';
                button.style.display = 'none';
                document.getElementById('otpCodeInput').value = '';
            } catch (error) {
                alert(error.message);
            } finally {
                button.disabled = false;
            }
        }
    </script>
</body>
</html>