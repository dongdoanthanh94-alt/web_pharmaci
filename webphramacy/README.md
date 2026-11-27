# Hệ thống quản lý nhà thuốc PharmaCare

Kho mã nguồn này gồm giao diện MediCare hiện có và ứng dụng được tách thành các phần:

- `pharma-backend/` — API Java 25, Spring Boot 3.5, MySQL/MariaDB, Flyway, Redis, Spring Security và JWT.
- `pharma-frontend/` — giao diện PHP, cấu hình gọi API, các trang công khai, mẫu giao diện dùng chung và cấu hình Tailwind CSS.
- `assets/` và `index.php` — bảng điều khiển MediCare hiện có, được giữ lại để tương thích ngược.

## Cấu trúc dự án

```text
webphramacy/
├── HUONG_DAN_CHAY.md                 # Hướng dẫn chạy bằng XAMPP và phpMyAdmin
├── README.md                         # Tài liệu backend và frontend
├── run_web.bat                       # Mở XAMPP Control Panel và trang web
├── index.php                         # Điểm vào bảng điều khiển hiện có
├── assets/
│   ├── css/                          # CSS của bảng điều khiển hiện có
│   └── js/                           # JavaScript của bảng điều khiển hiện có
├── pharma-backend/
│   ├── pom.xml                       # Cấu hình Maven và các thư viện Java
│   ├── database/
│   │   └── create_database.sql       # Tạo database MySQL/MariaDB
│   └── src/
│       ├── main/
│       │   ├── java/com/pharmacare/
│       │   │   ├── config/           # Cấu hình ứng dụng
│       │   │   ├── controller/       # Các REST API
│       │   │   ├── dto/              # Đối tượng request/response
│       │   │   ├── entity/           # Entity ánh xạ dữ liệu
│       │   │   ├── exception/        # Xử lý lỗi
│       │   │   ├── repository/       # Truy cập dữ liệu
│       │   │   ├── security/         # Xác thực và phân quyền
│       │   │   └── service/          # Nghiệp vụ ứng dụng
│       │   └── resources/
│       │       ├── application.yml   # Cấu hình ứng dụng
│       │       └── db/migration/     # Migration Flyway V1–V4
│       └── test/                     # Kiểm thử backend
└── pharma-frontend/
    ├── package.json                  # Lệnh và thư viện Tailwind CSS
    ├── tailwind.config.js            # Cấu hình Tailwind CSS
    ├── config/                       # Cấu hình API, xác thực và database
    ├── img/                          # Hình ảnh sản phẩm
    ├── public/                       # Document root dành cho PHP
    │   ├── admin/                    # Trang quản trị
    │   ├── pos/                      # Trang bán hàng tại quầy
    │   ├── assets/                   # CSS và JavaScript của giao diện mới
    │   └── *.php                     # Đăng nhập, đăng ký, kho, đơn hàng, báo cáo...
    └── templates/                    # Header, footer và sidebar dùng chung
```

`pharma-backend` và `pharma-frontend` là ứng dụng tách riêng. Khi cấu hình máy chủ PHP cho giao diện mới, dùng `pharma-frontend/public` làm document root. Thư mục `target/` (nếu được tạo sau khi build backend) chỉ chứa sản phẩm build, không phải mã nguồn chính.

## Backend Java

### Yêu cầu

- JDK 25 (LTS)
- Maven 3.9 trở lên
- MySQL/MariaDB (XAMPP MySQL)
- Redis

### Tạo database MySQL/MariaDB

Trong XAMPP Control Panel, khởi động MySQL; mở phpMyAdmin tại `http://localhost/phpmyadmin`, chọn **Import**, rồi nhập `database/create_database.sql`:

Script tạo database `pharmacare` với mã hóa `utf8mb4`. Cấu hình XAMPP mới thường dùng user `root` không có mật khẩu; nếu MySQL của bạn đã đặt mật khẩu, khai báo qua `DATABASE_PASSWORD`.

Khi API khởi động lần đầu, Flyway tự động tạo bảng và thêm dữ liệu mẫu:

- `users` lưu thông tin khách hàng, nhân viên và quản trị viên.
- `roles` và `user_roles` lưu vai trò (`CUSTOMER`, `SALES_STAFF`, `ADMIN` cùng các vai trò nhà thuốc/kho hiện có).
- `medicines` lưu thông tin thuốc; `batches` lưu tồn kho và hạn dùng theo lô.

Schema và dữ liệu mẫu MySQL được định nghĩa trong `src/main/resources/db/migration/mysql/V1__init_schema.sql` đến `V4__email_login_and_demo_catalog.sql`. **Không chạy thủ công** các migration Flyway này. Các migration PostgreSQL cũ ở `src/main/resources/db/migration/` không được cấu hình chạy.

