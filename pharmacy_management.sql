-- =====================================================================
-- CƠ SỞ DỮ LIỆU CHÍNH THỨC: TIỆM THUỐC THANH ĐỒNG (PHARMACY MANAGEMENT)
-- HỆ QUẢN TRỊ: MySQL 5.7+ / MariaDB 10.3+ / XAMPP phpMyAdmin
-- BẢNG MÃ: utf8mb4_unicode_ci | ENGINE: InnoDB
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `pharmacy_management`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `pharmacy_management`;

SET FOREIGN_KEY_CHECKS = 0;

-- 1. BẢNG VAI TRÒ (ROLES)
DROP TABLE IF EXISTS `user_roles`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `reminders`;
DROP TABLE IF EXISTS `prescriptions`;
DROP TABLE IF EXISTS `order_details`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `stock_issue_details`;
DROP TABLE IF EXISTS `stock_issues`;
DROP TABLE IF EXISTS `stock_receipt_details`;
DROP TABLE IF EXISTS `stock_receipts`;
DROP TABLE IF EXISTS `inventory`;
DROP TABLE IF EXISTS `medicines`;
DROP TABLE IF EXISTS `suppliers`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- 1. ROLES
-- =====================================================================
CREATE TABLE `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`code`, `name`, `description`) VALUES
('ADMIN', 'Quản trị viên / Quản lý kho', 'Toàn quyền quản trị hệ thống, kho dược, tài khoản và báo cáo'),
('PHARMACIST', 'Dược sĩ', 'Thẩm định đơn thuốc, tư vấn y tế, bán lẻ POS và kiểm kê kho'),
('STAFF', 'Nhân viên bán hàng', 'Tư vấn bán lẻ tại quầy POS, tạo đơn và hỗ trợ khách hàng'),
('CUSTOMER', 'Khách hàng', 'Đặt thuốc trực tuyến, tải đơn thuốc và thiết lập lịch uống');

-- =====================================================================
-- 2. USERS
-- =====================================================================
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(60) NOT NULL UNIQUE,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `phone` VARCHAR(20) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `status` ENUM('ACTIVE', 'LOCKED', 'DISABLED') NOT NULL DEFAULT 'ACTIVE',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mật khẩu mặc định cho tất cả tài khoản mẫu là: 123456
-- Hash Bcrypt: $2y$10$STMQZxvQe/0vbIIyygUmc.D3OzIFmYoLuAJabNY5wa2Zuehkx1wwW
INSERT INTO `users` (`id`, `username`, `full_name`, `email`, `phone`, `password_hash`, `status`) VALUES
(1, 'admin', 'Đoàn Thanh Đồng (Admin)', 'admin@tiemthuocthanhdong.vn', '0909998888', '$2y$10$STMQZxvQe/0vbIIyygUmc.D3OzIFmYoLuAJabNY5wa2Zuehkx1wwW', 'ACTIVE'),
(2, 'duocsi', 'DS. Nguyễn Minh Long', 'duocsi@tiemthuocthanhdong.vn', '0988776655', '$2y$10$STMQZxvQe/0vbIIyygUmc.D3OzIFmYoLuAJabNY5wa2Zuehkx1wwW', 'ACTIVE'),
(3, 'nhanvien', 'Trần Thị Thu Hà (Thu ngân)', 'nhanvien@tiemthuocthanhdong.vn', '0912334455', '$2y$10$STMQZxvQe/0vbIIyygUmc.D3OzIFmYoLuAJabNY5wa2Zuehkx1wwW', 'ACTIVE'),
(4, 'khachhang', 'Nguyễn Thị Mai', 'customer@tiemthuocthanhdong.vn', '0901234567', '$2y$10$STMQZxvQe/0vbIIyygUmc.D3OzIFmYoLuAJabNY5wa2Zuehkx1wwW', 'ACTIVE'),
(5, 'dongdoanthanh94', 'Đoàn Thanh Đồng', 'dongdoanthanh94@gmail.com', '0900000001', '$2y$10$STMQZxvQe/0vbIIyygUmc.D3OzIFmYoLuAJabNY5wa2Zuehkx1wwW', 'ACTIVE');

-- =====================================================================
-- 3. USER_ROLES
-- =====================================================================
CREATE TABLE `user_roles` (
    `user_id` INT NOT NULL,
    `role_id` INT NOT NULL,
    `assigned_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`, `role_id`),
    CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES
(1, 1), -- Admin
(2, 2), -- Dược sĩ
(3, 3), -- Nhân viên
(4, 4), -- Khách hàng
(5, 1); -- Admin

-- =====================================================================
-- 4. CATEGORIES
-- =====================================================================
CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `image` VARCHAR(255) NULL,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`id`, `code`, `name`, `description`, `image`, `status`) VALUES
(1, 'GIAM-DAU', 'Giảm đau, hạ sốt, kháng viêm', 'Các loại thuốc hạ nhiệt Paracetamol, Ibuprofen, giảm đau cơ xương khớp', 'img/Panadol Extra.jpg', 'ACTIVE'),
(2, 'TIEU-HOA', 'Tiêu hóa & Men vi sinh', 'Men vi sinh, thuốc dạ dày, trào ngược, tiêu chảy, bù nước', 'img/Enterogermina (Men vi sinh).jpg', 'ACTIVE'),
(3, 'KHANG-SINH', 'Thuốc kháng sinh (Rx)', 'Kháng sinh diệt khuẩn đường hô hấp, tai mũi họng theo đơn bác sĩ', 'img/Augmentin.jpg', 'ACTIVE'),
(4, 'HO-HAP', 'Hô hấp & Viêm họng', 'Siro ho, viên ngậm, bổ phế tiêu đờm, cảm cúm', 'img/Bổ phế Nam Hà, Siro Bảo Thanh.jpg', 'ACTIVE'),
(5, 'DI-UNG', 'Chống dị ứng & Da liễu', 'Thuốc kháng Histamin, mẩn ngứa, viêm mũi dị ứng', 'img/Loratadine 10mg.jpg', 'ACTIVE'),
(6, 'MAT-MUI-HONG', 'Chăm sóc mắt, mũi, họng', 'Nước muối sinh lý, xịt mũi xoang, nước nhỏ mắt', 'img/Nước muối sinh lý NaCl 0.9%.jpg', 'ACTIVE'),
(7, 'VITAMIN', 'Vitamin & Khoáng chất', 'Bổ sung đề kháng, Vitamin C sủi, Kẽm, Canxi', 'img/Cefixime 400mg.png', 'ACTIVE');

-- =====================================================================
-- 5. SUPPLIERS
-- =====================================================================
CREATE TABLE `suppliers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(200) NOT NULL,
    `contact_name` VARCHAR(100) NULL,
    `phone` VARCHAR(20) NULL,
    `email` VARCHAR(100) NULL,
    `address` VARCHAR(255) NULL,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `suppliers` (`id`, `code`, `name`, `contact_name`, `phone`, `email`, `address`, `status`) VALUES
