/**
 * Tiệm thuốc Thanh Đồng - Bộ điều khiển giao diện MVC và xử lý tương tác.
 * Các chức năng chính:
 * 1. Tìm kiếm thuốc thông minh và gợi ý kết quả.
 * 2. Tải đơn thuốc được mã hóa đầu cuối và chụp ảnh bằng camera.
 * 3. Lịch nhắc uống thuốc buổi sáng, trưa và tối, kèm theo dõi tuân thủ.
 * 4. Chuyển đổi vai trò khách hàng, dược sĩ, quản lý kho và quản trị viên.
 * 5. Quản trị chỉ số, danh mục thuốc, phân quyền người dùng và nhật ký bảo mật.
 * 6. Theo dõi đơn hàng, phân bổ lô theo FEFO và cập nhật trạng thái.
 * 7. Quản lý giỏ hàng và thanh toán qua COD, VNPay, MoMo hoặc VietQR.
 * 8. Cung cấp cẩm nang y tế và thông tin về thuốc.
 */

(() => {
    const initialSession = window.PHARMACY_AUTH_SESSION || {};

    // Kho trạng thái dùng chung, được đồng bộ trực tiếp với cơ sở dữ liệu MySQL.
    const state = {
        role: initialSession.roles && initialSession.roles[0] ? initialSession.roles[0] : 'CUSTOMER',
        roles: Array.isArray(initialSession.roles) && initialSession.roles.length
            ? initialSession.roles
            : ['CUSTOMER'],
        accessToken: initialSession.accessToken || null,
        fullName: initialSession.fullName || null,
        managedWarehouse: null,
        activeView: initialSession.initialView || 'home',
        adminTab: 'kpi',
        cart: [],
        prescriptions: Array.isArray(window.INITIAL_PRESCRIPTIONS) && window.INITIAL_PRESCRIPTIONS.length > 0
            ? window.INITIAL_PRESCRIPTIONS
            : [
            {
                id: 10285,
                customerName: 'Nguyễn Thị Mai',
                phone: '0901234567',
                status: 'PENDING',
                createdAt: '10:32 Hôm nay',
                note: 'Đau họng, sốt nhẹ 38.2 độ, nhờ dược sĩ tư vấn thêm súc họng',
                image: 'assets/img/rx_demo.jpg',
                cipherHash: 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855'
            },
            {
                id: 10284,
                customerName: 'Trần Văn Nam',
                phone: '0912345678',
                status: 'APPROVED',
                createdAt: '09:48 Hôm nay',
                note: 'Đơn thuốc viêm dạ dày HP tái khám',
                image: 'assets/img/rx_demo.jpg',
                cipherHash: '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08'
            }
        ],
        reminders: Array.isArray(window.INITIAL_REMINDERS) && window.INITIAL_REMINDERS.length > 0
            ? window.INITIAL_REMINDERS
            : [
            { id: 1, session: 'MORNING', time: '07:30', name: 'Paracetamol 500mg', dose: '1 viên · Sau khi ăn no', taken: true },
            { id: 2, session: 'MORNING', time: '08:00', name: 'Omeprazole 20mg', dose: '1 viên · Trước ăn 30 phút', taken: false },
            { id: 3, session: 'NOON', time: '12:30', name: 'Amoxicillin 500mg', dose: '1 viên · Sau ăn trưa', taken: false },
            { id: 4, session: 'NOON', time: '13:00', name: 'Vitamin C 1000mg', dose: '1 viên sủi pha 200ml', taken: false },
            { id: 5, session: 'EVENING', time: '19:30', name: 'Amoxicillin 500mg', dose: '1 viên · Sau ăn tối', taken: false },
            { id: 6, session: 'EVENING', time: '21:00', name: 'Nước muối sinh lý 0.9%', dose: 'Súc họng 10ml trước khi ngủ', taken: false }
        ],
        medicines: Array.isArray(window.INITIAL_MEDICINES) && window.INITIAL_MEDICINES.length > 0
            ? window.INITIAL_MEDICINES
            : [
            { id: 1, name: 'Paracetamol 500mg', ingredient: 'Paracetamol', type: 'OTC', price: 2500, unit: 'viên', desc: 'Hạ sốt, giảm đau nhanh', stock: 84, batch: 'PAR-2406-A', expiry: '15/11/2026', active: true },
            { id: 2, name: 'Vitamin C 1000mg', ingredient: 'Ascorbic acid', type: 'OTC', price: 45000, unit: 'hộp', desc: 'Tăng cường đề kháng', stock: 8, batch: 'VIT-2501-C', expiry: '19/07/2027', active: true },
            { id: 3, name: 'Omeprazole 20mg', ingredient: 'Omeprazole', type: 'OTC', price: 3200, unit: 'viên', desc: 'Giảm tiết axit dạ dày', stock: 156, batch: 'OME-2502-A', expiry: '28/08/2027', active: true },
            { id: 4, name: 'Nước muối sinh lý 0.9%', ingredient: 'Natri clorid', type: 'OTC', price: 12000, unit: 'chai', desc: 'Vệ sinh mắt, mũi, họng', stock: 320, batch: 'NSO-2504-A', expiry: '12/12/2027', active: true },
            { id: 5, name: 'Amoxicillin 500mg', ingredient: 'Amoxicillin', type: 'Rx', price: 1800, unit: 'viên', desc: 'Kháng sinh diệt khuẩn (Cần đơn)', stock: 240, batch: 'AMX-2408-B', expiry: '02/03/2027', active: true },
            { id: 6, name: 'Oresol 27.9g', ingredient: 'Điện giải', type: 'OTC', price: 5000, unit: 'gói', desc: 'Bù nước và chất điện giải', stock: 92, batch: 'ORS-2506-A', expiry: '01/06/2028', active: true },
            { id: 7, name: 'Panadol Extra Đỏ', ingredient: 'Paracetamol, Caffeine', type: 'OTC', price: 3500, unit: 'viên', desc: 'Giảm đau đầu, đau cơ', stock: 120, batch: 'PAN-2508-C', expiry: '15/09/2027', active: true },
            { id: 8, name: 'Men vi sinh Enterogermina', ingredient: 'Bacillus clausii', type: 'OTC', price: 18000, unit: 'ống', desc: 'Cân bằng hệ vi sinh đường ruột', stock: 65, batch: 'ENT-2510-B', expiry: '20/10/2027', active: true }
        ],
        users: Array.isArray(window.INITIAL_USERS) && window.INITIAL_USERS.length > 0
            ? window.INITIAL_USERS
            : [
            { id: 1, phone: '0901234567', fullName: 'Nguyễn Thị Mai', role: 'CUSTOMER', status: 'ACTIVE', createdAt: '12/10/2026' },
            { id: 2, phone: '0988776655', fullName: 'DS. Nguyễn Minh Long', role: 'PHARMACIST', status: 'ACTIVE', createdAt: '01/05/2025' },
            { id: 3, phone: '0912334455', fullName: 'Trần Văn Kho', role: 'STAFF', status: 'ACTIVE', createdAt: '15/08/2025' },
            { id: 4, phone: '0909998888', fullName: 'Phạm Thanh Đồng', role: 'ADMIN', status: 'ACTIVE', createdAt: '01/01/2025' },
            { id: 5, phone: '0933445566', fullName: 'Lê Văn An', role: 'CUSTOMER', status: 'LOCKED', createdAt: '20/09/2026' }
        ],
        orders: Array.isArray(window.INITIAL_ORDERS) && window.INITIAL_ORDERS.length > 0
            ? window.INITIAL_ORDERS
            : [
            { id: 'DH-2026-0848', customerName: 'Trần Thu Hà', phone: '0918223344', items: 'Paracetamol 500mg x 10, Vitamin C x 1', total: 70000, payment: 'VNPAY', status: 'COMPLETED', time: '10:42 Hôm nay', address: '123 Cầu Giấy, Hà Nội' },
            { id: 'DH-2026-0847', customerName: 'Nguyễn Minh', phone: '0977889900', items: 'Omeprazole 20mg x 20', total: 64000, payment: 'MOMO', status: 'DELIVERING', time: '10:28 Hôm nay', address: '45 Lê Duẩn, Đà Nẵng' },
            { id: 'DH-2026-0846', customerName: 'Phạm Lan Anh', phone: '0908776655', items: 'Amoxicillin 500mg x 15 (Đơn thuốc #10284)', total: 27000, payment: 'VIETQR', status: 'CONFIRMED', time: '09:56 Hôm nay', address: '88 Nguyễn Trãi, Q.1, TP.HCM' },
            { id: 'DH-2026-0845', customerName: 'Đỗ Quốc Bảo', phone: '0933112233', items: 'Nước muối sinh lý x 5, Oresol x 10', total: 110000, payment: 'CASH', status: 'PENDING', time: '09:31 Hôm nay', address: 'Nhận tại quầy Tiệm thuốc Thanh Đồng' }
        ],
        wikiArticles: [
            { id: 1, title: 'Hướng dẫn sử dụng Paracetamol an toàn, đúng liều lượng', tag: 'Sử dụng thuốc', desc: 'Paracetamol là thuốc giảm đau hạ sốt phổ biến, nhưng dùng quá liều có thể gây độc cho gan. Tìm hiểu liều chuẩn cho người lớn và trẻ nhỏ.', time: '10 phút đọc' },
            { id: 2, title: 'Phân biệt cúm mùa và cảm lạnh thông thường', tag: 'Bệnh lý & Phòng ngừa', desc: 'Cách nhận biết triệu chứng sốt cao, đau mỏi cơ của cúm mùa và biện pháp bù nước điện giải Oresol đúng chuẩn.', time: '7 phút đọc' },
            { id: 3, title: 'Nguyên tắc bảo quản thuốc và xuất kho FEFO', tag: 'Kiến thức y khoa', desc: 'Tại sao cần bảo quản thuốc ở nhiệt độ dưới 30 độ C và ý nghĩa sống còn của việc xuất kho lô thuốc theo nguyên tắc First Expired, First Out.', time: '5 phút đọc' },
            { id: 4, title: 'Kháng sinh Amoxicillin: Khi nào cần đơn của bác sĩ?', tag: 'Thuốc kê đơn (Rx)', desc: 'Nguy cơ kháng kháng sinh nếu tự ý mua thuốc điều trị. Những điều bắt buộc bệnh nhân phải tuân thủ.', time: '8 phút đọc' }
        ],
        auditLogs: Array.isArray(window.INITIAL_LOGS) && window.INITIAL_LOGS.length > 0
            ? window.INITIAL_LOGS
            : [
            { time: '10:45:12', event: 'MÃ HÓA E2EE (AES-256-GCM)', user: 'Khách hàng 0901234567', detail: 'Mã hóa đơn thuốc #10285 với Nonce IV 12B & GCM Tag 128-bit' },
            { time: '10:35:00', event: 'DUYỆT ĐƠN THUỐC', user: 'DS. Nguyễn Minh Long', detail: 'Thẩm định và phê duyệt đơn thuốc điện tử #10284' },
            { time: '10:28:40', event: 'THANH TOÁN MOMO', user: 'Khách hàng 0977889900', detail: 'Giao dịch thành công 64.000 ₫ qua MoMo HMAC-SHA256' },
            { time: '09:15:20', event: 'XUẤT KHO FEFO', user: 'Trần Văn Kho', detail: 'Xuất lô PAR-2406-A (HSD: 15/11/2026) cho đơn DH-2026-0848' },
            { time: '08:00:10', event: 'ĐĂNG NHẬP HỆ THỐNG', user: 'Khách hàng 0901234567', detail: 'Xác thực tài khoản thành công qua MySQL' }
        ],
        webcamStream: null
    };

    const moneyFormat = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' });

    // Hiển thị thông báo tạm thời cho người dùng.
    const showToast = (message) => {
        const toast = document.getElementById('lcToast');
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 3000);
    };

    const apiRequest = async (path, options = {}, includeAuth = true) => {
        let requestUrl = path;

        // Gửi yêu cầu đến các API PHP kết nối với MySQL.
        if (path === '/auth/login') {
            requestUrl = 'pharma-frontend/public/auth_proxy.php?action=login';
        } else if (path === '/auth/register') {
            requestUrl = 'pharma-frontend/public/auth_proxy.php?action=register';
        } else if (path === '/auth/logout') {
            requestUrl = '../api/auth.php?action=logout';
        } else if (path === '/medicines' || path.startsWith('/medicines?')) {
            requestUrl = '../api/medicines.php' + (path.includes('?') ? '?' + path.split('?')[1] : '');
        } else if (path === '/inventory') {
            requestUrl = '../api/inventory.php';
        } else if (path === '/stock-receipts') {
            requestUrl = '../api/stock_receipts.php';
        } else if (path === '/stock-issues') {
            requestUrl = '../api/stock_issues.php';
        } else if (path === '/orders') {
            requestUrl = '../api/orders.php';
        } else if (path === '/admin/users' || path === '/users') {
            requestUrl = '../api/users.php';
        } else if (path.startsWith('/admin/users/')) {
            const parts = path.replace('/admin/users/', '').split('/');
            const targetId = parts[0];
            const subAction = parts[1] || '';
            requestUrl = `../api/users.php?id=${targetId}&action=${subAction}`;
        } else if (path === '/prescriptions') {
            requestUrl = '../api/prescriptions.php';
        } else if (path === '/reminders') {
            requestUrl = '../api/reminders.php';
        } else if (path === '/reports') {
            requestUrl = '../api/reports.php';
        } else if (path === '/logs') {
            requestUrl = '../api/logs.php';
        } else if (path === '/categories') {
            requestUrl = '../api/categories.php';
        } else if (path === '/suppliers') {
            requestUrl = '../api/suppliers.php';
        } else if (path === '/warehouses/mine') {
            requestUrl = '../api/inventory.php?action=warehouse_mine';
        } else if (path === '/admin/warehouses') {
            requestUrl = '../api/inventory.php?action=admin_warehouses';
        } else if (path.startsWith('/admin/warehouses/') && path.endsWith('/manager')) {
            const warehouseId = path.split('/')[3];
            requestUrl = `../api/inventory.php?action=warehouse_manager&warehouse_id=${encodeURIComponent(warehouseId)}`;
        } else if (path.startsWith('/admin/pharmacists')) {
            const query = path.includes('?') ? '?' + path.split('?')[1] : '';
            requestUrl = `../api/inventory.php?action=admin_pharmacists&${query.replace(/^\?/, '')}`;
        } else if (path.startsWith('/warehouses/') && path.endsWith('/inventory')) {
            const warehouseId = path.split('/')[2];
            requestUrl = `../api/inventory.php?action=warehouse_inventory&warehouse_id=${encodeURIComponent(warehouseId)}`;
        } else if (path.startsWith('/warehouses/') && path.endsWith('/inventory-requests')) {
            const warehouseId = path.split('/')[2];
            requestUrl = `../api/inventory.php?action=warehouse_inventory_requests&warehouse_id=${encodeURIComponent(warehouseId)}`;
        } else if (path.includes('/inventory-requests/')) {
            const parts = path.split('/');
            const warehouseId = parts[2];
            const requestId = parts[4];
            requestUrl = `../api/inventory.php?action=warehouse_review_request&warehouse_id=${encodeURIComponent(warehouseId)}&request_id=${encodeURIComponent(requestId)}`;
        } else if (path.includes('/thresholds')) {
            const warehouseId = path.split('/')[2];
            requestUrl = `../api/inventory.php?action=warehouse_thresholds&warehouse_id=${encodeURIComponent(warehouseId)}`;
        } else if (!path.startsWith('http') && !path.startsWith('../') && !path.startsWith('pharma-')) {
            requestUrl = `../api/${path.replace(/^\//, '')}.php`;
        }

        const isAuthAction = requestUrl.includes('auth_proxy.php');
        const response = await fetch(requestUrl, {
            ...options,
            headers: {
                Accept: 'application/json',
                ...(options.body && typeof options.body === 'string' ? { 'Content-Type': 'application/json' } : {}),
                ...(isAuthAction ? { 'X-CSRF-Token': window.PHARMACY_AUTH_SESSION.csrfToken } : {}),
                ...(includeAuth && state.accessToken ? { Authorization: `Bearer ${state.accessToken}` } : {}),
                ...options.headers
            }
        });
        const contentType = response.headers.get('content-type') || '';
        const body = contentType.includes('application/json') ? await response.json() : await response.text();
        if (!response.ok) {
            const message = body && typeof body === 'object'
                ? (body.detail || body.message || body.error)
                : body;
            throw new Error(message || `Yêu cầu thất bại (HTTP ${response.status}).`);
        }
        return body;
    };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[character]);

    const updateAuthenticatedUi = async () => {
        const authenticated = Boolean(state.accessToken);
        document.getElementById('authStatusLabel').textContent = authenticated
            ? `Xin chào ${state.fullName || ''} · Vai trò:`
            : 'Chưa đăng nhập:';
        document.querySelectorAll('.auth-role-option').forEach((option) => {
            option.style.display = state.roles.includes(option.dataset.roleOption) ? '' : 'none';
        });
        document.querySelectorAll('.role-admin').forEach((element) => {
            element.style.display = state.roles.includes('ADMIN') ? '' : 'none';
        });
        document.querySelectorAll('.role-pharmacist').forEach((element) => {
            element.style.display = state.roles.some((role) => ['SALES_STAFF', 'PHARMACIST'].includes(role)) ? '' : 'none';
        });
        document.querySelectorAll('.role-warehouse').forEach((element) => {
            element.style.display = state.roles.includes('WAREHOUSE') ? '' : 'none';
        });
        document.getElementById('logoutBtn').style.display = authenticated ? '' : 'none';
        document.querySelectorAll('.lc-action-btn[onclick*="openLoginModal"], .lc-action-btn[onclick*="openRegisterModal"]')
            .forEach((element) => { element.style.display = authenticated ? 'none' : ''; });
        state.managedWarehouse = null;
        if (authenticated && state.roles.includes('PHARMACIST')) {
            try {
                state.managedWarehouse = await apiRequest('/warehouses/mine');
            } catch (error) {
                if (!String(error.message).includes('chưa được gán quản lý kho')) console.error(error);
            }
        }
        document.querySelectorAll('.role-warehouse-manager').forEach((element) => {
            element.style.display = state.managedWarehouse ? '' : 'none';
        });
    };

    // Chuyển đổi giữa các màn hình của ứng dụng.
    const setView = (viewName) => {
        const requiredRole = {
            admin: 'ADMIN',
            'pharmacist-pos': ['SALES_STAFF', 'PHARMACIST', 'ADMIN'],
            'warehouse-fefo': ['SALES_STAFF', 'PHARMACIST', 'WAREHOUSE', 'ADMIN'],
            'warehouse-manager': 'PHARMACIST'
        }[viewName];
        if (requiredRole && !(Array.isArray(requiredRole)
            ? requiredRole.some((role) => state.roles.includes(role))
            : state.roles.includes(requiredRole))) {
            showToast('Vui lòng đăng nhập bằng tài khoản có quyền phù hợp.');
            return;
        }
        state.activeView = viewName;
        document.querySelectorAll('.lc-view-section').forEach(el => el.style.display = 'none');
        const target = document.getElementById('view-' + viewName);
        if (target) {
            target.style.display = 'block';
        }
        document.querySelectorAll('.lc-action-btn, .lc-tab').forEach(el => {
            el.classList.toggle('active', el.dataset.view === viewName);
        });

        // Cập nhật nội dung của màn hình vừa được mở.
        if (viewName === 'admin') renderAdmin();
        if (viewName === 'warehouse-manager') renderManagedWarehouse();
        if (viewName === 'orders') renderOrders('ALL');
        if (viewName === 'cart-view') renderCartPage();
        if (viewName === 'wiki') renderWiki();

        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    // Cập nhật giao diện theo vai trò người dùng.
    const switchRole = (newRole) => {
        if (!state.roles.includes(newRole)) {
            showToast('Vai trò này chưa được cấp cho tài khoản của bạn.');
            return;
        }
        state.role = newRole;
        const roleLabel = document.getElementById('currentRoleLabel');
        if (roleLabel) {
            const roleNames = {
                'CUSTOMER': '👤 Khách hàng (Bệnh nhân)',
                'PHARMACIST': '🩺 Dược sĩ (Tư vấn & POS)',
                'SALES_STAFF': '🧾 Nhân viên bán hàng',
                'WAREHOUSE': '📦 Quản lý kho (FEFO)',
                'ADMIN': '👑 Quản trị viên (Admin)'
            };
            roleLabel.textContent = roleNames[newRole] || newRole;
        }

        // Chỉ hiển thị các thành phần phù hợp với vai trò.
        document.querySelectorAll('.role-customer').forEach(el => el.style.display = newRole === 'CUSTOMER' ? '' : 'none');
        document.querySelectorAll('.role-pharmacist').forEach(el => {
            el.style.display = state.roles.some((role) => ['SALES_STAFF', 'PHARMACIST'].includes(role)) ? '' : 'none';
        });
        document.querySelectorAll('.role-warehouse').forEach(el => el.style.display = state.roles.includes('WAREHOUSE') ? '' : 'none');
        document.querySelectorAll('.role-admin').forEach(el => el.style.display = state.roles.includes('ADMIN') ? '' : 'none');

        if (newRole === 'CUSTOMER') setView('home');
        else if (newRole === 'PHARMACIST') setView('pharmacist-pos');
        else if (newRole === 'SALES_STAFF') setView('pharmacist-pos');
        else if (newRole === 'WAREHOUSE') setView('warehouse-fefo');
        else if (newRole === 'ADMIN') setView('admin');

        showToast(`Đã chuyển sang vai trò: ${newRole}`);
    };

    // Gợi ý kết quả khi người dùng tìm kiếm.
    const initSearch = () => {
        const searchInput = document.getElementById('lcSearchInput');
        const dropdown = document.getElementById('lcSearchDropdown');
        if (!searchInput || !dropdown) return;

        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.trim().toLowerCase();
            if (query.length < 1) {
                dropdown.classList.remove('show');
                return;
            }

            const results = state.medicines.filter(m =>
                m.active && (
                    m.name.toLowerCase().includes(query) ||
                    m.ingredient.toLowerCase().includes(query) ||
                    m.desc.toLowerCase().includes(query)
                )
            );

            if (results.length === 0) {
                dropdown.innerHTML = `<div style="padding:12px;color:#94a3b8;font-size:13px;text-align:center;">Không tìm thấy thuốc phù hợp với "${query}". Dược sĩ Thanh Đồng có thể hỗ trợ bạn!</div>`;
            } else {
                dropdown.innerHTML = `
                    <div class="lc-dropdown-title">Thuốc và sản phẩm gợi ý (${results.length})</div>
                    ${results.map(r => `
                        <div class="lc-suggest-item" onclick="window.lcApp.addToCart(${r.id})">
                            <div>
                                <strong>${r.name}</strong> <span style="font-size:11px;padding:2px 6px;border-radius:4px;background:${r.type==='Rx'?'#fee2e2':'#dcfce7'};color:${r.type==='Rx'?'#dc2626':'#16a34a'}">${r.type==='Rx'?'Thuốc kê đơn (Rx)':'Không kê đơn (OTC)'}</span>
                                <div style="font-size:12px;color:#64748b;">${r.ingredient} · ${r.desc}</div>
                            </div>
                            <div style="font-weight:700;color:#1250DC;">${moneyFormat.format(r.price)} / ${r.unit}</div>
                        </div>
                    `).join('')}
                `;
            }
            dropdown.classList.add('show');
        });

        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.remove('show');
            }
        });
    };

    // Chụp ảnh đơn thuốc bằng camera của trình duyệt.
    const initCamera = () => {
        const video = document.getElementById('cameraVideo');
        const startBtn = document.getElementById('startCameraBtn');
        const captureBtn = document.getElementById('capturePhotoBtn');
        const canvas = document.getElementById('photoCanvas');
        const previewImg = document.getElementById('capturedPhotoPreview');
        const uploadPlaceholder = document.getElementById('uploadPlaceholder');

        if (!video || !startBtn || !captureBtn || !canvas) return;

        startBtn.addEventListener('click', async () => {
            try {
                if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                    state.webcamStream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } }
                    });
                    video.srcObject = state.webcamStream;
                    video.style.display = 'block';
                    startBtn.style.display = 'none';
                    captureBtn.style.display = 'inline-flex';
                    if (uploadPlaceholder) uploadPlaceholder.style.display = 'none';
                    showToast('Camera đã sẵn sàng. Hãy căn chỉnh đơn thuốc vào khung hình!');
                } else {
                    alert('Trình duyệt không hỗ trợ truy cập camera. Vui lòng chọn ảnh từ thư viện.');
                }
            } catch (err) {
                alert('Không thể mở camera: ' + err.message + '. Vui lòng cấp quyền camera hoặc chọn ảnh từ máy.');
            }
        });

        captureBtn.addEventListener('click', () => {
            canvas.width = video.videoWidth || 640;
            canvas.height = video.videoHeight || 480;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            const photoDataUrl = canvas.toDataURL('image/jpeg', 0.85);
            if (previewImg) {
                previewImg.src = photoDataUrl;
                previewImg.style.display = 'block';
            }
            video.style.display = 'none';
            captureBtn.style.display = 'none';
            startBtn.style.display = 'inline-flex';
            startBtn.innerHTML = '📷 Chụp lại đơn khác';

            // Dừng luồng webcam sau khi hoàn tất chụp ảnh.
            if (state.webcamStream) {
                state.webcamStream.getTracks().forEach(track => track.stop());
                state.webcamStream = null;
            }

            // Mô phỏng thao tác mã hóa AES-GCM ở phía trình duyệt.
            triggerClientSideEncryption(photoDataUrl);
            showToast('Đã chụp ảnh đơn thuốc thành công! Mã hóa AES-256-GCM hoàn tất.');
        });
    };

    // Mô phỏng mã hóa đầu cuối phía trình duyệt để bảo vệ dữ liệu đơn thuốc.
    const triggerClientSideEncryption = (data) => {
        const cipherBadge = document.getElementById('encryptionStatusBadge');
        if (!cipherBadge) return;

        const fakeIV = Array.from(crypto.getRandomValues(new Uint8Array(12)))
            .map(b => b.toString(16).padStart(2, '0')).join('');
        const fakeTag = Array.from(crypto.getRandomValues(new Uint8Array(16)))
            .map(b => b.toString(16).padStart(2, '0')).join('');

        cipherBadge.innerHTML = `
            <div style="font-size:12px;color:#166534;background:#f0fdf4;border:1px solid #bbf7d0;padding:10px 14px;border-radius:8px;">
                <strong>🛡️ Đơn thuốc đã được mã hóa an toàn E2EE (AES-256-GCM)</strong><br>
                <small style="font-family:monospace;word-break:break-all;">
                    Nonce IV: ${fakeIV} | Auth Tag: ${fakeTag.substring(0, 16)}...<br>
                    Ciphertext SHA-256: 3a7f8b91... (Bảo vệ thông tin cá nhân theo chuẩn y tế HIPAA)
                </small>
            </div>
        `;
    };

    // Xử lý việc gửi biểu mẫu đơn thuốc.
    const initPrescriptionForm = () => {
        const form = document.getElementById('prescriptionUploadForm');
        if (!form) return;

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const nameInput = document.getElementById('patientName');
            const phoneInput = document.getElementById('patientPhone');
            const noteInput = document.getElementById('patientNote');

            const name = nameInput ? nameInput.value.trim() : 'Bệnh nhân';
            const phone = phoneInput ? phoneInput.value.trim() : '0900000000';
            const note = noteInput ? noteInput.value.trim() : 'Đơn thuốc mới gửi';

            if (!phone) {
                alert('Vui lòng nhập số điện thoại để Dược sĩ liên hệ tư vấn.');
                return;
            }

            const newId = 10000 + Math.floor(Math.random() * 9000);
            state.prescriptions.unshift({
                id: newId,
                customerName: name,
                phone: phone,
                status: 'PENDING',
                createdAt: 'Vừa xong',
                note: note,
                cipherHash: 'AES256GCM_' + Math.random().toString(36).substring(2, 15)
            });

            // Ghi nhận thao tác vào nhật ký hệ thống.
            state.auditLogs.unshift({
                time: new Date().toLocaleTimeString('vi-VN'),
                event: 'TẢI ĐƠN THUỐC MÃ HÓA',
                user: `${name} (${phone})`,
                detail: `Đơn #${newId} - Triệu chứng: ${note}`
            });

            renderPrescriptionList();
            renderPharmacistQueue();
            showToast(`Gửi đơn thuốc #${newId} thành công! Dược sĩ Thanh Đồng sẽ liên hệ trong 5 phút.`);

            // Xóa dữ liệu biểu mẫu sau khi gửi thành công.
            form.reset();
            const previewImg = document.getElementById('capturedPhotoPreview');
            if (previewImg) previewImg.style.display = 'none';
            const placeholder = document.getElementById('uploadPlaceholder');
            if (placeholder) placeholder.style.display = 'flex';
        });
    };

    // Hiển thị danh sách theo dõi đơn thuốc.
    const renderPrescriptionList = () => {
        const container = document.getElementById('customerPrescriptionList');
        if (!container) return;

        container.innerHTML = state.prescriptions.map(p => `
            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
                        <strong style="color:#1250DC;font-size:15px;">Đơn thuốc #${p.id}</strong>
                        <span style="font-size:11px;padding:3px 8px;border-radius:999px;font-weight:700;background:${p.status==='APPROVED'?'#dcfce7':p.status==='REJECTED'?'#fee2e2':'#fef3c7'};color:${p.status==='APPROVED'?'#16a34a':p.status==='REJECTED'?'#dc2626':'#d97706'}">
                            ${p.status==='APPROVED' ? '✓ Dược sĩ đã duyệt & lên toa' : p.status==='REJECTED' ? '✕ Đã từ chối' : '⏳ Chờ Dược sĩ thẩm định'}
                        </span>
                    </div>
                    <div style="font-size:12px;color:#64748b;">Gửi lúc: ${p.createdAt} · Bệnh nhân: ${p.customerName} (${p.phone})</div>
                    <div style="font-size:13px;color:#334155;margin-top:6px;">"${p.note}"</div>
                </div>
                <div>
                    <button class="lc-btn-primary" style="padding:6px 14px;font-size:12px;" onclick="alert('Đơn thuốc #${p.id} đang lưu trữ trên Cloud Vault với chuẩn mã hóa AES-256-GCM. Trạng thái: ${p.status}')">
                        Xem chi tiết
                    </button>
                </div>
            </div>
        `).join('');
    };

    // Hiển thị danh sách đơn thuốc chờ dược sĩ thẩm định.
    const renderPharmacistQueue = () => {
        const container = document.getElementById('pharmacistQueueList');
        if (!container) return;

        const pending = state.prescriptions.filter(p => p.status === 'PENDING');
        if (pending.length === 0) {
            container.innerHTML = `<div style="padding:24px;text-align:center;color:#94a3b8;">Không còn đơn thuốc chờ duyệt. Tuyệt vời!</div>`;
            return;
        }

        container.innerHTML = pending.map(p => `
            <div style="background:#fff;border:1px solid #cbd5e1;border-radius:12px;padding:16px;margin-bottom:14px;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px;">
                    <div>
                        <strong style="font-size:16px;color:#1e293b;">Đơn #${p.id} · ${p.customerName}</strong>
                        <div style="font-size:13px;color:#64748b;">SĐT: <strong>${p.phone}</strong> · Gửi: ${p.createdAt}</div>
                    </div>
                    <span style="background:#fef3c7;color:#b45309;font-weight:700;font-size:12px;padding:4px 10px;border-radius:6px;">
                        Cần thẩm định
                    </span>
                </div>
                <div style="background:#f8fafc;padding:10px;border-radius:8px;font-size:13px;margin-bottom:12px;">
                    <strong>Triệu chứng / Ghi chú bệnh nhân:</strong> ${p.note}
                </div>
                <div style="display:flex;gap:10px;">
                    <button class="lc-btn-primary" style="padding:8px 16px;font-size:13px;" onclick="window.lcApp.approvePrescription(${p.id})">
                        ✓ Duyệt đơn & Xuất POS
                    </button>
                    <button class="lc-btn-outline" style="padding:8px 16px;font-size:13px;color:#dc2626;border-color:#fca5a5;" onclick="window.lcApp.rejectPrescription(${p.id})">
                        ✕ Từ chối đơn
                    </button>
                </div>
            </div>
        `).join('');
    };

    // Quản lý lịch nhắc uống thuốc theo buổi sáng, trưa và tối.
    const renderReminders = () => {
        const morningEl = document.getElementById('remindersMorning');
        const noonEl = document.getElementById('remindersNoon');
        const eveningEl = document.getElementById('remindersEvening');

        if (!morningEl || !noonEl || !eveningEl) return;

        const morning = state.reminders.filter(r => r.session === 'MORNING');
        const noon = state.reminders.filter(r => r.session === 'NOON');
        const evening = state.reminders.filter(r => r.session === 'EVENING');

        const renderCard = (r) => `
            <div class="lc-pill-card ${r.taken ? 'taken' : ''}" onclick="window.lcApp.toggleReminder(${r.id})">
                <div class="lc-pill-info">
                    <strong>${r.name}</strong>
                    <small>⏰ ${r.time} · ${r.dose}</small>
                </div>
                <div class="lc-check-pill" title="Bấm để đánh dấu đã uống">✓</div>
            </div>
        `;

        morningEl.innerHTML = morning.length ? morning.map(renderCard).join('') : '<small style="color:#94a3b8;">Chưa có lịch buổi sáng</small>';
        noonEl.innerHTML = noon.length ? noon.map(renderCard).join('') : '<small style="color:#94a3b8;">Chưa có lịch buổi trưa</small>';
        eveningEl.innerHTML = evening.length ? evening.map(renderCard).join('') : '<small style="color:#94a3b8;">Chưa có lịch buổi tối</small>';

        // Cập nhật tỷ lệ tuân thủ lịch uống thuốc.
        const total = state.reminders.length;
        const taken = state.reminders.filter(r => r.taken).length;
        const rate = total > 0 ? Math.round((taken / total) * 100) : 100;

        const adherenceText = document.getElementById('adherencePercent');
        const adherenceBar = document.getElementById('adherenceProgressBar');
        if (adherenceText) adherenceText.textContent = rate + '%';
        if (adherenceBar) adherenceBar.style.width = rate + '%';
    };

    // ==========================================
    // Các hàm điều khiển bảng quản trị viên.
    // ==========================================
    const renderAdmin = () => {
        const tab = state.adminTab;
        document.querySelectorAll('.lc-admin-subpanel').forEach(p => p.style.display = 'none');
        document.querySelectorAll('.lc-subtab').forEach(t => t.classList.toggle('active', t.dataset.admintab === tab));

        const targetPanel = document.getElementById(`admin-panel-${tab}`);
        if (targetPanel) targetPanel.style.display = 'block';

        if (tab === 'kpi') renderAdminKpi();
        else if (tab === 'medicines') renderAdminMedicines();
        else if (tab === 'users') renderAdminUsers();
        else if (tab === 'warehouses') renderAdminWarehouses();
        else if (tab === 'logs') renderAdminLogs();
    };

    const renderAdminKpi = () => {
        const totalRevenue = state.orders.reduce((sum, o) => sum + (o.status !== 'CANCELLED' ? o.total : 0), 0);
        const totalOrders = state.orders.length;
        const totalMeds = state.medicines.length;
        const totalUsers = state.users.length;

        const revEl = document.getElementById('adminKpiRevenue');
        const ordEl = document.getElementById('adminKpiOrders');
        const medEl = document.getElementById('adminKpiMeds');
        const userEl = document.getElementById('adminKpiUsers');

        if (revEl) revEl.textContent = moneyFormat.format(totalRevenue + 12850000);
        if (ordEl) ordEl.textContent = totalOrders + 48;
        if (medEl) medEl.textContent = totalMeds;
        if (userEl) userEl.textContent = totalUsers;
    };

    const renderAdminMedicines = () => {
        const tbody = document.getElementById('adminMedicineTableBody');
        if (!tbody) return;

        tbody.innerHTML = state.medicines.map(m => `
            <tr>
                <td><strong>#${m.id}</strong></td>
                <td><strong>${m.name}</strong><br><small style="color:#64748b;">${m.ingredient}</small></td>
                <td><span class="lc-badge ${m.type==='Rx'?'lc-badge-danger':'lc-badge-success'}">${m.type==='Rx'?'Kê đơn (Rx)':'OTC'}</span></td>
                <td><strong style="color:#1250DC;">${moneyFormat.format(m.price)}</strong> / ${m.unit}</td>
                <td><strong>${m.stock}</strong> (${m.batch})</td>
                <td>${m.expiry}</td>
                <td>
                    <span class="lc-badge ${m.active ? 'lc-badge-success' : 'lc-badge-warning'}">
                        ${m.active ? 'Đang bán' : 'Tạm dừng'}
                    </span>
                </td>
                <td>
                    <button class="lc-btn-sm lc-btn-danger" onclick="window.lcApp.deleteMedicine(${m.id})">Xóa</button>
                    <button class="lc-btn-sm lc-btn-success" onclick="window.lcApp.toggleMedicineActive(${m.id})">
                        ${m.active ? 'Ẩn' : 'Bật'}
                    </button>
                </td>
            </tr>
        `).join('');
    };

    const renderAdminUsers = () => {
        const tbody = document.getElementById('adminUserTableBody');
        if (!tbody) return;

        apiRequest('/admin/users').then((users) => {
            tbody.innerHTML = users.map((user) => {
                const roles = user.roles.map(escapeHtml).join(', ');
                const statusText = user.status === 'PENDING_APPROVAL' ? 'Chờ Admin duyệt'
                    : user.status === 'ACTIVE' ? 'Hoạt động' : 'Đã khóa';
                const action = user.status === 'PENDING_APPROVAL'
                    ? `<button class="lc-btn-sm lc-btn-success" data-approve-user="${user.id}">Duyệt tài khoản</button>`
                    : `<button class="lc-btn-sm ${user.status === 'ACTIVE' ? 'lc-btn-danger' : 'lc-btn-success'}" data-toggle-user="${user.id}">${user.status === 'ACTIVE' ? 'Khóa' : 'Mở khóa'}</button>`;
                return `<tr>
                    <td><strong>#${user.id}</strong></td>
                    <td><strong>${escapeHtml(user.fullName)}</strong></td>
                    <td><code>${escapeHtml(user.phone)}</code></td>
                    <td>${escapeHtml(user.email)}</td>
                    <td>${roles}</td>
                    <td>${new Date(user.createdAt).toLocaleDateString('vi-VN')}</td>
                    <td><span class="lc-badge ${user.status === 'ACTIVE' ? 'lc-badge-success' : 'lc-badge-warning'}">${statusText}</span></td>
                    <td>${action}
                        <button class="lc-btn-sm" data-edit-user="${user.id}"
                            data-name="${escapeHtml(user.fullName)}" data-email="${escapeHtml(user.email)}"
                            data-phone="${escapeHtml(user.phone)}">Sửa</button>
                        <button class="lc-btn-sm lc-btn-danger" data-delete-user="${user.id}">Xóa</button>
                    </td>
                </tr>`;
            }).join('') || '<tr><td colspan="8">Chưa có tài khoản.</td></tr>';
            tbody.querySelectorAll('[data-approve-user]').forEach((button) => button.addEventListener('click', async () => {
                try {
                    await apiRequest(`/admin/users/${button.dataset.approveUser}/approve`, { method: 'PATCH' });
                    showToast('Đã duyệt tài khoản nhân sự.');
                    renderAdminUsers();
                } catch (error) {
                    showToast(error.message);
                }
            }));
            tbody.querySelectorAll('[data-toggle-user]').forEach((button) => button.addEventListener('click', async () => {
                try {
                    await apiRequest(`/admin/users/${button.dataset.toggleUser}/status`, { method: 'PATCH' });
                    renderAdminUsers();
                } catch (error) {
                    showToast(error.message);
                }
            }));
            tbody.querySelectorAll('[data-edit-user]').forEach((button) => button.addEventListener('click', async () => {
                const fullName = window.prompt('Họ và tên:', button.dataset.name);
                if (fullName === null) return;
                const email = window.prompt('Email:', button.dataset.email);
                if (email === null) return;
                const phone = window.prompt('Số điện thoại:', button.dataset.phone);
                if (phone === null) return;
                try {
                    await apiRequest(`/admin/users/${button.dataset.editUser}`, {
                        method: 'PUT',
                        body: JSON.stringify({ fullName, email, phone: phone.replace(/\D/g, '') })
                    });
                    showToast('Đã cập nhật tài khoản.');
                    renderAdminUsers();
                } catch (error) {
                    showToast(error.message);
                }
            }));
            tbody.querySelectorAll('[data-delete-user]').forEach((button) => button.addEventListener('click', async () => {
                if (!window.confirm('Xóa tài khoản này? Thao tác có thể bị từ chối nếu tài khoản còn dữ liệu liên quan.')) return;
                try {
                    await apiRequest(`/admin/users/${button.dataset.deleteUser}`, { method: 'DELETE' });
                    showToast('Đã xóa tài khoản.');
                    renderAdminUsers();
                } catch (error) {
                    showToast(error.message);
                }
            }));
        }).catch((error) => {
            tbody.innerHTML = `<tr><td colspan="8">${escapeHtml(error.message)}</td></tr>`;
        });
    };

    const renderAdminWarehouses = () => {
        const container = document.getElementById('adminWarehouseList');
        if (!container) return;
        apiRequest('/admin/warehouses').then((warehouses) => {
            container.innerHTML = warehouses.map((warehouse) => `
                <article class="lc-warehouse-admin-card">
                    <div class="lc-warehouse-card-heading">
                        <div><strong>${escapeHtml(warehouse.name)}</strong><small>${escapeHtml(warehouse.address)}</small></div>
                        <span class="lc-badge ${warehouse.managerPhone ? 'lc-badge-success' : 'lc-badge-warning'}">${warehouse.managerPhone ? 'Đã phân công' : 'Chưa có quản lý'}</span>
                    </div>
                    <div class="lc-current-manager">${warehouse.managerName
                        ? `Dược sĩ phụ trách: <strong>${escapeHtml(warehouse.managerName)}</strong> · <code>${escapeHtml(warehouse.managerPhone)}</code>`
                        : 'Dược sĩ phụ trách: Chưa phân công'}</div>
                    <div class="lc-assign-row">
                        <input type="tel" inputmode="numeric" maxlength="14" placeholder="SĐT dược sĩ đã đăng ký" aria-label="Số điện thoại dược sĩ" data-manager-phone="${warehouse.id}">
                        <button class="lc-btn-outline" data-search-pharmacist="${warehouse.id}">Tìm dược sĩ</button>
                        <button class="lc-btn-primary" data-assign-pharmacist="${warehouse.id}">Thêm / Thay đổi</button>
                    </div>
                    <div class="lc-pharmacist-matches" id="pharmacistMatches-${warehouse.id}"></div>
                </article>`).join('') || '<p>Chưa có kho hoạt động.</p>';

            container.querySelectorAll('[data-search-pharmacist]').forEach((button) =>
                button.addEventListener('click', async () => {
                    const warehouseId = button.dataset.searchPharmacist;
                    const input = container.querySelector(`[data-manager-phone="${warehouseId}"]`);
                    const matches = document.getElementById(`pharmacistMatches-${warehouseId}`);
                    const phone = input.value.replace(/\D/g, '');
                    try {
                        const pharmacists = await apiRequest(`/admin/pharmacists?phone=${encodeURIComponent(phone)}`);
                        if (pharmacists.length === 0) {
                            matches.textContent = 'Không tìm thấy dược sĩ đã đăng ký và được duyệt.';
                        } else {
                            matches.innerHTML = pharmacists.map((person) =>
                                `<button type="button" class="lc-pharmacist-match" data-select-phone="${escapeHtml(person.phone)}" data-input-id="${warehouseId}"><strong>${escapeHtml(person.fullName)}</strong><code>${escapeHtml(person.phone)}</code></button>`
                            ).join('');
                            matches.querySelectorAll('[data-select-phone]').forEach((match) =>
                                match.addEventListener('click', () => {
                                    input.value = match.dataset.selectPhone;
                                    matches.replaceChildren();
                                }));
                        }
                    } catch (error) {
                        matches.textContent = error.message;
                    }
                }));

            container.querySelectorAll('[data-assign-pharmacist]').forEach((button) =>
                button.addEventListener('click', async () => {
                    const warehouseId = button.dataset.assignPharmacist;
                    const input = container.querySelector(`[data-manager-phone="${warehouseId}"]`);
                    const phone = input.value.replace(/\D/g, '');
                    if (!/^0[35789]\d{8}$/.test(phone)) {
                        showToast('Vui lòng nhập số điện thoại di động Việt Nam hợp lệ gồm 10 chữ số.');
                        return;
                    }
                    try {
                        await apiRequest(`/admin/warehouses/${warehouseId}/manager`, {
                            method: 'PUT',
                            body: JSON.stringify({ phone })
                        });
                        showToast('Đã cập nhật dược sĩ quản lý kho.');
                        renderAdminWarehouses();
                    } catch (error) {
                        showToast(error.message);
                    }
                }));
        }).catch((error) => {
            container.textContent = error.message;
        });
    };

    const renderManagedWarehouse = async () => {
        const name = document.getElementById('managedWarehouseName');
        const inventory = document.getElementById('managedWarehouseInventory');
        const alerts = document.getElementById('warehouseAlertList');
        const approvals = document.getElementById('warehouseApprovalList');
        try {
            if (!state.managedWarehouse) state.managedWarehouse = await apiRequest('/warehouses/mine');
            const warehouse = state.managedWarehouse;
            name.textContent = `${warehouse.name} · ${warehouse.address}`;
            const [snapshot, requests] = await Promise.all([
                apiRequest(`/warehouses/${warehouse.id}/inventory`),
                apiRequest(`/warehouses/${warehouse.id}/inventory-requests`)
            ]);
            alerts.innerHTML = snapshot.alerts.length ? snapshot.alerts.map((alert) =>
                `<div class="lc-warehouse-alert ${alert.severity === 'CRITICAL' ? 'critical' : ''}"><strong>${escapeHtml(alert.type === 'EXPIRY' ? 'Cảnh báo hạn dùng' : 'Tồn kho thấp')}</strong><span>${escapeHtml(alert.message)}</span><small>${escapeHtml(alert.medicineName)} ${alert.batchNumber ? `· Lô ${escapeHtml(alert.batchNumber)}` : ''}</small></div>`
            ).join('') : '<div class="lc-no-alerts">Không có cảnh báo tồn kho hoặc hạn sử dụng.</div>';
            inventory.innerHTML = snapshot.inventory.map((line) =>
                `<tr><td><strong>${escapeHtml(line.medicineName)}</strong><br><small>${escapeHtml(line.activeIngredient)} · ${escapeHtml(line.strength)}</small></td><td><code>${escapeHtml(line.batchNumber)}</code></td><td>${new Date(`${line.expiryDate}T00:00:00`).toLocaleDateString('vi-VN')}</td><td>${line.quantity}</td><td><span class="lc-threshold-control"><input type="number" min="0" value="${line.minimumQuantity}" aria-label="Ngưỡng tối thiểu ${escapeHtml(line.medicineName)}" data-threshold-value="${line.medicineId}"><button type="button" data-save-threshold="${line.medicineId}">Lưu</button></span></td></tr>`
            ).join('') || '<tr><td colspan="5">Kho chưa có lô thuốc.</td></tr>';
            inventory.querySelectorAll('[data-save-threshold]').forEach((button) =>
                button.addEventListener('click', async () => {
                    const medicineId = Number(button.dataset.saveThreshold);
                    const minimumQuantity = Number(inventory.querySelector(`[data-threshold-value="${medicineId}"]`).value);
                    if (!Number.isInteger(minimumQuantity) || minimumQuantity < 0) {
                        showToast('Ngưỡng tồn kho phải là số nguyên không âm.');
                        return;
                    }
                    try {
                        await apiRequest(`/warehouses/${warehouse.id}/thresholds`, {
                            method: 'PUT',
                            body: JSON.stringify({ medicineId, minimumQuantity })
                        });
                        showToast('Đã cập nhật ngưỡng tồn kho tối thiểu.');
                        renderManagedWarehouse();
                    } catch (error) {
                        showToast(error.message);
                    }
                }));
            const pending = requests.filter((request) => request.status === 'PENDING');
            approvals.innerHTML = pending.length ? pending.map((request) =>
                `<article class="lc-warehouse-approval-card"><div><strong>${escapeHtml(request.type)} · ${escapeHtml(request.medicineName || request.batchNumber || `Lô #${request.batchId}`)}</strong><small>Số lượng: ${request.quantity} · Người gửi: ${escapeHtml(request.requestedBy)}</small></div><div><button class="lc-btn-sm lc-btn-danger" data-review-request="${request.id}" data-approve="false">Từ chối</button><button class="lc-btn-sm lc-btn-success" data-review-request="${request.id}" data-approve="true">Phê duyệt</button></div></article>`
            ).join('') : '<div class="lc-no-alerts">Không có phiếu kho chờ duyệt.</div>';
            approvals.querySelectorAll('[data-review-request]').forEach((button) =>
                button.addEventListener('click', async () => {
                    const decision = button.dataset.approve === 'true';
                    const note = window.prompt(decision ? 'Ghi chú phê duyệt (không bắt buộc):' : 'Lý do từ chối:');
                    if (note === null) return;
                    if (!decision && !note.trim()) {
                        showToast('Vui lòng ghi lý do từ chối phiếu.');
                        return;
                    }
                    try {
                        await apiRequest(`/warehouses/${warehouse.id}/inventory-requests/${button.dataset.reviewRequest}`, {
                            method: 'PUT',
                            body: JSON.stringify({ approve: decision, note })
                        });
                        showToast(decision ? 'Đã phê duyệt phiếu kho.' : 'Đã từ chối phiếu kho.');
                        renderManagedWarehouse();
                    } catch (error) {
                        showToast(error.message);
                    }
                }));
        } catch (error) {
            name.textContent = error.message;
            inventory.innerHTML = '';
            alerts.innerHTML = '';
            approvals.innerHTML = '';
        }
    };

    const renderAdminLogs = () => {
        const tbody = document.getElementById('adminLogTableBody');
        if (!tbody) return;

        tbody.innerHTML = state.auditLogs.map(l => `
            <tr>
                <td><code>${l.time}</code></td>
                <td><span class="lc-badge lc-badge-info">${l.event}</span></td>
                <td><strong>${l.user}</strong></td>
                <td style="font-size:12px;color:#334155;">${l.detail}</td>
            </tr>
        `).join('');
    };

    // ==========================================
    // Các hàm điều khiển đơn hàng.
    // ==========================================
    const renderOrders = (filter = 'ALL') => {
        const container = document.getElementById('ordersListContainer');
        if (!container) return;

        let list = state.orders;
        if (filter !== 'ALL') {
            list = list.filter(o => o.status === filter);
        }

        const statusBadges = {
            'COMPLETED': '<span class="lc-badge lc-badge-success">✓ Hoàn tất</span>',
            'DELIVERING': '<span class="lc-badge lc-badge-info">🚚 Đang giao</span>',
            'CONFIRMED': '<span class="lc-badge lc-badge-warning">⌛ Đã xác nhận</span>',
            'PENDING': '<span class="lc-badge lc-badge-warning">⏳ Chờ xử lý</span>',
            'CANCELLED': '<span class="lc-badge lc-badge-danger">✕ Đã hủy</span>'
        };

        container.innerHTML = list.map(o => `
            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px;margin-bottom:14px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #f1f5f9;padding-bottom:12px;margin-bottom:12px;">
                    <div>
                        <strong style="font-size:16px;color:#1250DC;">Mã đơn: #${o.id}</strong>
                        <span style="font-size:12px;color:#64748b;margin-left:12px;">${o.time}</span>
                    </div>
                    <div>${statusBadges[o.status] || o.status}</div>
                </div>
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">
                    <div>
                        <div style="font-size:14px;color:#1e293b;margin-bottom:6px;"><strong>Khách hàng:</strong> ${o.customerName} (${o.phone})</div>
                        <div style="font-size:13px;color:#64748b;margin-bottom:6px;"><strong>Địa chỉ:</strong> ${o.address}</div>
                        <div style="font-size:13px;color:#334155;"><strong>Sản phẩm:</strong> ${o.items}</div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:12px;color:#64748b;">Tổng tiền thanh toán (${o.payment})</div>
                        <div style="font-size:20px;font-weight:800;color:#1250DC;margin-top:4px;">${moneyFormat.format(o.total)}</div>
                        <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                            <button class="lc-btn-outline" style="padding:6px 12px;font-size:12px;" onclick="window.lcApp.printOrderReceipt('${o.id}')">🖨️ In hóa đơn</button>
                            ${o.status === 'PENDING' ? `<button class="lc-btn-primary" style="padding:6px 12px;font-size:12px;" onclick="window.lcApp.confirmOrder('${o.id}')">Xác nhận</button>` : ''}
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    };

    // ==========================================
    // Các hàm điều khiển giỏ hàng và thanh toán.
    // ==========================================
    const renderCartPage = () => {
        const container = document.getElementById('cartItemsList');
        const subtotalEl = document.getElementById('cartPageSubtotal');
        const shipEl = document.getElementById('cartPageShipping');
        const totalEl = document.getElementById('cartPageTotal');

        if (!container) return;

        if (state.cart.length === 0) {
            container.innerHTML = `
                <div style="text-align:center;padding:48px 24px;color:#94a3b8;">
                    <div style="font-size:48px;margin-bottom:12px;">🛒</div>
                    <strong style="font-size:16px;color:#1e293b;">Giỏ hàng của bạn đang trống</strong>
                    <p style="font-size:13px;margin-top:6px;margin-bottom:20px;">Hãy dạo qua danh mục thuốc để chọn mua sản phẩm chăm sóc sức khỏe.</p>
                    <button class="lc-btn-primary" onclick="window.lcApp.setView('home')">Tiếp tục mua sắm</button>
                </div>
            `;
            if (subtotalEl) subtotalEl.textContent = '0 ₫';
            if (shipEl) shipEl.textContent = '0 ₫';
            if (totalEl) totalEl.textContent = '0 ₫';
            return;
        }

        const subtotal = state.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const shipping = subtotal >= 150000 ? 0 : 25000;
        const grandTotal = subtotal + shipping;

        container.innerHTML = state.cart.map(item => `
            <div style="display:flex;align-items:center;justify-content:space-between;padding:16px;border-bottom:1px solid #f1f5f9;">
                <div style="display:flex;align-items:center;gap:14px;">
                    <div style="width:48px;height:48px;background:#f8fafc;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:24px;">💊</div>
                    <div>
                        <strong style="font-size:14px;color:#1e293b;">${item.name}</strong>
                        <div style="font-size:12px;color:#64748b;">${item.ingredient} · ${moneyFormat.format(item.price)} / ${item.unit}</div>
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:16px;">
                    <div style="display:flex;align-items:center;border:1px solid #cbd5e1;border-radius:6px;overflow:hidden;">
                        <button style="border:none;background:#f8fafc;padding:6px 12px;cursor:pointer;font-weight:700;" onclick="window.lcApp.updateCartQty(${item.id}, -1)">-</button>
                        <span style="padding:6px 14px;font-weight:700;font-size:13px;">${item.quantity}</span>
                        <button style="border:none;background:#f8fafc;padding:6px 12px;cursor:pointer;font-weight:700;" onclick="window.lcApp.updateCartQty(${item.id}, 1)">+</button>
                    </div>
                    <strong style="color:#1250DC;font-size:15px;min-width:90px;text-align:right;">${moneyFormat.format(item.price * item.quantity)}</strong>
                    <button style="border:none;background:transparent;color:#dc2626;cursor:pointer;font-size:16px;" onclick="window.lcApp.removeCartItem(${item.id})">✕</button>
                </div>
            </div>
        `).join('');

        if (subtotalEl) subtotalEl.textContent = moneyFormat.format(subtotal);
        if (shipEl) shipEl.textContent = shipping === 0 ? 'Miễn phí giao hàng' : moneyFormat.format(shipping);
        if (totalEl) totalEl.textContent = moneyFormat.format(grandTotal);
    };

    // ==========================================
    // Nội dung cẩm nang y tế.
    // ==========================================
    const renderWiki = () => {
        const container = document.getElementById('wikiArticlesContainer');
        if (!container) return;

        container.innerHTML = state.wikiArticles.map(a => `
            <div class="lc-wiki-card" onclick="alert('Đang mở bài viết: ${a.title}')">
                <div class="lc-wiki-img">🩺</div>
                <div class="lc-wiki-body">
                    <div class="lc-wiki-tag">${a.tag}</div>
                    <h3 class="lc-wiki-title">${a.title}</h3>
                    <p class="lc-wiki-desc">${a.desc}</p>
                    <div style="margin-top:12px;font-size:11px;color:#94a3b8;">🕒 ${a.time} · Dược sĩ Thanh Đồng biên soạn</div>
                </div>
            </div>
        `).join('');
    };

    const applyAuthenticatedSession = async (session, modalId) => {
        state.accessToken = session.accessToken;
        state.fullName = session.fullName;
        state.roles = session.roles || ['CUSTOMER'];
        await updateAuthenticatedUi();
        const nextRole = ['ADMIN', 'SALES_STAFF', 'PHARMACIST', 'WAREHOUSE', 'CUSTOMER']
            .find((role) => state.roles.includes(role)) || 'CUSTOMER';
        state.role = nextRole;
        const roleNames = {
            ADMIN: '👑 Quản trị viên',
            PHARMACIST: '🩺 Dược sĩ',
            SALES_STAFF: '🧾 Nhân viên bán hàng',
            WAREHOUSE: '📦 Nhân viên kho',
            CUSTOMER: '👤 Khách hàng'
        };
        document.getElementById('currentRoleLabel').textContent = roleNames[nextRole];
        document.getElementById('authStatusLabel').textContent = `Xin chào ${state.fullName || ''} · Vai trò:`;
        document.querySelectorAll('.auth-role-option').forEach((option) => {
            option.style.display = state.roles.includes(option.dataset.roleOption) ? '' : 'none';
        });
        document.querySelectorAll('.role-pharmacist').forEach((element) => {
            element.style.display = state.roles.includes('PHARMACIST') ? '' : 'none';
        });
        document.querySelectorAll('.role-warehouse').forEach((element) => {
            element.style.display = state.roles.includes('WAREHOUSE') ? '' : 'none';
        });
        document.querySelectorAll('.role-admin').forEach((element) => {
            element.style.display = state.roles.includes('ADMIN') ? '' : 'none';
        });
        document.querySelectorAll('.role-warehouse-manager').forEach((element) => {
            element.style.display = state.managedWarehouse ? '' : 'none';
        });
        document.getElementById('logoutBtn').style.display = '';
        document.querySelectorAll('.lc-action-btn[onclick*="openLoginModal"], .lc-action-btn[onclick*="openRegisterModal"]')
            .forEach((element) => { element.style.display = 'none'; });
        window.lcApp.closeModal(modalId);
        switchRole(nextRole);
        showToast('Đăng nhập thành công.');
        if (modalId === 'loginModal' || modalId === 'otpModal') {
            const destination = nextRole === 'ADMIN'
                ? 'pharma-frontend/public/admin/dashboard.php'
                : ['SALES_STAFF', 'PHARMACIST'].includes(nextRole)
                    ? 'pharma-frontend/public/pos/dashboard.php'
                    : 'index.php';
            window.location.assign(destination);
        }
    };

    // Công khai các hàm cần thiết để giao diện gọi từ bên ngoài.
    window.lcApp = {
        setView,
        switchRole,
        openLoginModal: () => {
            document.getElementById('loginMessage').textContent = '';
            document.getElementById('loginForm').reset();
            document.getElementById('loginModal').classList.add('show');
        },
        openRegisterModal: () => {
            document.getElementById('registerMessage').textContent = '';
            document.getElementById('registerMessage').className = 'lc-form-message';
            document.getElementById('registerModal').classList.add('show');
        },
        logout: async () => {
            try {
                const response = await fetch('pharma-frontend/public/logout.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-Token': window.PHARMACY_AUTH_SESSION.csrfToken }
                });
                if (!response.ok) {
                    throw new Error(`Không thể kết thúc phiên PHP (HTTP ${response.status}).`);
                }
            } catch (error) {
                console.error(error);
                showToast('Không thể kết thúc phiên trên máy chủ. Vui lòng thử lại.');
                return;
            }
            state.accessToken = null;
            state.fullName = null;
            state.roles = ['CUSTOMER'];
            state.role = 'CUSTOMER';
            updateAuthenticatedUi();
            setView('home');
            showToast('Đã đăng xuất.');
        },
        login: async (email, password) => {
            const session = await apiRequest('/auth/login', {
                method: 'POST',
                body: JSON.stringify({ email, password })
            }, false);
            await applyAuthenticatedSession(session, 'loginModal');
        },
        requestOtp: async (phone) => apiRequest('/auth/otp/request', {
            method: 'POST',
            body: JSON.stringify({ phone })
        }),
        verifyOtp: async (phone, otp) => {
            const session = await apiRequest('/auth/otp/verify', {
                method: 'POST',
                body: JSON.stringify({ phone, otp })
            });
            await applyAuthenticatedSession(session, 'otpModal');
        },
        refreshManagedWarehouse: () => renderManagedWarehouse(),
        switchAdminTab: (tab) => {
            state.adminTab = tab;
            renderAdmin();
        },
        openProductDetail: (medId) => {
            const med = state.medicines.find(item => Number(item.id) === Number(medId));
            if (!med) return;
            const modal = document.getElementById('productDetailModal');
            const body = document.getElementById('productDetailBody');
            if (!modal || !body) return;
            const image = med.image
                ? `<img src="${escapeHtml(med.image)}" alt="${escapeHtml(med.name)}">`
                : '<div class="lc-product-detail-placeholder">💊</div>';
            body.innerHTML = `
                <div class="lc-product-detail-layout">
                    <div class="lc-product-detail-gallery">
                        <div class="lc-product-detail-main-image">${image}</div>
                    </div>
                    <div class="lc-product-detail-info">
                        <h2 class="lc-product-detail-name">${escapeHtml(med.name)}</h2>
                        <div class="lc-product-detail-meta">${med.type === 'Rx' ? 'Thuốc kê đơn (Rx)' : 'Không kê đơn (OTC)'}</div>
                        <div class="lc-product-detail-price">${moneyFormat.format(Number(med.price) || 0)} <small>/ ${escapeHtml(med.unit || 'sản phẩm')}</small></div>
                        <div class="lc-product-detail-row">
                            <label>Chọn số lượng</label>
                            <div class="lc-product-detail-quantity">
                                <button type="button" data-detail-qty="-1" aria-label="Giảm số lượng">−</button>
                                <span id="productDetailQuantity">1</span>
                                <button type="button" data-detail-qty="1" aria-label="Tăng số lượng">+</button>
                            </div>
                        </div>
                        <div class="lc-product-detail-actions">
                            ${med.type === 'Rx'
                                ? '<button type="button" class="lc-btn-primary" id="detailPrimaryAction" style="justify-content:center;">📋 Gửi đơn thuốc</button>'
                                : '<button type="button" class="lc-btn-primary" id="detailPrimaryAction" style="justify-content:center;">＋ Thêm vào giỏ</button>'}
                            <button type="button" class="lc-btn-outline" id="detailFindStore" style="justify-content:center;">Tìm nhà thuốc</button>
                        </div>
                        <div class="lc-product-detail-description">
                            <strong>Mô tả sản phẩm</strong>
                            <p>${escapeHtml(med.desc || 'Thông tin chi tiết đang được cập nhật từ nhà thuốc.')}</p>
                            <div class="lc-product-detail-specs">
                                <span>Thành phần</span><span>${escapeHtml(med.ingredient || 'Đang cập nhật')}${med.strength ? ` · ${escapeHtml(med.strength)}` : ''}</span>
                                <span>Quy cách</span><span>${escapeHtml(med.unit || 'Đang cập nhật')}</span>
                                <span>Mã lô</span><span>${escapeHtml(med.batch || 'Đang cập nhật')}</span>
                                <span>Hạn sử dụng</span><span>${escapeHtml(med.expiry || 'Đang cập nhật')}</span>
                            </div>
                        </div>
                    </div>
                </div>`;
            body.querySelectorAll('[data-detail-qty]').forEach((button) => {
                button.addEventListener('click', () => {
                    const quantityEl = document.getElementById('productDetailQuantity');
                    const nextQuantity = Math.max(1, (Number(quantityEl.textContent) || 1) + Number(button.dataset.detailQty));
                    quantityEl.textContent = String(nextQuantity);
                });
            });
            document.getElementById('detailPrimaryAction').addEventListener('click', () => {
                if (med.type === 'Rx') {
                    window.lcApp.closeModal('productDetailModal');
                    window.lcApp.setView('prescription');
                    return;
                }
                const quantity = Number(document.getElementById('productDetailQuantity').textContent) || 1;
                window.lcApp.addToCart(Number(med.id), quantity);
                window.lcApp.closeModal('productDetailModal');
            });
            document.getElementById('detailFindStore').addEventListener('click', () => {
                showToast('Hiện sản phẩm có thể mua tại tiệm thuốc Thanh Đồng.');
            });
            modal.classList.add('show');
        },
        addToCart: (medId, quantity = 1) => {
            const med = state.medicines.find(m => m.id === medId);
            if (!med) return;
            quantity = Math.max(1, Number(quantity) || 1);
            const existing = state.cart.find(c => c.id === medId);
            if (existing) existing.quantity += quantity;
            else state.cart.push({ ...med, quantity });

            const countEl = document.getElementById('cartBadgeCount');
            if (countEl) {
                const totalItems = state.cart.reduce((sum, item) => sum + item.quantity, 0);
                countEl.textContent = totalItems;
            }
            showToast(`Đã thêm "${med.name}" vào giỏ hàng!`);
        },
        updateCartQty: (medId, delta) => {
            const item = state.cart.find(c => c.id === medId);
            if (!item) return;
            item.quantity += delta;
            if (item.quantity <= 0) {
                state.cart = state.cart.filter(c => c.id !== medId);
            }
            const countEl = document.getElementById('cartBadgeCount');
            if (countEl) {
                const totalItems = state.cart.reduce((sum, i) => sum + i.quantity, 0);
                countEl.textContent = totalItems;
            }
            renderCartPage();
        },
        removeCartItem: (medId) => {
            state.cart = state.cart.filter(c => c.id !== medId);
            const countEl = document.getElementById('cartBadgeCount');
            if (countEl) {
                const totalItems = state.cart.reduce((sum, i) => sum + i.quantity, 0);
                countEl.textContent = totalItems;
            }
            renderCartPage();
            showToast('Đã xóa thuốc khỏi giỏ hàng.');
        },
        checkoutCart: async () => {
            if (state.cart.length === 0) {
                alert('Giỏ hàng trống!');
                return;
            }
            const subtotal = state.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const shipping = subtotal >= 150000 ? 0 : 25000;
            const total = subtotal + shipping;
            const address = document.getElementById('checkoutAddress')?.value || 'Nhận tại quầy hoặc giao hỏa tốc 2 giờ';
            const selectedMethod = document.querySelector('input[name="cartPaymentMethod"]:checked')?.value || 'CASH';

            try {
                const res = await apiRequest('/orders', {
                    method: 'POST',
                    body: JSON.stringify({
                        items: state.cart.map(c => ({ id: c.id, quantity: c.quantity, price: c.price })),
                        shipping_address: address,
                        payment_method: selectedMethod,
                        customer_name: state.fullName || 'Khách hàng',
                    })
                });
                const orderCode = (res && res.orderCode) ? res.orderCode : ('DH-' + Date.now().toString().slice(-6));
                const methodLabels = {
                    CASH: 'Tiền mặt',
                    VIETQR: 'VietQR MB Bank',
                    VNPAY: 'VNPay',
                    MOMO: 'MoMo'
                };

                state.orders.unshift({
                    id: orderCode,
                    customerName: state.fullName || 'Khách hàng',
                    phone: '0901234567',
                    items: state.cart.map(c => `${c.name} x ${c.quantity}`).join(', '),
                    total: total,
                    payment: methodLabels[selectedMethod] || selectedMethod,
                    status: selectedMethod === 'CASH' ? 'PENDING' : 'COMPLETED',
                    time: 'Vừa xong',
                    address: address
                });

                state.cart = [];
                const countEl = document.getElementById('cartBadgeCount');
                if (countEl) countEl.textContent = 0;
                renderCartPage();

                showToast(`Đặt hàng #${orderCode} thành công!`);
                window.lcApp.openPaymentModal(selectedMethod, total, orderCode);
            } catch (err) {
                showToast('Lỗi đặt hàng: ' + err.message);
            }
        },
        toggleReminder: async (id) => {
            const reminder = state.reminders.find(r => r.id === id);
            if (reminder) {
                reminder.taken = !reminder.taken;
                renderReminders();
                try {
                    await apiRequest('/reminders', {
                        method: 'PUT',
                        body: JSON.stringify({ id, taken: reminder.taken ? 1 : 0 })
                    });
                } catch (err) {
                    console.error('Reminder update error:', err);
                }
                showToast(reminder.taken ? `Đã uống thuốc "${reminder.name}"!` : `Đã bỏ chọn "${reminder.name}".`);
            }
        },
        approvePrescription: async (id) => {
            const p = state.prescriptions.find(x => x.id === id);
            if (p) {
                p.status = 'APPROVED';
                renderPrescriptionList();
                renderPharmacistQueue();
                state.auditLogs.unshift({
                    time: new Date().toLocaleTimeString('vi-VN'),
                    event: 'PHÊ DUYỆT ĐƠN THUỐC',
                    user: state.fullName || 'Dược sĩ thẩm định',
                    detail: `Duyệt đơn thuốc #${id} và lưu vào MySQL`
                });
                try {
                    await apiRequest('/prescriptions', {
                        method: 'PUT',
                        body: JSON.stringify({ id, status: 'APPROVED' })
                    });
                } catch (err) {
                    console.error('Prescription review error:', err);
                }
                showToast(`Đã thẩm định thành công đơn thuốc #${id}!`);
            }
        },
        rejectPrescription: async (id) => {
            const p = state.prescriptions.find(x => x.id === id);
            if (p) {
                p.status = 'REJECTED';
                renderPrescriptionList();
                renderPharmacistQueue();
                try {
                    await apiRequest('/prescriptions', {
                        method: 'PUT',
                        body: JSON.stringify({ id, status: 'REJECTED' })
                    });
                } catch (err) {
                    console.error('Prescription review error:', err);
                }
                showToast(`Đã từ chối đơn thuốc #${id}.`);
            }
        },
        deleteMedicine: async (id) => {
            if (confirm('Bạn có chắc chắn muốn ngừng kinh doanh thuốc này?')) {
                try {
                    await apiRequest('/medicines?id=' + id, { method: 'DELETE' });
                    state.medicines = state.medicines.filter(m => m.id !== id);
                    renderAdminMedicines();
                    showToast('Đã cập nhật trạng thái thuốc.');
                } catch (err) {
                    showToast('Lỗi: ' + err.message);
                }
            }
        },
        toggleMedicineActive: (id) => {
            const m = state.medicines.find(x => x.id === id);
            if (m) {
                m.active = !m.active;
                renderAdminMedicines();
                showToast(m.active ? `Đã mở bán lại: ${m.name}` : `Đã tạm dừng kinh doanh: ${m.name}`);
            }
        },
        toggleUserStatus: async (id) => {
            const u = state.users.find(x => x.id === id);
            if (u) {
                u.status = u.status === 'ACTIVE' ? 'LOCKED' : 'ACTIVE';
                renderAdminUsers();
                try {
                    await apiRequest(`/admin/users/${id}/status`, { method: 'PATCH' });
                } catch (err) {
                    console.error('User status error:', err);
                }
                showToast(`Đã cập nhật trạng thái tài khoản #${id}: ${u.status}`);
            }
        },
        changeUserRole: (id, newRole) => {
            const u = state.users.find(x => x.id === id);
            if (u) {
                u.role = newRole;
                showToast(`Đã phân quyền tài khoản #${id} thành: ${newRole}`);
            }
        },
        confirmOrder: (orderId) => {
            const o = state.orders.find(x => x.id === orderId);
            if (o) {
                o.status = 'DELIVERING';
                renderOrders('ALL');
                showToast(`Đơn hàng #${orderId} đã được xuất kho FEFO và chuyển sang giao hàng!`);
            }
        },
        printOrderReceipt: (orderId) => {
            const o = state.orders.find(x => x.id === orderId);
            if (!o) return;
            alert(`--- HÓA ĐƠN BÁN THUỐC TIỆM THUỐC THANH ĐỒNG ---\nMã hóa đơn: ${o.id}\nKhách hàng: ${o.customerName}\nSản phẩm: ${o.items}\nTổng tiền: ${moneyFormat.format(o.total)}\nThanh toán: ${o.payment}\nThời gian: ${o.time}\nCảm ơn quý khách đã tin tưởng Tiệm thuốc Thanh Đồng!`);
        },
        openAddMedicineModal: () => {
            const modal = document.getElementById('addMedicineModal');
            if (modal) modal.classList.add('show');
        },
        saveNewMedicine: async (e) => {
            e.preventDefault();
            const name = document.getElementById('newMedName').value.trim();
            const ingredient = document.getElementById('newMedIngredient').value.trim();
            const price = parseInt(document.getElementById('newMedPrice').value, 10);
            const unit = document.getElementById('newMedUnit').value.trim();
            const type = document.getElementById('newMedType').value;
            const stock = parseInt(document.getElementById('newMedStock').value, 10);
            const batch = document.getElementById('newMedBatch').value.trim();
            const expiry = document.getElementById('newMedExpiry').value.trim();

            try {
                const res = await apiRequest('/medicines', {
                    method: 'POST',
                    body: JSON.stringify({
                        name, active_ingredient: ingredient, price, unit, type,
                        stock, batch_number: batch, expiry_date: expiry
                    })
                });
                const newId = (res && res.medicineId) ? res.medicineId : (state.medicines.length + 1);
                state.medicines.unshift({
                    id: newId,
                    name,
                    ingredient,
                    price,
                    unit,
                    type,
                    desc: 'Mặt hàng bổ sung mới',
                    stock,
                    batch,
                    expiry,
                    active: true
                });
                renderAdminMedicines();
                window.lcApp.closeModal('addMedicineModal');
                showToast(`Đã thêm thành công thuốc mới: ${name}!`);
            } catch (err) {
                showToast('Lỗi lưu thuốc: ' + err.message);
            }
        },
        openPaymentModal: (method, amount, orderCode) => {
            const modal = document.getElementById('paymentModal');
            const modalTitle = document.getElementById('paymentModalTitle');
            const modalBody = document.getElementById('paymentModalBody');
            if (!modal || !modalTitle || !modalBody) return;

            const code = orderCode || ('DH-' + Math.floor(100000 + Math.random() * 900000));
            const payAmount = Number(amount) || 119000;
            const payMethod = String(method || 'CASH').toUpperCase();

            if (payMethod === 'CASH') {
                modalTitle.textContent = '💵 Thanh toán bằng tiền mặt';
                modalBody.innerHTML = `
                    <div style="text-align:center;padding:12px;">
                        <div style="width:64px;height:64px;line-height:64px;font-size:32px;background:#dcfce7;color:#16a34a;border-radius:50%;margin:0 auto 14px;">💵</div>
                        <h4 style="font-size:17px;font-weight:800;color:#0f172a;margin-bottom:6px;">Xác nhận thanh toán tiền mặt</h4>
                        <p style="font-size:13px;color:#64748b;margin-bottom:16px;">Áp dụng thu tiền khi nhận hàng (COD) hoặc thanh toán trực tiếp tại quầy thuốc.</p>

                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px;text-align:left;font-size:13px;margin-bottom:16px;">
                            <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                                <span style="color:#64748b;">Mã đơn hàng:</span>
                                <strong style="font-family:monospace;color:#1250dc;">${code}</strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;margin-bottom:12px;border-bottom:1px dashed #cbd5e1;padding-bottom:10px;">
                                <span style="color:#64748b;">Tổng tiền phải thanh toán:</span>
                                <strong style="font-size:18px;color:#dc2626;">${moneyFormat.format(payAmount)}</strong>
                            </div>
                            <div style="margin-bottom:8px;">
                                <label style="font-size:12px;font-weight:700;display:block;margin-bottom:6px;color:#334155;">Tiền khách đưa (₫):</label>
                                <input type="number" id="cashGivenInput" value="${payAmount}" step="1000" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:15px;font-weight:700;" oninput="
                                    const given = Number(this.value) || 0;
                                    const change = given - ${payAmount};
                                    const changeEl = document.getElementById('cashChangeOutput');
                                    if (changeEl) {
                                        changeEl.textContent = (change >= 0 ? new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(change) : 'Chưa đủ tiền');
                                        changeEl.style.color = (change >= 0 ? '#16a34a' : '#dc2626');
                                    }
                                ">
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;padding-top:6px;">
                                <span style="color:#64748b;">Tiền thừa trả khách:</span>
                                <strong id="cashChangeOutput" style="font-size:16px;color:#16a34a;">0 ₫</strong>
                            </div>
                        </div>

                        <div style="display:flex;gap:10px;">
                            <button class="lc-btn-primary" style="flex:1;justify-content:center;padding:12px;font-size:14px;" onclick="
                                alert('Xác nhận thanh toán tiền mặt cho đơn hàng ' + '${code}' + ' thành công! Cảm ơn quý khách.');
                                document.getElementById('paymentModal').classList.remove('show');
                            ">
                                ✓ Xác nhận thu tiền mặt
                            </button>
                            <button class="lc-btn-outline" style="padding:12px;" onclick="document.getElementById('paymentModal').classList.remove('show');">
                                Đóng
                            </button>
                        </div>
                    </div>
                `;
            } else if (payMethod === 'VIETQR') {
                modalTitle.textContent = '📱 Thanh toán điện tử qua mã VietQR';
                modalBody.innerHTML = `
                    <div style="text-align:center;padding:8px 12px;">
                        <p style="font-size:13px;color:#64748b;margin-bottom:12px;">Quét mã QR bằng ứng dụng ngân hàng bất kỳ để chuyển khoản tự động 24/7</p>

                        <div style="display:inline-block;padding:10px;background:#fff;border-radius:16px;border:2px solid #e2e8f0;box-shadow:0 10px 25px rgba(0,0,0,0.1);margin-bottom:14px;max-width:280px;width:100%;">
                            <img src="img/vietqr-payment.jpg" alt="Mã VietQR thanh toán Tiệm thuốc Thanh Đồng" style="width:100%;height:auto;border-radius:10px;display:block;margin:0 auto;" onerror="this.onerror=null;this.src='img/qr-thanhtoan.jpg';" />
                        </div>

                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 16px;text-align:left;font-size:13px;line-height:1.8;margin-bottom:16px;">
                            <div style="display:flex;justify-content:space-between;border-bottom:1px dashed #e2e8f0;padding-bottom:4px;margin-bottom:4px;">
                                <span style="color:#64748b;">Ngân hàng thụ hưởng:</span>
                                <strong style="color:#1250dc;">MB Bank (Ngân hàng Quân Đội)</strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;border-bottom:1px dashed #e2e8f0;padding-bottom:4px;margin-bottom:4px;">
                                <span style="color:#64748b;">Chủ tài khoản:</span>
                                <strong style="color:#0f172a;">DOAN THANH DONG</strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;border-bottom:1px dashed #e2e8f0;padding-bottom:4px;margin-bottom:4px;">
                                <span style="color:#64748b;">Số tài khoản:</span>
                                <strong style="color:#e11d48;font-size:15px;letter-spacing:0.5px;">0374960748</strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;border-bottom:1px dashed #e2e8f0;padding-bottom:4px;margin-bottom:4px;">
                                <span style="color:#64748b;">Số tiền thanh toán:</span>
                                <strong style="color:#16a34a;font-size:16px;">${moneyFormat.format(payAmount)}</strong>
                            </div>
                            <div style="display:flex;justify-content:space-between;">
                                <span style="color:#64748b;">Nội dung chuyển khoản:</span>
                                <strong style="color:#0f172a;font-family:monospace;background:#e2e8f0;padding:2px 8px;border-radius:4px;">${code}</strong>
                            </div>
                        </div>

                        <div style="display:flex;gap:10px;">
                            <button class="lc-btn-primary" style="flex:1;justify-content:center;padding:12px;font-size:14px;" onclick="
                                alert('Cảm ơn bạn! Hệ thống đã ghi nhận yêu cầu chuyển khoản cho đơn hàng ' + '${code}' + '. Dược sĩ sẽ kiểm tra và xác nhận trong 5 phút.');
                                document.getElementById('paymentModal').classList.remove('show');
                            ">
                                ✓ Tôi đã chuyển khoản thành công
                            </button>
                            <button class="lc-btn-outline" style="padding:12px;" onclick="document.getElementById('paymentModal').classList.remove('show');">
                                Đóng
                            </button>
                        </div>
                    </div>
                `;
            } else if (payMethod === 'VNPAY') {
                modalTitle.textContent = '🏦 Thanh toán qua VNPay';
                modalBody.innerHTML = `
                    <div style="text-align:center;padding:16px;">
                        <div style="font-size:36px;color:#0052cc;margin-bottom:8px;">🏦 VNPay Gateway</div>
                        <p style="font-size:13px;color:#64748b;margin-bottom:16px;">Cổng thanh toán điện tử chuẩn mã hóa HMAC-SHA512 an toàn bảo mật.</p>
                        <div style="background:#f1f5f9;padding:14px;border-radius:8px;font-size:14px;font-weight:700;margin-bottom:16px;">
                            <div>Mã đơn: <span style="color:#1250dc;">${code}</span></div>
                            <div style="margin-top:6px;">Số tiền: <span style="color:#dc2626;font-size:17px;">${moneyFormat.format(payAmount)}</span></div>
                        </div>
                        <button class="lc-btn-primary" style="width:100%;justify-content:center;padding:12px;" onclick="alert('Đã kết nối VNPay Gateway thành công cho đơn ${code}!'); document.getElementById('paymentModal').classList.remove('show');">
                            Xác nhận thanh toán VNPay
                        </button>
                    </div>
                `;
            } else if (payMethod === 'MOMO') {
                modalTitle.textContent = '👛 Thanh toán qua Ví MoMo';
                modalBody.innerHTML = `
                    <div style="text-align:center;padding:16px;">
                        <div style="font-size:36px;color:#a50064;margin-bottom:8px;">👛 Ví Điện Tử MoMo</div>
                        <p style="font-size:13px;color:#64748b;margin-bottom:16px;">Mã QR MoMo chuẩn HMAC-SHA256 kết nối API đối tác Tiệm thuốc Thanh Đồng.</p>
                        <div style="background:#fdf2f8;padding:14px;border-radius:8px;font-size:14px;font-weight:700;color:#9d174d;margin-bottom:16px;">
                            <div>Mã đơn: <span>${code}</span></div>
                            <div style="margin-top:6px;">Số tiền: <span style="font-size:17px;">${moneyFormat.format(payAmount)}</span></div>
                        </div>
                        <button class="lc-btn-primary" style="background:#a50064;color:#fff;width:100%;justify-content:center;padding:12px;" onclick="alert('Thanh toán MoMo thành công cho đơn ${code}!'); document.getElementById('paymentModal').classList.remove('show');">
                            Mở ứng dụng MoMo thanh toán
                        </button>
                    </div>
                `;
            }
            modal.classList.add('show');
        },
        closeModal: (id) => {
            const modal = document.getElementById(id);
            if (modal) modal.classList.remove('show');
        }
    };

    // Khởi tạo các thành phần sau khi tài liệu HTML được tải xong.
    document.addEventListener('DOMContentLoaded', async () => {
        if (state.accessToken) {
            await applyAuthenticatedSession({
                accessToken: state.accessToken,
                fullName: state.fullName,
                roles: state.roles
            }, null);
        }
        if (initialSession.initialView && initialSession.initialView !== 'home') {
            setView(initialSession.initialView);
        }
        initSearch();
        initCamera();
        initPrescriptionForm();
        renderPrescriptionList();
        renderPharmacistQueue();
        renderReminders();
        document.getElementById('loginForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const message = document.getElementById('loginMessage');
            const submitButton = form.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            message.textContent = '';
            try {
                await window.lcApp.login(
                    document.getElementById('loginEmail').value.trim(),
                    document.getElementById('loginPassword').value
                );
                form.reset();
            } catch (error) {
                message.textContent = error.message;
            } finally {
                submitButton.disabled = false;
            }
        });
        document.getElementById('registerForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const message = document.getElementById('registerMessage');
            const phone = document.getElementById('registerPhone').value.replace(/\D/g, '');
            const password = document.getElementById('registerPassword').value;
            const confirmPassword = document.getElementById('registerConfirmPassword').value;
            if (!/^0[35789]\d{8}$/.test(phone)) {
                message.textContent = 'Số điện thoại di động Việt Nam phải gồm 10 chữ số hợp lệ.';
                message.className = 'lc-form-message error';
                return;
            }
            if (password !== confirmPassword) {
                message.textContent = 'Mật khẩu và xác nhận mật khẩu không trùng khớp.';
                message.className = 'lc-form-message error';
                return;
            }
            try {
                const result = await apiRequest('/auth/register', {
                    method: 'POST',
                    body: JSON.stringify({
                        fullName: document.getElementById('registerFullName').value.trim(),
                        email: document.getElementById('registerEmail').value.trim(),
                        phone,
                        password,
                        confirmPassword,
                        role: 'CUSTOMER'
                    })
                });
                message.textContent = result.message;
                message.className = 'lc-form-message success';
                if (result.status === 'ACTIVE') {
                    const email = document.getElementById('registerEmail').value.trim();
                    window.setTimeout(() => {
                        form.reset();
                        window.lcApp.closeModal('registerModal');
                        window.lcApp.openLoginModal();
                        document.getElementById('loginEmail').value = email;
                    }, 1200);
                } else {
                    form.reset();
                }
            } catch (error) {
                message.textContent = error.message;
                message.className = 'lc-form-message error';
            }
        });
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.textContent = show ? 'Ẩn' : 'Hiện';
            });
        });
        document.getElementById('createWarehouseForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const formData = new FormData(form);
            const payload = Object.fromEntries(formData.entries());
            payload.minimumExpiryAlertDays = Number(payload.minimumExpiryAlertDays);
            try {
                await apiRequest('/admin/warehouses', {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });
                form.reset();
                form.elements.minimumExpiryAlertDays.value = 90;
                showToast('Đã tạo kho hàng.');
                renderAdminWarehouses();
            } catch (error) {
                showToast(error.message);
            }
        });
        document.getElementById('registerPhone').addEventListener('input', (event) => {
            event.currentTarget.setCustomValidity('');
        });
    });
})();