Nếu dùng thông tin kết nối khác giá trị mặc định cục bộ, hãy đặt biến môi trường trước khi chạy API:

```powershell
$env:DATABASE_URL = "jdbc:mysql://localhost:3306/pharmacare?useUnicode=true&characterEncoding=UTF-8&serverTimezone=Asia/Ho_Chi_Minh"
$env:DATABASE_USERNAME = "root"
$env:DATABASE_PASSWORD = ""
$env:JWT_SECRET = "<bí-mật-base64-ngẫu-nhiên-ít-nhất-32-byte>"
$env:APP_ENCRYPTION_MASTER_KEY = "<khóa-base64-ngẫu-nhiên-32-byte>"
```

Có thể tạo khóa ký JWT dùng cục bộ bằng PowerShell:

```powershell
$bytes = [byte[]]::new(32)
[Security.Cryptography.RandomNumberGenerator]::Fill($bytes)
[Convert]::ToBase64String($bytes)
```

Khởi chạy API từ thư mục `pharma-backend`; Flyway sẽ tạo các bảng ứng dụng khi ứng dụng khởi động:

```powershell
mvn spring-boot:run
```

Tạo cả hai khóa bằng bộ sinh số ngẫu nhiên an toàn về mật mã. Giữ nguyên `APP_ENCRYPTION_MASTER_KEY` qua các lần khởi động; nếu thay đổi hoặc làm mất khóa, dữ liệu đơn thuốc đã mã hóa trước đó sẽ không thể đọc được. Không đưa bí mật vào hệ thống quản lý mã nguồn.

Flyway tạo schema ban đầu khi khởi động. Sau khi API chạy, làm mới phpMyAdmin và mở database `pharmacare` để xem dữ liệu. Giao diện Swagger UI có tại `/swagger-ui.html`.

PHP dùng chung database MySQL; helper PDO tại `pharma-frontend/config/database.php` đọc cấu hình `MYSQL_HOST`, `MYSQL_PORT`, `MYSQL_DATABASE`, `MYSQL_USERNAME` và `MYSQL_PASSWORD`. Phần giao diện hiện gọi dữ liệu qua API Java.

> Chuyển kết nối không tự di chuyển các bản ghi đang có trong PostgreSQL hoặc SQL Server. Hãy sao lưu và xuất/nhập dữ liệu riêng nếu cần giữ dữ liệu cũ. Các script trong `SQLserver/` và migration PostgreSQL được giữ lại nhưng không còn là cấu hình chạy mặc định.

### API hiện có

- `GET /api/medicines/barcode/{barcode}` và `POST /api/medicines/barcode/scan`
- `GET /api/inventory/batches` (sắp xếp theo FEFO)
- `GET /api/inventory/medicines/{medicineId}/batches`
- `POST /api/inventory/receipts`
- `POST /api/pos/orders` (tạo đơn, phân bổ lô theo FEFO và trừ tồn kho trong cùng một transaction)

Bộ lọc JWT xác thực access token đã ký. Flyway thêm danh mục demo chỉ dành cho phát triển cục bộ. Gửi SMS, lưu trữ refresh token, đối soát thanh toán với nhà cung cấp, lưu file đơn thuốc và gửi thông báo nhắc uống thuốc hiện cần cấu hình tích hợp với nhà cung cấp; chưa được triển khai như các tích hợp hoạt động hoàn chỉnh. POS yêu cầu JWT đã xác thực với vai trò `SALES_STAFF`, `PHARMACIST` hoặc `ADMIN`. Không triển khai ứng dụng này ra môi trường thật trước khi cấu hình các luồng tích hợp và bí mật vận hành cần thiết.

## Đăng ký tài khoản và quản lý kho