(1, 'NCC-DHG', 'Dược Hậu Giang (DHG Pharma)', 'Lê Hữu Hoàng', '02923891433', 'contact@dhgpharma.com.vn', '288 Nguyễn Văn Cừ, P. An Hòa, TP. Cần Thơ', 'ACTIVE'),
(2, 'NCC-IMEX', 'Công ty CP Dược phẩm Imexpharm', 'Trần Đình Trọng', '02773851941', 'imexpharm@imexpharm.com', '04 Đường 30/4, P. 1, TP. Cao Lãnh, Đồng Tháp', 'ACTIVE'),
(3, 'NCC-SANOFI', 'Tập đoàn Sanofi-Aventis Việt Nam', 'Nguyễn Thu Trang', '02838298526', 'vietnam@sanofi.com', 'Số 10 Hàm Nghi, Bến Nghé, Quận 1, TP.HCM', 'ACTIVE'),
(4, 'NCC-STADA', 'Công ty TNHH LD Stada - Việt Nam', 'Võ Quốc Hưng', '02743756702', 'info@stada.com.vn', 'KCN VSIP, TP. Thuận An, Bình Dương', 'ACTIVE'),
(5, 'NCC-BAYER', 'Bayer Consumer Health Việt Nam', 'Nguyễn Thị Bích', '02838450828', 'bayer.vietnam@bayer.com', '106 Nguyễn Văn Trỗi, Phú Nhuận, TP.HCM', 'ACTIVE'),
(6, 'NCC-PHARMEDIC', 'Công ty CP Dược Dược liệu Pharmedic', 'Hoàng Minh Tuấn', '02839200371', 'pharmedic@pharmedic.com.vn', '367 Nguyễn Trãi, P. Nguyễn Cư Trinh, Quận 1, TP.HCM', 'ACTIVE');

