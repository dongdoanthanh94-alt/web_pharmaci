# DANH SÁCH FILE SQL CHÍNH THỨC CỦA DỰ ÁN

Dự án đã được chuẩn hóa để sử dụng **MỘT FILE SQL DUY NHẤT** quản lý tập trung toàn bộ cơ sở dữ liệu trên MySQL và phpMyAdmin.

## File SQL chính thức:
- **`pharmacy_management.sql`**: Tệp SQL duy nhất chứa toàn bộ cấu trúc 17 bảng dữ liệu, khóa chính, khóa ngoại, ràng buộc toàn vẹn, chỉ mục (indexes) và toàn bộ dữ liệu mẫu khởi tạo.

## Cấu trúc các bảng dữ liệu (Database: `pharmacy_management`):
1. `roles`: Vai trò người dùng (ADMIN, PHARMACIST, STAFF, CUSTOMER)
2. `users`: Tài khoản người dùng (username, email, phone, full_name, password_hash, status)
3. `user_roles`: Bảng liên kết tài khoản và vai trò
4. `categories`: Danh mục phân loại thuốc
5. `suppliers`: Nhà cung cấp dược phẩm
6. `medicines`: Thông tin thuốc (mã thuốc, tên thuốc, hoạt chất, dạng bào chế, đơn vị, giá nhập, giá bán, barcode, Rx/OTC, mô tả, cách dùng, hình ảnh)
7. `inventory`: Tồn kho theo lô và hạn dùng FEFO (First Expired, First Out)
8. `stock_receipts`: Phiếu nhập kho từ nhà cung cấp
9. `stock_receipt_details`: Chi tiết các lô thuốc nhập kho
10. `stock_issues`: Phiếu xuất kho
11. `stock_issue_details`: Chi tiết các lô thuốc xuất kho
12. `customers`: Hồ sơ khách hàng và điểm tích lũy
13. `orders`: Đơn hàng mua sắm online và bán lẻ tại quầy POS
14. `order_details`: Chi tiết sản phẩm trong từng đơn hàng
15. `activity_logs`: Nhật ký bảo mật và lịch sử thao tác của nhân sự
16. `prescriptions`: Đơn thuốc số hóa tải lên từ bệnh nhân
17. `reminders`: Lịch nhắc uống thuốc cá nhân theo các buổi trong ngày

> Các file SQL Server (.sql) cũ và các file migration Java Spring Boot đã được gỡ bỏ hoàn toàn nhằm đảm bảo dự án vận hành thuần túy trên nền tảng PHP và MySQL.
