ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(254);

UPDATE users
SET email = LOWER(phone) || '@legacy.local'
WHERE email IS NULL OR BTRIM(email) = '';

ALTER TABLE users ALTER COLUMN email SET NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS ux_users_email ON users (email);

INSERT INTO medicines
    (name, active_ingredient, strength, dosage_form, unit, sale_price, barcode, requires_prescription)
VALUES
    ('Ibuprofen 200mg', 'Ibuprofen', '200mg', 'Viên nén bao phim', 'viên', 1500, '8935001234507', FALSE),
    ('Cetirizine 10mg', 'Cetirizine', '10mg', 'Viên nén', 'viên', 1200, '8935001234508', FALSE),
    ('Loratadine 10mg', 'Loratadine', '10mg', 'Viên nén', 'viên', 1800, '8935001234509', FALSE),
    ('Metformin 500mg', 'Metformin hydrochloride', '500mg', 'Viên nén', 'viên', 900, '8935001234510', TRUE),
    ('Amlodipine 5mg', 'Amlodipine', '5mg', 'Viên nén', 'viên', 700, '8935001234511', TRUE),
    ('Losartan 50mg', 'Losartan potassium', '50mg', 'Viên nén bao phim', 'viên', 1100, '8935001234512', TRUE),
    ('Atorvastatin 10mg', 'Atorvastatin', '10mg', 'Viên nén bao phim', 'viên', 1300, '8935001234513', TRUE),
    ('Gaviscon hỗn dịch uống', 'Sodium alginate, sodium bicarbonate', '10ml', 'Hỗn dịch uống', 'gói', 6500, '8935001234514', FALSE),
    ('Loperamide 2mg', 'Loperamide hydrochloride', '2mg', 'Viên nang', 'viên', 1600, '8935001234515', FALSE),
    ('Clotrimazole 1%', 'Clotrimazole', '1%', 'Kem bôi ngoài da', 'tuýp', 22000, '8935001234516', FALSE),
    ('Dextromethorphan 15mg/5ml', 'Dextromethorphan', '15mg/5ml', 'Siro uống', 'chai', 28000, '8935001234517', FALSE),
    ('Kẽm gluconat 10mg', 'Zinc gluconate', '10mg', 'Viên nén', 'viên', 1000, '8935001234518', FALSE),
    ('Sắt fumarat 200mg', 'Ferrous fumarate', '200mg', 'Viên nén', 'viên', 1500, '8935001234519', FALSE),
    ('Diclofenac gel 1%', 'Diclofenac diethylamine', '1%', 'Gel bôi ngoài da', 'tuýp', 32000, '8935001234520', FALSE)
ON CONFLICT (barcode) DO NOTHING;

INSERT INTO users (phone, email, full_name, password_hash, status)
VALUES
    ('0900000001', 'admin@pharmacy.local', 'Quản trị viên demo',
     '$2a$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'ACTIVE'),
    ('0900000002', 'customer@pharmacy.local', 'Khách hàng demo',
     '$2a$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'ACTIVE')
ON CONFLICT (phone) DO NOTHING;

INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
JOIN roles r ON r.code = CASE u.email
    WHEN 'admin@pharmacy.local' THEN 'ADMIN'
    WHEN 'customer@pharmacy.local' THEN 'CUSTOMER'
END
WHERE u.email IN ('admin@pharmacy.local', 'customer@pharmacy.local')
ON CONFLICT (user_id, role_id) DO NOTHING;
