<?php
declare(strict_types=1);

require_once __DIR__ . '/pharma-frontend/config/config.php';

$requestedView = (string) ($_GET['view'] ?? 'home');
$knownViews = [
    'home', 'prescription', 'reminder', 'chat', 'orders', 'wiki', 'cart-view',
    'pharmacist-pos', 'warehouse-fefo', 'warehouse-manager', 'admin', 'reports', 'inventory',
];
if (!in_array($requestedView, $knownViews, true)) {
    $requestedView = 'home';
}
$viewRoles = [
    'admin' => ['ADMIN'],
    'reports' => ['ADMIN'],
    'pharmacist-pos' => ['SALES_STAFF', 'PHARMACIST', 'ADMIN'],
    'prescription' => ['CUSTOMER', 'SALES_STAFF', 'PHARMACIST', 'ADMIN'],
    'reminder' => ['CUSTOMER'],
    'orders' => ['CUSTOMER', 'SALES_STAFF', 'PHARMACIST', 'ADMIN'],
    'warehouse-fefo' => ['SALES_STAFF', 'PHARMACIST', 'WAREHOUSE', 'ADMIN'],
    'warehouse-manager' => ['PHARMACIST', 'ADMIN'],
    'inventory' => ['SALES_STAFF', 'PHARMACIST', 'WAREHOUSE', 'ADMIN'],
];
if (isset($viewRoles[$requestedView])) {
    if (empty($_SESSION['access_token'])) {
        header('Location: pharma-frontend/public/login.php', true, 302);
        exit;
    }
    if (!array_intersect($viewRoles[$requestedView], $_SESSION['roles'] ?? [])) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập trang này.');
    }
}