-- =====================================================================
-- 6. MEDICINES
-- =====================================================================
CREATE TABLE `medicines` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(200) NOT NULL,
    `category_id` INT NOT NULL,
    `supplier_id` INT NULL,
    `active_ingredient` VARCHAR(200) NOT NULL,
    `strength` VARCHAR(100) NULL,
    `dosage_form` VARCHAR(100) NULL,
    `unit` VARCHAR(50) NOT NULL,
    `import_price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `sale_price` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `barcode` VARCHAR(100) NOT NULL UNIQUE,
    `requires_prescription` TINYINT(1) NOT NULL DEFAULT 0,
    `description` TEXT NULL,
    `usage_instruction` TEXT NULL,
    `image` VARCHAR(255) NULL,
    `status` ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_med_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_med_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `medicines` (`id`, `code`, `name`, `category_id`, `supplier_id`, `active_ingredient`, `strength`, `dosage_form`, `unit`, `import_price`, `sale_price`, `barcode`, `requires_prescription`, `description`, `usage_instruction`, `image`, `status`) VALUES
(1, 'MED-PARA-500', 'Paracetamol 500mg DHG', 1, 1, 'Paracetamol', '500mg', 'Viên nén', 'viên', 1800.00, 2500.00, '8935001234501', 0, 'Giảm đau từ nhẹ đến vừa, hạ sốt nhanh trong cảm cúm, đau đầu, đau răng.', 'Người lớn: 1-2 viên/lần, cách nhau 4-6 giờ. Không quá 4g/ngày.', 'img/Panadol.jpg', 'ACTIVE'),
(2, 'MED-VITC-1000', 'Vitamin C 1000mg Bayer Redoxon', 7, 5, 'Acid ascorbic', '1000mg', 'Viên sủi', 'tuýp', 36000.00, 45000.00, '8935001234502', 0, 'Bổ sung vitamin C, chống oxy hóa và tăng cường đề kháng cơ thể.', '1 viên sủi hòa tan trong 200ml nước đun sôi để nguội, uống sau bữa ăn.', 'img/Cefixime 400mg.png', 'ACTIVE'),
(3, 'MED-OMEP-20', 'Omeprazole 20mg Stada', 2, 4, 'Omeprazole', '20mg', 'Viên nang giải phóng chậm', 'viên', 2400.00, 3200.00, '8935001234503', 0, 'Điều trị loét dạ dày tá tràng, trào ngược dạ dày thực quản (GERD).', 'Uống 1 viên vào buổi sáng trước khi ăn 30-60 phút với nước lọc.', 'img/Augmentin.jpg', 'ACTIVE'),
(4, 'MED-NACL-09', 'Nước muối sinh lý NaCl 0.9% Pharmedic', 6, 6, 'Natri clorid', '0.9%', 'Dung dịch vô trùng', 'chai', 8000.00, 12000.00, '8935001234504', 0, 'Rửa mắt, súc họng sát trùng, vệ sinh mũi ngăn ngừa virus cúm.', 'Dùng trực tiếp súc miệng hoặc nhỏ mắt mũi 2-3 lần mỗi ngày.', 'img/Nước muối sinh lý NaCl 0.9%.jpg', 'ACTIVE'),
(5, 'MED-AMOX-500', 'Amoxicillin 500mg Imexpharm', 3, 2, 'Amoxicillin trihydrat', '500mg', 'Viên nang', 'viên', 1200.00, 1800.00, '8935001234505', 1, 'Kháng sinh phổ rộng điều trị nhiễm khuẩn đường hô hấp, tiết niệu, da.', 'Theo chỉ định của bác sĩ. Thường 1 viên mỗi 8 giờ trong 7-10 ngày liên tục.', 'img/Augmentin.jpg', 'ACTIVE'),
(6, 'MED-ORES-27', 'Oresol 27.9g DHG Bù nước điện giải', 2, 1, 'Glucose khan, Natri clorid, Kali clorid, Natri citrat', '27.9g', 'Bột pha uống', 'gói', 3500.00, 5000.00, '8935001234506', 0, 'Phòng ngừa và điều trị mất nước do tiêu chảy, nôn mửa, sốt cao kéo dài.', 'Pha 1 gói vào đúng 1 lít nước đun sôi để nguội, uống từng ngụm nhỏ.', 'img/Berberine.jpg', 'ACTIVE'),
(7, 'MED-PANA-EXTRA', 'Panadol Extra Đỏ Giảm đau hạ sốt', 1, 1, 'Paracetamol, Caffeine', '500mg + 65mg', 'Viên nén bao phim', 'viên', 2700.00, 3500.00, '8935001234507', 0, 'Giảm nhanh các cơn đau đầu dữ dội, đau cơ, sốt nhờ kết hợp Caffeine tối ưu.', 'Người lớn: 1-2 viên/lần, không quá 8 viên/ngày. Tránh dùng sát giờ đi ngủ.', 'img/Panadol Extra.jpg', 'ACTIVE'),
(8, 'MED-ENTE-5ML', 'Men vi sinh Enterogermina 2 tỷ bào tử', 2, 3, 'Bacillus clausii', '2 tỷ bào tử / 5ml', 'Hỗn dịch uống', 'ống', 14000.00, 18000.00, '8935001234508', 0, 'Phục hồi và cân bằng hệ vi sinh đường ruột bị xáo trộn do dùng kháng sinh.', 'Lắc kỹ ống trước khi uống. Trẻ em: 1-2 ống/ngày; Người lớn: 2-3 ống/ngày.', 'img/Enterogermina (Men vi sinh).jpg', 'ACTIVE'),
(9, 'MED-LORA-10', 'Loratadine 10mg Kháng dị ứng', 5, 4, 'Loratadine', '10mg', 'Viên nén', 'viên', 1100.00, 1800.00, '8935001234509', 0, 'Làm giảm triệu chứng viêm mũi dị ứng, hắt hơi, ngứa mũi, mày đay mạn tính.', 'Người lớn và trẻ em trên 12 tuổi: Uống 1 viên duy nhất mỗi ngày.', 'img/Loratadine 10mg.jpg', 'ACTIVE'),
(10, 'MED-DECOL-TAB', 'Decolgen Forte Giảm cảm cúm', 4, 3, 'Paracetamol, Phenylephrine hydroclorid, Chlorpheniramine maleat', '500mg + 10mg + 2mg', 'Viên nén', 'viên', 1600.00, 2200.00, '8935001234510', 0, 'Trị cảm sốt, nghẹt mũi, sổ mũi, viêm xoang, nhức đầu đau nhức cơ.', 'Uống 1 viên sau ăn, cách 4-6 giờ nếu còn triệu chứng.', 'img/Decolgen.jpg', 'ACTIVE'),
(11, 'MED-BERB-100', 'Berberin 100mg Trị tiêu chảy thảo dược', 2, 1, 'Berberin clorid', '100mg', 'Viên nén vàng', 'lọ', 11000.00, 15000.00, '8935001234511', 0, 'Trị hội chứng lỵ khuẩn, viêm ruột tiêu chảy nhiễm trùng an toàn từ thảo mộc.', 'Người lớn: 2-4 viên/lần, ngày 2 lần sau ăn.', 'img/Berberine.jpg', 'ACTIVE'),
(12, 'MED-IBUP-400', 'Ibuprofen 400mg Kháng viêm giảm đau', 1, 4, 'Ibuprofen', '400mg', 'Viên bao đường', 'viên', 1200.00, 1700.00, '8935001234512', 0, 'Kháng viêm không steroid, giảm đau răng, đau khớp, đau bụng kinh.', 'Uống 1 viên sau ăn no để tránh kích ứng dạ dày.', 'img/Ibuprofel.jpg', 'ACTIVE');

-- =====================================================================
-- 7. INVENTORY (QUẢN LÝ TỒN KHO & LÔ FEFO)
-- =====================================================================
CREATE TABLE `inventory` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `medicine_id` INT NOT NULL,
    `batch_number` VARCHAR(100) NOT NULL,
    `expiry_date` DATE NOT NULL,
    `quantity` INT NOT NULL DEFAULT 0,
    `location` VARCHAR(100) DEFAULT 'KHO-A1',
    `min_threshold` INT DEFAULT 10,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_med_batch` (`medicine_id`, `batch_number`),
    CONSTRAINT `fk_inv_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `inventory` (`medicine_id`, `batch_number`, `expiry_date`, `quantity`, `location`, `min_threshold`) VALUES
(1, 'PAR-2601-A', '2026-12-15', 84, 'KỆ-A1-01', 20),
(1, 'PAR-2702-B', '2027-08-20', 250, 'KỆ-A1-02', 20),
(2, 'VIT-2603-C', '2027-06-30', 8, 'KỆ-B2-01', 15),
(3, 'OME-2701-A', '2027-11-15', 156, 'KỆ-A2-03', 20),
(4, 'NSO-2705-A', '2027-12-25', 320, 'KHO-DUOI-01', 30),
(5, 'AMX-2701-B', '2027-04-10', 240, 'KỆ-C1-RX', 25),
(6, 'ORS-2801-A', '2028-06-01', 92, 'KỆ-B1-02', 20),
(7, 'PAN-2708-C', '2027-09-15', 120, 'KỆ-A1-03', 20),
(8, 'ENT-2710-B', '2027-10-20', 65, 'KỆ-B2-03', 15),
(9, 'LOR-2706-A', '2027-07-15', 180, 'KỆ-A3-01', 20),
(10, 'DEC-2612-A', '2026-11-30', 14, 'KỆ-A3-02', 20),
(11, 'BER-2801-A', '2028-02-18', 45, 'KỆ-B3-01', 10),
(12, 'IBU-2704-A', '2027-05-20', 110, 'KỆ-A2-01', 20);

-- =====================================================================
-- 8. STOCK_RECEIPTS (PHIẾU NHẬP KHO)
-- =====================================================================
CREATE TABLE `stock_receipts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `receipt_code` VARCHAR(50) NOT NULL UNIQUE,
    `supplier_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `receipt_date` DATE NOT NULL,
    `total_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `note` TEXT NULL,
    `status` ENUM('PENDING', 'COMPLETED', 'CANCELLED') DEFAULT 'COMPLETED',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_sr_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers`(`id`),
    CONSTRAINT `fk_sr_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stock_receipts` (`id`, `receipt_code`, `supplier_id`, `user_id`, `receipt_date`, `total_amount`, `note`, `status`) VALUES
(1, 'NK-2026-001', 1, 1, '2026-10-01', 601200.00, 'Nhập bổ sung Paracetamol và Oresol lô quý 4', 'COMPLETED'),
(2, 'NK-2026-002', 2, 1, '2026-10-05', 288000.00, 'Nhập kháng sinh Amoxicillin 500mg', 'COMPLETED'),
(3, 'NK-2026-003', 5, 2, '2026-10-12', 288000.00, 'Nhập Redoxon Vitamin C sủi', 'COMPLETED');

-- =====================================================================
-- 9. STOCK_RECEIPT_DETAILS (CHI TIẾT PHIẾU NHẬP KHO)
-- =====================================================================
CREATE TABLE `stock_receipt_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `receipt_id` INT NOT NULL,
    `medicine_id` INT NOT NULL,
    `batch_number` VARCHAR(100) NOT NULL,
    `expiry_date` DATE NOT NULL,
    `quantity` INT NOT NULL,
    `unit_price` DECIMAL(12, 2) NOT NULL,
    `subtotal` DECIMAL(14, 2) NOT NULL,
    CONSTRAINT `fk_srd_receipt` FOREIGN KEY (`receipt_id`) REFERENCES `stock_receipts`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_srd_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stock_receipt_details` (`receipt_id`, `medicine_id`, `batch_number`, `expiry_date`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 'PAR-2601-A', '2026-12-15', 100, 1800.00, 180000.00),
(1, 6, 'ORS-2801-A', '2028-06-01', 120, 3500.00, 420000.00),
(2, 5, 'AMX-2701-B', '2027-04-10', 240, 1200.00, 288000.00),
(3, 2, 'VIT-2603-C', '2027-06-30', 8, 36000.00, 288000.00);

-- =====================================================================
-- 10. STOCK_ISSUES (PHIẾU XUẤT KHO)
-- =====================================================================
CREATE TABLE `stock_issues` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `issue_code` VARCHAR(50) NOT NULL UNIQUE,
    `user_id` INT NOT NULL,
    `issue_date` DATE NOT NULL,
    `reason` VARCHAR(255) NOT NULL,
    `total_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `note` TEXT NULL,
    `status` ENUM('PENDING', 'COMPLETED', 'CANCELLED') DEFAULT 'COMPLETED',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_si_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stock_issues` (`id`, `issue_code`, `user_id`, `issue_date`, `reason`, `total_amount`, `note`, `status`) VALUES
(1, 'XK-2026-001', 2, '2026-10-20', 'Bán lẻ POS cho khách hàng vãng lai', 40000.00, 'Xuất theo đơn bán lẻ POS #10280', 'COMPLETED'),
(2, 'XK-2026-002', 1, '2026-10-25', 'Hủy thuốc hư hỏng / quá hạn', 18000.00, 'Hủy mẫu thuốc kiểm định', 'COMPLETED');

-- =====================================================================
-- 11. STOCK_ISSUE_DETAILS (CHI TIẾT PHIẾU XUẤT KHO)
-- =====================================================================
CREATE TABLE `stock_issue_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `issue_id` INT NOT NULL,
    `medicine_id` INT NOT NULL,
    `batch_number` VARCHAR(100) NOT NULL,
    `quantity` INT NOT NULL,
    `unit_price` DECIMAL(12, 2) NOT NULL,
    `subtotal` DECIMAL(14, 2) NOT NULL,
    CONSTRAINT `fk_sid_issue` FOREIGN KEY (`issue_id`) REFERENCES `stock_issues`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sid_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `stock_issue_details` (`issue_id`, `medicine_id`, `batch_number`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 'PAR-2601-A', 16, 2500.00, 40000.00),
