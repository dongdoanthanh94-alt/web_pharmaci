# 📘 HƯỚNG DẪN KHỞI CHẠY HỆ THỐNG QUẢN LÝ TIỆM THUỐC THANH ĐỒNG

Hệ thống Website Quản lý Nhà thuốc hoàn chỉnh, chuẩn công nghệ **PHP thuần + MySQL + phpMyAdmin + XAMPP**.

---

## 🛠️ YÊU CẦU CÔNG NGHỆ
- **PHP**: 7.4 / 8.0 / 8.1 / 8.2+
- **MySQL / MariaDB**: Quản lý tập trung trong duy nhất một database `pharmacy_management`.
- **phpMyAdmin**: Quản lý bảng dữ liệu, thêm, sửa, xóa, import, export trực tiếp.
- **XAMPP**: Môi trường chạy trên localhost.

---

## 🚀 CÁC BƯỚC KHỞI CHẠY DỰ ÁN TRÊN XAMPP

### Bước 1: Khởi động Apache và MySQL
1. Mở **XAMPP Control Panel** (`C:\xampp\xampp-control.exe`).
2. Nhấn **Start** ở cả 2 dịch vụ **Apache** và **MySQL**. Đợi cả hai chuyển sang màu xanh lá cây.

### Bước 2: Thiết lập Cơ sở dữ liệu trong phpMyAdmin
1. Mở trình duyệt và truy cập: **http://localhost/phpmyadmin/**
2. Nhấp vào tab **Import** (hoặc tạo database `pharmacy_management` trước).
3. Chọn tệp SQL duy nhất của dự án:
   `C:\xampp\htdocs\WebPharmacy\pharmacy_management.sql`
4. Bấm **Import** (hoặc **Go**) ở góc dưới.
5. Kiểm tra phpMyAdmin: Database `pharmacy_management` chứa đủ 17 bảng dữ liệu:
   - `users`: Quản lý tài khoản
   - `roles`: 4 nhóm vai trò (ADMIN, PHARMACIST, STAFF, CUSTOMER)
   - `user_roles`: Phân quyền người dùng
   - `categories`: Danh mục thuốc
   - `suppliers`: Nhà cung cấp dược phẩm
   - `medicines`: Thông tin thuốc, giá bán, hoạt chất, quy cách
   - `inventory`: Tồn kho theo lô và hạn dùng FEFO
   - `stock_receipts`: Phiếu nhập kho
   - `stock_receipt_details`: Chi tiết nhập kho
   - `stock_issues`: Phiếu xuất kho
   - `stock_issue_details`: Chi tiết xuất kho
   - `customers`: Thông tin khách hàng
   - `orders`: Quản lý đơn hàng
   - `order_details`: Chi tiết đơn hàng
   - `activity_logs`: Nhật ký bảo mật và thao tác quản trị
   - `prescriptions`: Đơn thuốc số hóa tải lên từ bệnh nhân
   - `reminders`: Lịch nhắc uống thuốc cá nhân

### Bước 3: Truy cập Website
Mở trình duyệt bất kỳ và truy cập một trong hai địa chỉ sau:
- **http://localhost/WebPharmacy/**
- **http://localhost/WebPharmacy/webphramacy/**

---

## 👥 DANH SÁCH TÀI KHOẢN MẪU ĐỂ TRẢI NGHIỆM

Tất cả các tài khoản mẫu đều dùng mật khẩu chung: **`123456`**

| Vai trò | Tên đăng nhập | Email | Quyền hạn chính |
| :--- | :--- | :--- | :--- |
| 👑 **Quản trị viên (Admin)** | `admin` | `admin@tiemthuocthanhdong.vn` | Quản trị toàn bộ hệ thống, thêm/sửa thuốc, quản lý kho, duyệt nhân sự, xem doanh số KPI |
| 🩺 **Dược sĩ (Pharmacist)** | `duocsi` | `duocsi@tiemthuocthanhdong.vn` | Bán lẻ quầy POS, thẩm định đơn thuốc điện tử, kiểm kê hạn sử dụng FEFO |
| 🧾 **Nhân viên (Staff)** | `nhanvien` | `nhanvien@tiemthuocthanhdong.vn` | Bán hàng POS, tra cứu thuốc, tạo hóa đơn bán lẻ |
| 👤 **Khách hàng (Customer)** | `khachhang` | `customer@tiemthuocthanhdong.vn` | Mua thuốc online, tải đơn thuốc từ máy/webcam, lên lịch nhắc uống thuốc |

*(Người dùng cũng có thể tự bấm **"Đăng ký"** để tạo tài khoản Khách hàng mới với đầy đủ thông tin: username, họ tên, email, số điện thoại, mật khẩu).*

---

## 🎯 CÁC TÍNH NĂNG CHÍNH ĐÃ HOÀN THIỆN
1. **Đăng ký & Đăng nhập bảo mật**: Hỗ trợ đăng nhập bằng tên đăng nhập HOẶC email, mật khẩu mã hóa chuẩn `password_hash()`, kiểm tra phân quyền chặt chẽ tại backend PHP.
2. **Quản lý danh mục & Thông tin thuốc (CRUD)**: Hiển thị thời gian thực từ MySQL, thêm thuốc mới tự động sinh lô kho, phân loại OTC/Rx.
3. **Quản lý tồn kho theo nguyên tắc FEFO**: Theo dõi hạn dùng từng lô, tự động cảnh báo thuốc cận hạn (<= 90 ngày) và thuốc sắp hết hàng (<= 10 đơn vị).
4. **Quầy bán lẻ POS & Đa kênh thanh toán**: Bán lẻ nhanh, tích hợp thanh toán Tiền mặt, VietQR Napas 24/7, VNPay HMAC-SHA512, MoMo.
5. **Số hóa đơn thuốc y tế**: Hỗ trợ tải tệp ảnh hoặc chụp ảnh trực tiếp qua Webcam/Camera, mã hóa mô phỏng HIPAA AES-256-GCM.
6. **Lịch nhắc uống thuốc (Pill Reminder)**: Phân ca Sáng - Trưa - Tối, đánh dấu đã uống và tính tỷ lệ tuân thủ điều trị (Adherence Rate).
7. **Nhật ký thao tác (Activity Logs)**: Ghi nhận mọi sự kiện đăng nhập, thêm thuốc, duyệt đơn, xuất kho vào MySQL.
