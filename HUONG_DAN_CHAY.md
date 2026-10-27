# 📘 HƯỚNG DẪN KHỞI CHẠY HỆ THỐNG QUẢN LÝ TIỆM THUỐC THANH ĐỒNG

Tài liệu này hướng dẫn chi tiết các bước để khởi chạy và trải nghiệm Web Application **Hệ thống Quản lý Tiệm thuốc Thanh Đồng** trên máy tính của bạn.

---

## 🚀 Chạy website bằng XAMPP (Apache)

Dự án đang nằm trong `C:\xampp\htdocs\WebPharmacy`. XAMPP dùng Apache để phục vụ PHP; không cần chạy lệnh `php -S` hay đổi `DocumentRoot`. Nếu dùng SQL Server thì không cần bật MySQL/MariaDB của XAMPP.

1. Mở **XAMPP Control Panel** (`C:\xampp\xampp-control.exe`).
2. Ở dòng **Apache**, bấm **Start** và đợi trạng thái chuyển sang màu xanh.
3. Truy cập **http://localhost/WebPharmacy/webphramacy/** bằng trình duyệt.

Có thể mở file `run_web.bat` ở thư mục dự án. File này mở XAMPP Control Panel và nhắc bạn bật Apache trước khi mở website. Nếu đặt dự án trong thư mục khác dưới `htdocs`, thay `WebPharmacy` trong địa chỉ trên bằng tên thư mục dự án.

> Nếu cổng Apache mặc định (80/443) đang bị ứng dụng khác sử dụng, giải phóng cổng đó hoặc đổi cổng Apache trong XAMPP; khi đổi cổng, truy cập URL có kèm cổng, ví dụ `http://localhost:8081/WebPharmacy/webphramacy/`.

## 🗄️ Cấu hình kết nối SQL Server cho PHP

PHP có file kết nối riêng tại [database.php](webphramacy/pharma-frontend/config/database.php). File này cung cấp hàm `pharmacy_sqlserver_connection()` dùng PDO_SQLSRV; chỉ mở kết nối khi được gọi. Thông tin kết nối lấy từ biến môi trường, không ghi mật khẩu vào mã nguồn.

### 1. Cài driver SQL Server cho PHP của XAMPP

PHP trong XAMPP hiện cần **Microsoft ODBC Driver for SQL Server** và Microsoft PHP Drivers tương thích chính xác với bản PHP đang dùng. Kiểm tra bằng:

```powershell
C:\xampp\php\php.exe -v
C:\xampp\php\php.exe -m
```

Cần thấy `pdo_sqlsrv` trong danh sách module. Nếu chưa có, cài đúng driver cho PHP 8.0, Windows x64, Thread Safe (TS), Visual C++ 2019; bật `php_pdo_sqlsrv` trong `C:\xampp\php\php.ini`, sau đó khởi động lại Apache. Nếu ứng dụng cần extension `sqlsrv` ngoài PDO thì bật thêm `php_sqlsrv` tương ứng.

### 2. Tạo database và dữ liệu mẫu

Trong SQL Server Management Studio (SSMS), chạy **hai file riêng theo thứ tự** bằng **File → Open → File**, rồi bấm **Execute** cho từng file:

1. **`SQLserver/PharmacyCare_Accounts.sql`** — tạo database `PharmacyCare` nếu chưa có, sau đó tạo role và bảng tài khoản (`users`, `roles`, `user_roles`). Mỗi tài khoản lưu một lần trong `users`; bảng `user_roles` gán role `CUSTOMER`, `SALES_STAFF` hoặc `ADMIN`.
2. **`SQLserver/PharmacyCare_Medicines.sql`** — tạo danh mục thuốc (`medicines`), lô/hạn dùng/tồn kho (`batches`), lịch sử nhập/xuất (`inventory_transactions`) và dữ liệu thuốc demo. File này cần bảng người dùng từ file Accounts để tạo khóa ngoại.

Cả hai script có thể chạy lại mà không tạo trùng role, thuốc mẫu, lô demo hoặc bảng đã tồn tại. Chúng không tạo tài khoản mặc định với mật khẩu đã biết. Hãy đăng ký khách hàng qua ứng dụng và tạo nhân viên qua Admin.