(2, 1, 'PAR-2601-A', 10, 1800.00, 18000.00);

-- =====================================================================
-- 12. CUSTOMERS (KHÁCH HÀNG)
-- =====================================================================
CREATE TABLE `customers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `customer_code` VARCHAR(50) NOT NULL UNIQUE,
    `full_name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(20) NOT NULL UNIQUE,
    `email` VARCHAR(150) NULL,
    `address` VARCHAR(255) NULL,
    `points` INT DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_cust_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customers` (`id`, `user_id`, `customer_code`, `full_name`, `phone`, `email`, `address`, `points`) VALUES
(1, 4, 'KH-0001', 'Nguyễn Thị Mai', '0901234567', 'customer@tiemthuocthanhdong.vn', '12 Lê Lợi, P. Bến Nghé, Quận 1, TP.HCM', 120),
(2, NULL, 'KH-0002', 'Trần Văn Nam', '0912345678', 'namtran@gmail.com', '45 Cầu Giấy, Hà Nội', 45),
(3, NULL, 'KH-0003', 'Phạm Lan Anh', '0908776655', 'lananh.pham@yahoo.com', '88 Nguyễn Trãi, P. 3, Quận 5, TP.HCM', 90);

-- =====================================================================
-- 13. ORDERS (ĐƠN HÀNG)
-- =====================================================================
CREATE TABLE `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_code` VARCHAR(50) NOT NULL UNIQUE,
    `customer_id` INT NULL,
    `user_id` INT NULL,
    `order_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `total_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `final_amount` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
    `payment_method` ENUM('CASH', 'VNPAY', 'MOMO', 'VIETQR', 'BANK_TRANSFER') DEFAULT 'CASH',
    `payment_status` ENUM('UNPAID', 'PAID', 'REFUNDED') DEFAULT 'UNPAID',
    `order_status` ENUM('PENDING', 'CONFIRMED', 'DELIVERING', 'COMPLETED', 'CANCELLED') DEFAULT 'PENDING',
    `shipping_address` VARCHAR(255) NULL,
    `note` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ord_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_ord_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `orders` (`id`, `order_code`, `customer_id`, `user_id`, `order_date`, `total_amount`, `discount_amount`, `final_amount`, `payment_method`, `payment_status`, `order_status`, `shipping_address`, `note`) VALUES
(1, 'DH-2026-0848', 1, 2, '2026-11-09 10:42:00', 70000.00, 0.00, 70000.00, 'VNPAY', 'PAID', 'COMPLETED', '12 Lê Lợi, P. Bến Nghé, Quận 1, TP.HCM', 'Giao hỏa tốc trước 12h'),
(2, 'DH-2026-0847', 2, 2, '2026-11-09 10:28:00', 64000.00, 0.00, 64000.00, 'MOMO', 'PAID', 'DELIVERING', '45 Cầu Giấy, Hà Nội', 'Uống sau ăn 30p'),
(3, 'DH-2026-0846', 3, 3, '2026-11-09 09:56:00', 27000.00, 0.00, 27000.00, 'VIETQR', 'PAID', 'CONFIRMED', '88 Nguyễn Trãi, P. 3, Quận 5, TP.HCM', 'Đã thẩm định đơn thuốc'),
(4, 'DH-2026-0845', 1, 3, '2026-11-09 09:31:00', 110000.00, 0.00, 110000.00, 'CASH', 'PAID', 'COMPLETED', 'Nhận trực tiếp tại quầy thuốc Thanh Đồng', 'Khách lấy hóa đơn VAT');

-- =====================================================================
-- 14. ORDER_DETAILS (CHI TIẾT ĐƠN HÀNG)
-- =====================================================================
CREATE TABLE `order_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `medicine_id` INT NOT NULL,
    `batch_number` VARCHAR(100) NULL,
    `quantity` INT NOT NULL,
    `unit_price` DECIMAL(12, 2) NOT NULL,
    `subtotal` DECIMAL(14, 2) NOT NULL,
    CONSTRAINT `fk_od_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_od_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `order_details` (`order_id`, `medicine_id`, `batch_number`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 'PAR-2601-A', 10, 2500.00, 25000.00),
(1, 2, 'VIT-2603-C', 1, 45000.00, 45000.00),
(2, 3, 'OME-2701-A', 20, 3200.00, 64000.00),
(3, 5, 'AMX-2701-B', 15, 1800.00, 27000.00),
(4, 4, 'NSO-2705-A', 5, 12000.00, 60000.00),
(4, 6, 'ORS-2801-A', 10, 5000.00, 50000.00);

-- =====================================================================
-- 15. ACTIVITY_LOGS (LỊCH SỬ THAO TÁC QUẢN TRỊ & BẢO MẬT)
-- =====================================================================
CREATE TABLE `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `action` VARCHAR(100) NOT NULL,
    `module` VARCHAR(100) NOT NULL,
    `record_id` VARCHAR(50) NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(50) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_act_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `activity_logs` (`user_id`, `action`, `module`, `record_id`, `details`, `ip_address`) VALUES