- Đăng ký công khai tại `POST /api/auth/register` chỉ tạo tài khoản `CUSTOMER`; máy chủ từ chối yêu cầu tự chọn vai trò khác. Số điện thoại được kiểm tra theo định dạng di động Việt Nam và tính duy nhất trong database; mật khẩu được lưu bằng BCrypt.
- Quản trị viên tạo tài khoản nhân viên bán hàng đang hoạt động qua `POST /api/admin/staff`. Request không nhận trường vai trò; endpoint tự gán `SALES_STAFF` và yêu cầu JWT `ADMIN`.
- Quản trị viên có thể liệt kê, sửa, khóa/mở khóa và xóa tài khoản qua `/api/admin/users`. Sửa tài khoản dùng `PUT /api/admin/users/{id}`, đổi trạng thái dùng `PATCH /api/admin/users/{id}/status`, xóa dùng `DELETE /api/admin/users/{id}`. Không thể xóa tài khoản còn bản ghi liên quan cho đến khi xử lý các tham chiếu đó.
- `POST /api/auth/login` trả về JWT chứa mã vai trò. API giới hạn `/api/admin/**` cho `ADMIN`, `/api/pos/**` cho `SALES_STAFF`/`PHARMACIST`/`ADMIN`, và chỉ cho phép người dùng đã xác thực truy cập nhắc uống thuốc của chính họ.
- Quản trị viên có thể xem/tạo kho tại `GET/POST /api/admin/warehouses`, tìm dược sĩ đã được duyệt và đang hoạt động qua `GET /api/admin/pharmacists?phone=...`, và phân công/thay quản lý kho bằng `PUT /api/admin/warehouses/{id}/manager` với nội dung `{"phone":"0912345678"}`.
- Quản lý kho chỉ xem được kho được giao qua `GET /api/warehouses/mine` và `GET /api/warehouses/{id}/inventory`. Họ có thể cấu hình ngưỡng tồn tối thiểu, duyệt yêu cầu nhập/xuất/tiêu hủy đang chờ, và xem cảnh báo sắp hết hạn hoặc tồn kho thấp.
- Tạo yêu cầu nghiệp vụ bằng `POST /api/warehouses/{id}/inventory-requests`: dùng loại `RECEIPT` với thông tin thuốc/lô/hạn sử dụng, hoặc `ISSUE`/`DISPOSAL` với `batchId`. Dược sĩ được phân công duyệt hoặc từ chối bằng `PUT /api/warehouses/{id}/inventory-requests/{requestId}`. Tồn kho chỉ thay đổi sau khi được duyệt; không thể xuất lô đã hết hạn và chỉ có thể tiêu hủy lô đã hết hạn.

Chỉ dùng `APP_AUTH_EXPOSE_OTP=true` để thử OTP cục bộ; khi bật, API trả OTP phát triển. Mặc định tính năng này bị tắt. Hãy tích hợp nhà cung cấp SMS thực trước khi dùng đăng nhập OTP ngoài môi trường cục bộ. Để khởi tạo quản trị viên đầu tiên, gán quyền trực tiếp trong database cho một tài khoản đáng tin cậy đã xác minh; tuyệt đối không cho phép đăng ký công khai với vai trò Admin.

Ví dụ SQL khởi tạo quyền Admin (thay số điện thoại bằng tài khoản đáng tin cậy đã đăng ký):

```sql
UPDATE users SET status = 'ACTIVE' WHERE phone = '0912345678';
INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u CROSS JOIN roles r
WHERE u.phone = '0912345678' AND r.code = 'ADMIN'
ON DUPLICATE KEY UPDATE user_id = VALUES(user_id);
```

## Giao diện PHP

Frontend hiện tại dùng PHP thuần, không phải ứng dụng Laravel. Dùng `pharma-frontend/public` làm document root của máy chủ PHP. Cấu hình `BACKEND_API_URL` trỏ đến URL của Spring API. `config/api_client.php` yêu cầu PHP cURL; PHP lưu JWT và vai trò trong session `HttpOnly`, `SameSite`, sau đó chuyển tiếp request được ủy quyền đến Spring.

- `public/login.php` và biểu mẫu đăng nhập trên dashboard gọi PHP BFF. BFF lưu API token và chuyển `ADMIN` đến `public/admin/dashboard.php`, `SALES_STAFF` đến `public/pos/dashboard.php`, `CUSTOMER` đến trang chủ cửa hàng.
- `public/register.php` và biểu mẫu đăng ký công khai luôn gửi yêu cầu tạo tài khoản `CUSTOMER`. Tài khoản nhân viên được tạo từ dashboard Admin qua `public/admin/staff.php`; endpoint API tương ứng vẫn là nơi thực thi quyền hạn.
- Các bộ kiểm tra vai trò bảo vệ các trang Admin, POS, kho, báo cáo, đơn thuốc và nhắc uống thuốc của PHP. Java API phải tiếp tục là nguồn xác thực quyền hạn chính; việc ẩn/hiện điều khiển trên frontend không phải ranh giới bảo mật.

Có thể build tài nguyên Tailwind từ `pharma-frontend/`:

```powershell
Set-Location .\pharma-frontend
npm install
npm run build:css
```

Để chạy riêng giao diện PHP mới, khởi động máy chủ từ thư mục dự án:

```powershell
php -S localhost:8000 -t .\pharma-frontend\public
```

Bảng điều khiển MediCare đã được tạo kiểu hiện có vẫn có thể chạy từ thư mục gốc workspace:

```powershell
php -S localhost:8000 -t .
```

Các trang public mới giữ cho các URL điều hướng hoạt động. Dashboard vận hành vẫn dùng dữ liệu mẫu cho đến khi các màn hình được chuyển sang lấy dữ liệu đã xác thực từ API.