**Lưu ý:** backend Java hiện tại vẫn cấu hình PostgreSQL/Flyway. Chạy script SQL Server này tạo database được, nhưng để Spring Boot ghi/đọc database SQL Server cần chuyển cấu hình và driver Java từ PostgreSQL sang SQL Server. File PHP có cấu hình PDO_SQLSRV riêng; phần đăng nhập hiện vẫn đi qua API Java.

### 3. Cấu hình thông tin kết nối

Tạo các biến môi trường Windows sau, thay giá trị cho đúng SQL Server của bạn:

```text
SQLSERVER_HOST=localhost\SQLEXPRESS
SQLSERVER_DATABASE=PharmacyCare
SQLSERVER_USERNAME=pharmacy_app
SQLSERVER_PASSWORD=<mat-khau-cua-login-sql-server>
SQLSERVER_ENCRYPT=1
SQLSERVER_TRUST_SERVER_CERTIFICATE=1
```

Nếu SQL Server dùng Windows Authentication, đặt `SQLSERVER_TRUSTED_CONNECTION=true` thay cho username/password. Tài khoản Windows chạy Apache phải được SQL Server cấp quyền truy cập database. Đóng rồi mở lại XAMPP Control Panel sau khi thay đổi biến môi trường, sau đó khởi động lại Apache.

Ví dụ gọi helper từ một trang PHP:

```php
require_once __DIR__ . '/../config/database.php';

$connection = pharmacy_sqlserver_connection();
$statement = $connection->query('SELECT TOP 1 name FROM dbo.medicines');
$medicine = $statement->fetch();
```

`TRUST_SERVER_CERTIFICATE=1` tiện cho môi trường local; với môi trường thật, dùng chứng chỉ SQL Server hợp lệ và đặt giá trị này thành `0`. Không commit mật khẩu vào Git. XAMPP của máy này hiện chưa có `pdo_sqlsrv`, vì vậy cần cài driver trước khi kết nối được.

> Cấu hình SQL Server ở trên dành cho PHP. Backend Spring Boot trong dự án vẫn đang cấu hình PostgreSQL riêng; chỉ chạy file SQL Server không tự chuyển API Java hoặc màn hình sang SQL Server.

---

## 🎯 CÁC TÍNH NĂNG TRẢI NGHIỆM TRÊN GIAO DIỆN WEB

Khi mở giao diện web trên trình duyệt, bạn có thể tương tác đầy đủ các nghiệp vụ thực tế chuẩn Long Châu:

### 1. Màn hình Trang chủ & Tra cứu thuốc thông minh (Search Autocomplete)
* Nhập từ khóa vào ô tìm kiếm ở Header: ví dụ gõ `para`, `amo`, `vi`, `oresol`.
* Hệ thống hiển thị ngay gợi ý danh mục thuốc, hoạt chất, quy cách đóng gói và giá bán niêm yết.
* Có thể bấm nút **"＋ Thêm vào giỏ"** để cập nhật giỏ hàng.

### 2. Màn hình Số hóa & Tải lên đơn thuốc (Camera HTML5 & Tải tệp)
* Bấm vào nút **"📷 Tải đơn thuốc"** trên thanh Menu.
* **Tùy chọn 1 (Tải file)**: Bấm *"📁 Chọn tệp từ máy"* hoặc kéo thả ảnh đơn thuốc.
* **Tùy chọn 2 (Chụp Camera trực tiếp)**: Bấm nút *"📷 Chụp trực tiếp từ Camera"* $\rightarrow$ Cho phép trình duyệt truy cập Webcam $\rightarrow$ Căn chỉnh đơn thuốc $\rightarrow$ Bấm *"📸 Bấm chụp ngay"*.
* Nhập Họ tên, Số điện thoại và triệu chứng $\rightarrow$ Bấm *"🚀 Gửi đơn thuốc bảo mật"*.
* Hệ thống sẽ mô phỏng mã hóa an toàn **AES-256-GCM Nonce IV** và đẩy đơn vào danh sách chờ Dược sĩ thẩm định.