(1, 'LOGIN_SUCCESS', 'AUTH', '1', 'Quản trị viên đăng nhập hệ thống thành công', '127.0.0.1'),
(2, 'APPROVE_PRESCRIPTION', 'PRESCRIPTIONS', '10284', 'Dược sĩ thẩm định và phê duyệt đơn thuốc điện tử #10284', '127.0.0.1'),
(1, 'IMPORT_STOCK', 'INVENTORY', 'NK-2026-001', 'Nhập kho 100 viên Paracetamol và 120 gói Oresol', '127.0.0.1'),
(3, 'CREATE_ORDER', 'ORDERS', 'DH-2026-0848', 'Tạo hóa đơn POS bán lẻ thanh toán qua cổng VNPay HMAC-SHA512', '127.0.0.1'),
(2, 'FEFO_ALLOCATION', 'INVENTORY', 'PAR-2601-A', 'Hệ thống tự động xuất lô PAR-2601-A (HSD 15/12/2026) theo chuẩn FEFO', '127.0.0.1');

-- =====================================================================
-- 16. PRESCRIPTIONS (SỐ HÓA ĐƠN THUỐC)
-- =====================================================================
CREATE TABLE `prescriptions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NULL,
    `customer_name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `symptoms_note` TEXT NULL,
    `image_path` VARCHAR(255) NULL,
    `status` ENUM('PENDING', 'APPROVED', 'REJECTED') DEFAULT 'PENDING',
    `reviewed_by` INT NULL,
    `reviewed_at` DATETIME NULL,
    `review_note` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rx_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_rx_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `prescriptions` (`id`, `customer_id`, `customer_name`, `phone`, `symptoms_note`, `image_path`, `status`, `reviewed_by`, `reviewed_at`, `review_note`) VALUES