$apiBaseUrl = getenv('BACKEND_API_URL') ?: (getenv('PHARMACY_API_URL') ?: 'http://localhost:8080/api');
$authSession = [
    'accessToken' => $_SESSION['access_token'] ?? null,
    'fullName' => $_SESSION['full_name'] ?? null,
    'roles' => $_SESSION['roles'] ?? [],
    'csrfToken' => $_SESSION['csrf_token'],
    'initialView' => $requestedView,
];
$pageTitle = 'Tiệm thuốc Thanh Đồng - Chăm sóc sức khỏe tận tâm & Uy tín';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/pharmacy-theme.css">
    <script>
        window.PHARMACY_API_BASE_URL = <?= json_encode($apiBaseUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        window.PHARMACY_AUTH_SESSION = <?= json_encode($authSession, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
</head>
<body>

    <!-- 1. TOP UTILITY BAR -->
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

    <!-- 2. MAIN HEADER (THANH DONG BRAND) -->
    <header class="lc-header">
        <div class="lc-header-inner">
            <!-- Brand Logo -->
            <a href="#" class="lc-brand" onclick="window.lcApp.setView('home')">
                <div class="lc-brand-logo">✚</div>
                <div class="lc-brand-text">
                    <span class="lc-brand-sub">TIỆM THUỐC UY TÍN</span>
                    <span class="lc-brand-title">THANH <span>ĐỒNG</span></span>
                </div>
            </a>

            <!-- Search Bar with Live Autocomplete -->
            <div class="lc-search-wrap">
                <div class="lc-search-box">
                    <span class="lc-search-icon">🔍</span>
                    <input type="text" id="lcSearchInput" class="lc-search-input" placeholder="Tìm tên thuốc, dược chất, triệu chứng bệnh..." autocomplete="off">
                    <button class="lc-search-btn">Tìm kiếm</button>
                </div>
                <div class="lc-search-dropdown" id="lcSearchDropdown"></div>
            </div>

            <!-- Action Buttons -->
            <div class="lc-actions">
                <button class="lc-action-btn btn-pill" data-view="prescription" onclick="window.lcApp.setView('prescription')">
                    <span>📷</span> Tải đơn thuốc
                </button>
                <button class="lc-action-btn" data-view="reminder" onclick="window.lcApp.setView('reminder')">
                    <span>⏰</span> Lịch uống thuốc
                </button>
                <button class="lc-action-btn" data-view="chat" onclick="window.lcApp.setView('chat')">
                    <span>💬</span> Tư vấn DS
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

    <!-- 3. NAVIGATION CATEGORIES -->
    <nav class="lc-nav">
        <div class="lc-nav-inner">
            <button class="lc-tab active" data-view="home" onclick="window.lcApp.setView('home')">🏠 Trang chủ</button>
            <button class="lc-tab" data-view="prescription" onclick="window.lcApp.setView('prescription')">📋 Đơn thuốc điện tử</button>
            <button class="lc-tab" data-view="reminder" onclick="window.lcApp.setView('reminder')">⏰ Lịch nhắc uống thuốc</button>
            <button class="lc-tab" data-view="chat" onclick="window.lcApp.setView('chat')">💬 Tư vấn trực tuyến</button>
            <button class="lc-tab" data-view="orders" onclick="window.lcApp.setView('orders')">🛍️ Quản lý đơn hàng</button>
            <button class="lc-tab" data-view="wiki" onclick="window.lcApp.setView('wiki')">📖 Cẩm nang sức khỏe</button>
            <button class="lc-tab role-pharmacist" style="display:none;" data-view="pharmacist-pos" onclick="window.lcApp.setView('pharmacist-pos')">💻 Bán hàng POS</button>
            <button class="lc-tab role-warehouse" style="display:none;" data-view="warehouse-fefo" onclick="window.lcApp.setView('warehouse-fefo')">📦 Tồn kho FEFO</button>
            <button class="lc-tab role-warehouse-manager" style="display:none;" data-view="warehouse-manager" onclick="window.lcApp.setView('warehouse-manager')">🏬 Kho được phân công</button>
            <button class="lc-tab role-admin" style="display:none;" data-view="admin" onclick="window.lcApp.setView('admin')">👑 Quản trị Admin</button>
        </div>
    </nav>

    <!-- 4. MAIN CONTAINER -->
    <main class="lc-container">

        <!-- ================= VIEW 1: HOME DASHBOARD ================= -->
        <section id="view-home" class="lc-view-section">
            <!-- Hero Banner -->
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
                        <button class="lc-btn-outline" onclick="window.lcApp.setView('chat')">
                            <span>💬</span> Chat với Dược sĩ 24/7
                        </button>
                    </div>
                </div>
            </div>

            <!-- Categories / Quick Access -->
            <div class="lc-section-header">
                <div class="lc-section-title">Danh mục thuốc & Dược phẩm nổi bật</div>
                <div style="font-size: 13px; color: var(--lc-blue); font-weight: 700; cursor: pointer;" onclick="window.lcApp.setView('cart-view')">Xem giỏ hàng →</div>
            </div>

            <!-- Product Grid -->
            <div class="lc-product-grid">
                <!-- Paracetamol -->
                <div class="lc-product-card">
                    <span class="lc-otc-badge">Không kê đơn (OTC)</span>
                    <div class="lc-product-img">💊</div>
                    <div class="lc-product-name">Paracetamol 500mg DHG Pharma</div>
                    <div class="lc-product-sub">Paracetamol · Hộp 10 vỉ x 10 viên</div>
                    <div class="lc-product-price">2.500 ₫ <small>/ viên</small></div>
                    <button class="lc-add-cart-btn" onclick="window.lcApp.addToCart(1)">＋ Thêm vào giỏ</button>
                </div>

                <!-- Amoxicillin -->
                <div class="lc-product-card">
                    <span class="lc-rx-badge">Thuốc kê đơn (Rx)</span>
                    <div class="lc-product-img">💊</div>
                    <div class="lc-product-name">Amoxicillin 500mg Imexpharm</div>
                    <div class="lc-product-sub">Amoxicillin · Kháng sinh diệt khuẩn</div>
                    <div class="lc-product-price">1.800 ₫ <small>/ viên</small></div>
                    <button class="lc-add-cart-btn" onclick="window.lcApp.setView('prescription')">📋 Cần gửi đơn thuốc</button>
                </div>

                <!-- Vitamin C -->
                <div class="lc-product-card">
                    <span class="lc-otc-badge">Không kê đơn (OTC)</span>
                    <div class="lc-product-img">🍊</div>
                    <div class="lc-product-name">Vitamin C 1000mg Bayer</div>
                    <div class="lc-product-sub">Ascorbic acid · Tuýp 20 viên sủi</div>
                    <div class="lc-product-price">45.000 ₫ <small>/ tuýp</small></div>
                    <button class="lc-add-cart-btn" onclick="window.lcApp.addToCart(2)">＋ Thêm vào giỏ</button>
                </div>

                <!-- Omeprazole -->
                <div class="lc-product-card">
                    <span class="lc-otc-badge">Không kê đơn (OTC)</span>
                    <div class="lc-product-img">💊</div>
                    <div class="lc-product-name">Omeprazole 20mg Stada</div>
                    <div class="lc-product-sub">Omeprazole · Giảm tiết axit dạ dày</div>
                    <div class="lc-product-price">3.200 ₫ <small>/ viên</small></div>
                    <button class="lc-add-cart-btn" onclick="window.lcApp.addToCart(3)">＋ Thêm vào giỏ</button>
                </div>

                <!-- Nước muối sinh lý -->
                <div class="lc-product-card">
                    <span class="lc-otc-badge">Không kê đơn (OTC)</span>
                    <div class="lc-product-img">🧴</div>
                    <div class="lc-product-name">Nước muối sinh lý 0.9% Pharmedic</div>
                    <div class="lc-product-sub">Natri clorid · Chai 500ml</div>
                    <div class="lc-product-price">12.000 ₫ <small>/ chai</small></div>
                    <button class="lc-add-cart-btn" onclick="window.lcApp.addToCart(4)">＋ Thêm vào giỏ</button>
                </div>

                <!-- Oresol -->
                <div class="lc-product-card">
                    <span class="lc-otc-badge">Không kê đơn (OTC)</span>
                    <div class="lc-product-img">💧</div>
                    <div class="lc-product-name">Oresol 27.9g Bù nước điện giải</div>
                    <div class="lc-product-sub">Chất điện giải · Hộp 50 gói</div>
                    <div class="lc-product-price">5.000 ₫ <small>/ gói</small></div>
                    <button class="lc-add-cart-btn" onclick="window.lcApp.addToCart(6)">＋ Thêm vào giỏ</button>
                </div>
            </div>
        </section>

        <!-- ================= VIEW 2: TẢI ĐƠN THUỐC (CAMERA & FILE) ================= -->
        <section id="view-prescription" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div class="lc-section-title">Số hóa & Tải lên đơn thuốc y tế</div>
                <div style="font-size:12px;color:var(--lc-text-muted);">
                    Bảo mật chuẩn y tế HIPAA · Mã hóa E2EE AES-256-GCM
                </div>
            </div>

            <div class="lc-upload-layout">
                <!-- Left: Upload or Camera Capture -->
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

                        <!-- Live Camera Video Element -->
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

                    <!-- E2EE Security Badge -->
                    <div id="encryptionStatusBadge" class="lc-e2ee-badge">
                        <span>🛡️</span>
                        <div>
                            <strong>Bảo mật y tế toàn diện:</strong> Dữ liệu và hình ảnh đơn thuốc được mã hóa bảo mật bằng khóa AES-256-GCM trước khi lưu trữ trên Cloud Vault.
                        </div>
                    </div>
                </div>

                <!-- Right: Patient Info Form -->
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

                        <button type="submit" class="lc-btn-primary" style="padding:14px;font-size:15px;justify-content:center;margin-top:8px;">
                            🚀 Gửi đơn thuốc bảo mật & Nhận tư vấn 5 phút
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tracking List -->
            <div class="lc-section-header" style="margin-top:32px;">
                <div class="lc-section-title">Lịch sử đơn thuốc đã gửi</div>
            </div>
            <div id="customerPrescriptionList"></div>
        </section>

        <!-- ================= VIEW 3: LỊCH TRÌNH UỐNG THUỐC (PILL REMINDER) ================= -->
        <section id="view-reminder" class="lc-view-section" style="display:none;">
            <!-- Adherence Banner -->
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

            <!-- Reminder 3 Sessions: Sáng - Trưa - Tối -->
            <div class="lc-reminder-grid">
                <!-- Sáng -->
                <div class="lc-reminder-col lc-col-morning">
                    <div class="lc-col-header">
                        <h3>☀️ Buổi Sáng</h3>
                        <span class="lc-col-time">07:00 - 08:30</span>
                    </div>
                    <div id="remindersMorning"></div>
                </div>

                <!-- Trưa -->
                <div class="lc-reminder-col lc-col-noon">
                    <div class="lc-col-header">
                        <h3>🌤️ Buổi Trưa</h3>
                        <span class="lc-col-time">11:30 - 13:00</span>
                    </div>
                    <div id="remindersNoon"></div>
                </div>

                <!-- Tối -->
                <div class="lc-reminder-col lc-col-evening">
                    <div class="lc-col-header">
                        <h3>🌙 Buổi Tối</h3>
                        <span class="lc-col-time">18:30 - 20:30</span>
                    </div>
                    <div id="remindersEvening"></div>
                </div>
            </div>
        </section>

        <!-- ================= VIEW 4: TƯ VẤN TRỰC TUYẾN 24/7 (CHAT) ================= -->
        <section id="view-chat" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div class="lc-section-title">💬 Trò chuyện & Tư vấn trực tuyến cùng Dược sĩ</div>
                <span style="font-size:12px;background:#e6f7f0;color:#00a862;padding:4px 10px;border-radius:999px;font-weight:700;">
                    ● Dược sĩ đang online sẵn sàng hỗ trợ
                </span>
            </div>

            <div class="lc-chat-layout">
                <!-- Left: Channels / FAQs -->
                <div class="lc-chat-sidebar">
                    <div style="font-size:11px;font-weight:700;color:var(--lc-text-muted);text-transform:uppercase;margin-bottom:12px;">Hộp thư tư vấn</div>
                    <div class="lc-chat-contact active">
                        <div class="lc-chat-avatar">DS</div>
                        <div>
                            <strong style="font-size:13px;display:block;">DS. Nguyễn Minh Long</strong>
                            <small style="color:var(--lc-text-muted);font-size:11px;">Chuyên môn: Dược lâm sàng</small>
                        </div>
                    </div>

                    <div style="margin-top:20px;border-top:1px solid var(--lc-border);padding-top:16px;">
                        <div style="font-size:11px;font-weight:700;color:var(--lc-text-muted);text-transform:uppercase;margin-bottom:8px;">Câu hỏi thường gặp</div>
                        <button class="lc-btn-outline" style="width:100%;text-align:left;font-size:11px;padding:8px;margin-bottom:6px;border-radius:6px;" onclick="window.lcApp.quickAsk('Dược sĩ tư vấn liều dùng Paracetamol cho người lớn?')">
                            💊 Liều dùng Paracetamol?
                        </button>
                        <button class="lc-btn-outline" style="width:100%;text-align:left;font-size:11px;padding:8px;margin-bottom:6px;border-radius:6px;" onclick="window.lcApp.quickAsk('Uống thuốc Omeprazole trước hay sau ăn?')">
                            💊 Uống Omeprazole khi nào?
                        </button>
                        <button class="lc-btn-outline" style="width:100%;text-align:left;font-size:11px;padding:8px;border-radius:6px;" onclick="window.lcApp.quickAsk('Tiệm thuốc có giao hàng hỏa tốc trong 2 giờ không?')">
                            🚚 Thời gian giao hàng?
                        </button>
                    </div>
                </div>

                <!-- Right: Chat Box -->
                <div class="lc-chat-main">
                    <div class="lc-chat-header">
                        <div>
                            <strong style="font-size:14px;color:#1e293b;">Dược sĩ Nguyễn Minh Long</strong>
                            <div style="font-size:11px;color:#16a34a;">● Đang trực tuyến · Phản hồi trong 1 phút</div>
                        </div>
                        <button class="lc-btn-outline" style="font-size:12px;padding:6px 12px;" onclick="window.lcApp.setView('prescription')">
                            📷 Gửi đơn thuốc
                        </button>
                    </div>
                    <div class="lc-chat-messages" id="chatMessagesContainer"></div>
                    <div class="lc-chat-footer">
                        <input type="text" id="chatInputMessage" class="lc-chat-input" placeholder="Nhập câu hỏi hoặc tình trạng triệu chứng của bạn..." onkeydown="if(event.key==='Enter') window.lcApp.sendChat()">
                        <button class="lc-chat-send" onclick="window.lcApp.sendChat()">Gửi</button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= VIEW 5: QUẢN LÝ ĐƠN HÀNG (ORDERS) ================= -->
        <section id="view-orders" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div class="lc-section-title">🛍️ Quản lý Đơn hàng & Lịch sử mua sắm</div>
                <div style="display:flex;gap:8px;">
                    <button class="lc-btn-sm lc-btn-success" onclick="window.lcApp.setView('cart-view')">＋ Tạo đơn hàng mới</button>
                </div>
            </div>

            <div id="ordersListContainer"></div>
        </section>

        <!-- ================= VIEW 6: GIỎ HÀNG & THANH TOÁN (CART) ================= -->
        <section id="view-cart-view" class="lc-view-section" style="display:none;">
            <div class="lc-section-header">
                <div class="lc-section-title">🛒 Giỏ hàng & Thanh toán trực tuyến</div>
                <button class="lc-btn-outline" style="font-size:12px;padding:6px 14px;" onclick="window.lcApp.setView('home')">← Tiếp tục xem thuốc</button>
            </div>

            <div class="lc-cart-container">
                <!-- Left: Items List -->
                <div class="lc-cart-box">
                    <h3 style="font-size:16px;font-weight:700;margin-bottom:16px;">Sản phẩm trong giỏ</h3>
                    <div id="cartItemsList"></div>
                </div>

                <!-- Right: Summary & Checkout -->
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

                    <button class="lc-btn-primary" style="width:100%;justify-content:center;padding:12px;" onclick="window.lcApp.checkoutCart()">
                        ✓ Tiến hành thanh toán
                    </button>
                </div>
            </div>
        </section>

        <!-- ================= VIEW 7: CẨM NANG Y KHOA (WIKI) ================= -->
        <section id="view-wiki" class="lc-view-section" style="display:none;">
            <div class="lc-hero-banner" style="padding:24px 32px;margin-bottom:20px;">
                <div>
                    <h2>GÓC SỨC KHỎE & HƯỚNG DẪN SỬ DỤNG THUỐC</h2>
                    <p style="margin-bottom:0;">Thông tin y khoa chính thống được biên soạn và kiểm duyệt bởi đội ngũ Dược sĩ Tiệm thuốc Thanh Đồng.</p>
                </div>
            </div>

            <div class="lc-wiki-grid" id="wikiArticlesContainer"></div>
        </section>

        <!-- ================= VIEW 8: DƯỢC SĨ POS & THẨM ĐỊNH (PHARMACIST) ================= -->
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
                        <button class="lc-btn-primary" style="font-size:12px;padding:8px;" onclick="alert('Đã hoàn thành thanh toán tiền mặt!');">
                            💵 Tiền mặt
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= VIEW 9: QUẢN LÝ KHO FEFO (WAREHOUSE) ================= -->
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
                        <tr style="border-bottom:1px solid var(--lc-border);">
                            <td style="padding:14px;"><strong>Paracetamol 500mg</strong><br><small style="color:#64748b;">Viên nén · DHG</small></td>
                            <td style="padding:14px;font-family:monospace;font-weight:700;">PAR-2406-A</td>
                            <td style="padding:14px;color:#dc2626;font-weight:700;">15/11/2026 (Còn 26 ngày)</td>
                            <td style="padding:14px;font-weight:700;">84 viên</td>
                            <td style="padding:14px;"><span style="background:#fee2e2;color:#dc2626;padding:3px 8px;border-radius:4px;font-weight:700;font-size:11px;">Ưu tiên xuất trước (Cận date)</span></td>
                            <td style="padding:14px;"><button class="lc-btn-outline" style="padding:4px 8px;font-size:11px;">Chi tiết</button></td>
                        </tr>
                        <tr style="border-bottom:1px solid var(--lc-border);">
                            <td style="padding:14px;"><strong>Amoxicillin 500mg</strong><br><small style="color:#64748b;">Viên nang · Imexpharm</small></td>
                            <td style="padding:14px;font-family:monospace;font-weight:700;">AMX-2408-B</td>
                            <td style="padding:14px;font-weight:700;">02/03/2027 (Còn 134 ngày)</td>
                            <td style="padding:14px;font-weight:700;">240 viên</td>
                            <td style="padding:14px;"><span style="background:#dcfce7;color:#16a34a;padding:3px 8px;border-radius:4px;font-weight:700;font-size:11px;">Bình thường</span></td>
                            <td style="padding:14px;"><button class="lc-btn-outline" style="padding:4px 8px;font-size:11px;">Chi tiết</button></td>
                        </tr>
                        <tr style="border-bottom:1px solid var(--lc-border);">
                            <td style="padding:14px;"><strong>Vitamin C 1000mg</strong><br><small style="color:#64748b;">Viên sủi · Bayer</small></td>
                            <td style="padding:14px;font-family:monospace;font-weight:700;">VIT-2501-C</td>
                            <td style="padding:14px;font-weight:700;">19/07/2027</td>
                            <td style="padding:14px;color:#d97706;font-weight:700;">8 hộp (Sắp hết hàng)</td>
                            <td style="padding:14px;"><span style="background:#fef3c7;color:#d97706;padding:3px 8px;border-radius:4px;font-weight:700;font-size:11px;">Tồn dưới định mức</span></td>
                            <td style="padding:14px;"><button class="lc-btn-outline" style="padding:4px 8px;font-size:11px;">Chi tiết</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ================= VIEW 10: QUẢN TRỊ VIÊN ADMIN DASHBOARD ================= -->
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

            <!-- Admin Sub-Navigation Tabs -->
            <div class="lc-subnav">
                <button class="lc-subtab active" data-admintab="kpi" onclick="window.lcApp.switchAdminTab('kpi')">📊 Báo cáo & Doanh số</button>
                <button class="lc-subtab" data-admintab="medicines" onclick="window.lcApp.switchAdminTab('medicines')">💊 Danh mục thuốc (CRUD)</button>
                <button class="lc-subtab" data-admintab="users" onclick="window.lcApp.switchAdminTab('users')">👥 Người dùng & Phân quyền (RBAC)</button>
                <button class="lc-subtab" data-admintab="warehouses" onclick="window.lcApp.switchAdminTab('warehouses')">🏬 Kho & Dược sĩ phụ trách</button>
                <button class="lc-subtab" data-admintab="logs" onclick="window.lcApp.switchAdminTab('logs')">🛡️ Nhật ký Bảo mật & Mã hóa E2EE</button>
            </div>

            <!-- Tab 1: KPI Stats -->
            <div id="admin-panel-kpi" class="lc-admin-subpanel">
                <div class="lc-kpi-grid">
                    <div class="lc-kpi-card">
                        <div class="lc-kpi-icon lc-kpi-blue">💰</div>
                        <div>
                            <div class="lc-kpi-title">Doanh thu hôm nay</div>
                            <div class="lc-kpi-value" id="adminKpiRevenue">13.120.000 ₫</div>
                            <div class="lc-kpi-trend lc-trend-up">↗ +12.4% so với hôm qua</div>
                        </div>
                    </div>
                    <div class="lc-kpi-card">
                        <div class="lc-kpi-icon lc-kpi-green">🛍️</div>
                        <div>
                            <div class="lc-kpi-title">Tổng đơn hàng</div>
                            <div class="lc-kpi-value" id="adminKpiOrders">52</div>
                            <div class="lc-kpi-trend lc-trend-up">↗ 4 đơn online mới</div>
                        </div>
                    </div>
                    <div class="lc-kpi-card">
                        <div class="lc-kpi-icon lc-kpi-yellow">💊</div>
                        <div>
                            <div class="lc-kpi-title">Mặt hàng kinh doanh</div>
                            <div class="lc-kpi-value" id="adminKpiMeds">8</div>
                            <div class="lc-kpi-trend">Đang lưu kho FEFO</div>
                        </div>
                    </div>
                    <div class="lc-kpi-card">
                        <div class="lc-kpi-icon lc-kpi-purple">👥</div>
                        <div>
                            <div class="lc-kpi-title">Tài khoản nhân sự</div>
                            <div class="lc-kpi-value" id="adminKpiUsers">5</div>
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

            <!-- Tab 2: Medicines CRUD -->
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

            <!-- Tab 3: Users & RBAC -->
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
                    <span>Chỉ tài khoản Dược sĩ đã đăng ký và được Admin duyệt mới có thể phụ trách kho.</span>
                </div>
                <form id="createWarehouseForm" class="lc-warehouse-create-form">
                    <input name="name" type="text" maxlength="150" placeholder="Tên kho hàng" required>
                    <input name="address" type="text" placeholder="Địa chỉ kho" required>
                    <label>Nhắc hạn trước <input name="minimumExpiryAlertDays" type="number" min="1" value="90" required> ngày</label>
                    <button class="lc-btn-primary" type="submit">＋ Tạo kho</button>
                </form>
                <div id="adminWarehouseList" class="lc-warehouse-admin-list"></div>
            </div>

            <!-- Tab 4: Security & Audit Logs -->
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

    <!-- 5. ADD MEDICINE MODAL (ADMIN) -->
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

    <!-- 6. MULTI-CHANNEL PAYMENT MODAL -->
    <div class="lc-modal-backdrop" id="paymentModal">
        <div class="lc-modal">
            <div class="lc-modal-header">
                <h3 id="paymentModalTitle" style="font-size:18px;font-weight:800;color:var(--lc-blue);">Cổng thanh toán</h3>
                <button class="lc-modal-close" onclick="window.lcApp.closeModal('paymentModal')">×</button>
            </div>
            <div id="paymentModalBody"></div>
        </div>
    </div>

    <!-- 7. EMAIL AND PASSWORD LOGIN MODAL -->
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

    <!-- 8. ADD PILL REMINDER MODAL -->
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

    <!-- TOAST NOTIFICATION -->
    <div class="lc-toast" id="lcToast"></div>

    <!-- 9. FOOTER (THANH DONG BRAND) -->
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

    <!-- Scripts -->
    <script src="assets/js/pharmacy-interactions.js"></script>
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

        /* Legacy OTP mock is intentionally disabled.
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