### 3. Màn hình Lịch trình uống thuốc cá nhân (Pill Reminder: Sáng - Trưa - Tối)
* Bấm vào nút **"⏰ Lịch uống thuốc"** trên thanh Menu.
* Theo dõi lịch uống phân chia rõ ràng theo 3 khung giờ lâm sàng:
  - ☀️ **Buổi Sáng (07:00 - 08:30)**: Paracetamol 500mg, Omeprazole 20mg.
  - 🌤️ **Buổi Trưa (11:30 - 13:00)**: Amoxicillin 500mg, Vitamin C 1000mg.
  - 🌙 **Buổi Tối (18:30 - 20:30)**: Amoxicillin 500mg, Nước muối sinh lý 0.9%.
* Tích chọn vào hình tròn **✓** để đánh dấu *"Đã uống"* $\rightarrow$ Điểm tiến độ tuân thủ điều trị (Adherence Rate) sẽ tự động cập nhật tăng lên.
* Bấm *"＋ Thêm giờ uống"* để thiết lập lời nhắc thuốc mới.

### 4. Đăng nhập và phân quyền
- Khách hàng có thể đăng ký công khai ở trang chủ; hệ thống luôn gán role `CUSTOMER`.
- Nhân viên bán hàng không thể tự đăng ký. Admin đăng nhập và tạo tài khoản tại Admin → Người dùng & Phân quyền → **Tạo tài khoản nhân viên bán hàng**. API chỉ cho phép ADMIN gọi `POST /api/admin/staff`.
- Sau khi đăng nhập, Admin được chuyển đến Dashboard quản trị, nhân viên đến POS, khách hàng trở về trang chủ. Các trang PHP và API đều kiểm tra role; đổi lựa chọn giao diện không thể cấp thêm quyền.
- Admin có thể sửa thông tin, khóa/mở khóa hoặc xóa tài khoản trong bảng người dùng. Tài khoản còn đơn hàng hoặc dữ liệu tham chiếu có thể không xóa được cho đến khi xử lý các liên kết đó.

### 5. Thử nghiệm Cổng thanh toán đa kênh
Trên giao diện Dược sĩ POS hoặc giỏ hàng, bấm chọn phương thức thanh toán:
* **VNPay**: Mở popup thanh toán có chữ ký bảo mật HMAC-SHA512.
* **VietQR**: Hiển thị mã QR Napas 24/7 tự động điền đúng số tiền và mã hóa đơn.
* **MoMo**: Mở liên kết thanh toán ví MoMo.

---

## ☕ Backend API (tùy chọn)

Apache chỉ chạy giao diện PHP; nó không tự khởi chạy Spring Boot API. Các chức năng cần API cần chạy backend riêng tại `webphramacy\pharma-backend` cùng Java, Maven và PostgreSQL. **MySQL/MariaDB đi kèm XAMPP không thay thế trực tiếp PostgreSQL** mà backend hiện đang cấu hình.

Xem yêu cầu, biến môi trường và cách khởi chạy backend trong [README.md](webphramacy/README.md). Khi API hoạt động, Swagger UI mặc định ở **http://localhost:8080/swagger-ui.html**. PHP cURL cần được bật trong XAMPP nếu giao diện gọi API.

---

## ❓ XỬ LÝ LỖI THƯỜNG GẶP (TROUBLESHOOTING)

1. **Apache không khởi động được**: kiểm tra cổng 80/443 trong XAMPP Control Panel và giải phóng cổng đang bị chiếm hoặc cấu hình một cổng khác cho Apache.
2. **Không tìm thấy trang (404)**: kiểm tra dự án nằm trong `C:\xampp\htdocs\WebPharmacy` và URL có đủ `/WebPharmacy/webphramacy/`.
3. **Trình duyệt không mở được Camera khi bấm chụp đơn thuốc**:
   * Kiểm tra thông báo quyền truy cập trên thanh địa chỉ trình duyệt và bấm **"Cho phép" (Allow)**.
   * Do chính sách bảo mật trình duyệt, tính năng Camera WebRTC hoạt động tốt nhất trên địa chỉ `http://localhost` hoặc `https://`.
4. **Dừng website**: bấm **Stop** ở dòng Apache trong XAMPP Control Panel.