(10284, 2, 'Trần Văn Nam', '0912345678', 'Đơn thuốc viêm dạ dày HP tái khám của BV Đại học Y Dược', 'img/Augmentin.jpg', 'APPROVED', 2, '2026-11-09 09:48:00', 'Đơn hợp lệ, đầy đủ chữ ký bác sĩ chuyên khoa'),
(10285, 1, 'Nguyễn Thị Mai', '0901234567', 'Đau họng, sốt nhẹ 38.2 độ, nhờ dược sĩ tư vấn thêm súc họng sát khuẩn', 'img/Decolgen.jpg', 'PENDING', NULL, NULL, NULL);

-- =====================================================================
-- 17. REMINDERS (LỊCH NHẮC UỐNG THUỐC CÁ NHÂN)
-- =====================================================================
CREATE TABLE `reminders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `session_time` ENUM('MORNING', 'NOON', 'EVENING') NOT NULL,
    `reminder_time` VARCHAR(10) NOT NULL,
    `medicine_name` VARCHAR(200) NOT NULL,
    `dosage` VARCHAR(200) NOT NULL,
    `is_taken` TINYINT(1) DEFAULT 0,
    `reminder_date` DATE DEFAULT (CURRENT_DATE),
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rem_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `reminders` (`id`, `user_id`, `session_time`, `reminder_time`, `medicine_name`, `dosage`, `is_taken`) VALUES
(1, 4, 'MORNING', '07:30', 'Paracetamol 500mg', '1 viên · Sau khi ăn no', 1),
(2, 4, 'MORNING', '08:00', 'Omeprazole 20mg', '1 viên · Trước ăn 30 phút', 1),
(3, 4, 'NOON', '12:30', 'Amoxicillin 500mg', '1 viên · Sau ăn trưa', 0),
(4, 4, 'NOON', '13:00', 'Vitamin C 1000mg', '1 viên sủi pha 200ml', 0),
(5, 4, 'EVENING', '19:30', 'Amoxicillin 500mg', '1 viên · Sau ăn tối', 0),
(6, 4, 'EVENING', '21:00', 'Nước muối sinh lý 0.9%', 'Súc họng 10ml trước khi ngủ', 0);

-- =====================================================================
-- HOÀN TẤT THIẾT LẬP CƠ SỞ DỮ LIỆU
-- =====================================================================
