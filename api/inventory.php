<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = trim((string)($_GET['action'] ?? ''));

function ensureWarehouseSchema(PDO $db): void
{
    $db->exec('
        CREATE TABLE IF NOT EXISTS warehouses (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(150) NOT NULL,
            address VARCHAR(255) NOT NULL,
            minimum_expiry_alert_days INT UNSIGNED NOT NULL DEFAULT 90,
            status VARCHAR(20) NOT NULL DEFAULT "ACTIVE",
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ');
    $db->exec('
        CREATE TABLE IF NOT EXISTS warehouse_managers (
            warehouse_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            assigned_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (warehouse_id),
            KEY idx_warehouse_managers_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ');
    $db->exec('
        CREATE TABLE IF NOT EXISTS warehouse_thresholds (
            warehouse_id INT UNSIGNED NOT NULL,
            medicine_id INT UNSIGNED NOT NULL,
            minimum_quantity INT UNSIGNED NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (warehouse_id, medicine_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ');
    $db->exec('
        CREATE TABLE IF NOT EXISTS warehouse_inventory_requests (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            warehouse_id INT UNSIGNED NOT NULL,
            type VARCHAR(30) NOT NULL,
            medicine_id INT UNSIGNED NULL,
            batch_id INT UNSIGNED NULL,
            quantity INT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT "PENDING",
            requested_by INT UNSIGNED NULL,
            note TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_warehouse_requests (warehouse_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ');
}

if ($action === 'admin_warehouses') {
    requireRole(['ADMIN'], true);
    ensureWarehouseSchema($db);

    if ($method === 'POST') {
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true) ?: $_POST;
        $name = trim((string)($data['name'] ?? ''));
        $address = trim((string)($data['address'] ?? ''));
        $alertDays = (int)($data['minimumExpiryAlertDays'] ?? 90);

        if ($name === '' || $address === '') {
            jsonResponse(['success' => false, 'message' => 'Vui lòng nhập đầy đủ tên kho và địa chỉ kho.'], 400);
        }
        if ($alertDays < 1) {
            jsonResponse(['success' => false, 'message' => 'Số ngày nhắc hạn phải lớn hơn 0.'], 400);
        }

        $stmt = $db->prepare('INSERT INTO warehouses (name, address, minimum_expiry_alert_days) VALUES (?, ?, ?)');
        $stmt->execute([$name, $address, $alertDays]);
        $warehouseId = (int)$db->lastInsertId();
        logActivity('WAREHOUSE_CREATE', 'WAREHOUSE', (string)$warehouseId, "Tạo kho {$name} tại {$address}");
        jsonResponse(['success' => true, 'message' => 'Tạo kho hàng thành công.', 'id' => $warehouseId], 201);
    }

    $sql = '
        SELECT w.id, w.name, w.address, w.minimum_expiry_alert_days AS minimumExpiryAlertDays,
               u.full_name AS managerName, u.phone AS managerPhone
        FROM warehouses w
        LEFT JOIN warehouse_managers wm ON wm.warehouse_id = w.id
        LEFT JOIN users u ON u.id = wm.user_id
        WHERE w.status = "ACTIVE"
        ORDER BY w.id DESC
    ';
    jsonResponse($db->query($sql)->fetchAll());
}

if ($action === 'warehouse_manager' && $method === 'PUT') {
    requireRole(['ADMIN'], true);
    ensureWarehouseSchema($db);
    $warehouseId = (int)($_GET['warehouse_id'] ?? 0);
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;
    $phone = preg_replace('/\D+/', '', (string)($data['phone'] ?? ''));

    $warehouse = $db->prepare('SELECT id FROM warehouses WHERE id = ? AND status = "ACTIVE"');
    $warehouse->execute([$warehouseId]);
    if (!$warehouse->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Không tìm thấy kho hàng.'], 404);
    }

    $stmt = $db->prepare('
        SELECT u.id, u.full_name
        FROM users u
        JOIN user_roles ur ON ur.user_id = u.id
        JOIN roles r ON r.id = ur.role_id
        WHERE u.phone = ? AND r.code = "PHARMACIST" AND u.status = "ACTIVE"
        LIMIT 1
    ');
    $stmt->execute([$phone]);
    $pharmacist = $stmt->fetch();
    if (!$pharmacist) {
        jsonResponse(['success' => false, 'message' => 'Không tìm thấy dược sĩ đã được duyệt với số điện thoại này.'], 404);
    }

    $assign = $db->prepare('
        INSERT INTO warehouse_managers (warehouse_id, user_id)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), assigned_at = NOW()
    ');
    $assign->execute([$warehouseId, (int)$pharmacist['id']]);
    logActivity('WAREHOUSE_ASSIGN', 'WAREHOUSE', (string)$warehouseId, "Phân công dược sĩ {$pharmacist['full_name']} quản lý kho");
    jsonResponse(['success' => true, 'message' => 'Đã cập nhật dược sĩ quản lý kho.']);
}

if ($action === 'admin_pharmacists' && $method === 'GET') {
    requireRole(['ADMIN'], true);
    $phone = preg_replace('/\D+/', '', (string)($_GET['phone'] ?? ''));
    $sql = '
        SELECT DISTINCT u.full_name AS fullName, u.phone
        FROM users u
        JOIN user_roles ur ON ur.user_id = u.id
        JOIN roles r ON r.id = ur.role_id
        WHERE r.code = "PHARMACIST" AND u.status = "ACTIVE"
    ';
    $params = [];
    if ($phone !== '') {
        $sql .= ' AND u.phone LIKE ?';
        $params[] = '%' . $phone . '%';
    }
    $sql .= ' ORDER BY u.full_name ASC';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    jsonResponse($stmt->fetchAll());
}

if ($action === 'warehouse_mine' && $method === 'GET') {
    requireRole(['PHARMACIST', 'ADMIN'], true);
    ensureWarehouseSchema($db);
    $user = getCurrentUser();
    $stmt = $db->prepare('
        SELECT w.id, w.name, w.address
        FROM warehouses w
        JOIN warehouse_managers wm ON wm.warehouse_id = w.id
        WHERE wm.user_id = ? AND w.status = "ACTIVE"
        LIMIT 1
    ');
    $stmt->execute([(int)$user['id']]);
    $warehouse = $stmt->fetch();
    if (!$warehouse) {
        jsonResponse(['success' => false, 'message' => 'Tài khoản của bạn chưa được gán quản lý kho.'], 404);
    }
    jsonResponse($warehouse);
}

if ($action === 'warehouse_inventory' && $method === 'GET') {
    requireRole(['PHARMACIST', 'ADMIN'], true);
    ensureWarehouseSchema($db);
    $warehouseId = (int)($_GET['warehouse_id'] ?? 0);
    $user = getCurrentUser();
    $allowed = $db->prepare('
        SELECT 1 FROM warehouse_managers wm
        JOIN warehouses w ON w.id = wm.warehouse_id
        WHERE wm.warehouse_id = ? AND wm.user_id = ? AND w.status = "ACTIVE"
    ');
    $allowed->execute([$warehouseId, (int)$user['id']]);
    if (!userHasAnyRole(['ADMIN']) && !$allowed->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Bạn không có quyền truy cập kho này.'], 403);
    }

    $stmt = $db->prepare('
        SELECT i.medicine_id AS medicineId, i.batch_number AS batchNumber,
               i.expiry_date AS expiryDate, i.quantity,
               m.name AS medicineName, m.active_ingredient AS activeIngredient,
               m.strength,
               COALESCE(wt.minimum_quantity, 0) AS minimumQuantity
        FROM inventory i
        JOIN medicines m ON m.id = i.medicine_id
        LEFT JOIN warehouse_thresholds wt ON wt.warehouse_id = ? AND wt.medicine_id = i.medicine_id
        WHERE m.status = "ACTIVE"
        ORDER BY i.expiry_date ASC, i.quantity ASC
    ');
    $stmt->execute([$warehouseId]);
    $inventory = $stmt->fetchAll();
    $alerts = [];
    foreach ($inventory as $line) {
        $days = (int)((strtotime((string)$line['expiryDate']) - strtotime(date('Y-m-d'))) / 86400);
        if ($days <= 90) {
            $severity = $days < 30 ? 'CRITICAL' : 'WARNING';
            $alerts[] = [
                'type' => 'EXPIRY',
                'severity' => $severity,
                'message' => $days < 0 ? 'Lô thuốc đã hết hạn.' : "Lô thuốc còn {$days} ngày trước khi hết hạn.",
                'medicineName' => $line['medicineName'],
                'batchNumber' => $line['batchNumber'],
            ];
        }
        if ((int)$line['minimumQuantity'] > 0 && (int)$line['quantity'] <= (int)$line['minimumQuantity']) {
            $alerts[] = [
                'type' => 'LOW_STOCK',
                'severity' => 'WARNING',
                'message' => 'Số lượng tồn kho đã đạt hoặc thấp hơn ngưỡng tối thiểu.',
                'medicineName' => $line['medicineName'],
                'batchNumber' => $line['batchNumber'],
            ];
        }
    }
    jsonResponse(['inventory' => $inventory, 'alerts' => $alerts]);
}

if ($action === 'warehouse_thresholds' && $method === 'PUT') {
    requireRole(['PHARMACIST', 'ADMIN'], true);
    ensureWarehouseSchema($db);
    $warehouseId = (int)($_GET['warehouse_id'] ?? 0);
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;
    $medicineId = (int)($data['medicineId'] ?? 0);
    $minimumQuantity = (int)($data['minimumQuantity'] ?? -1);
    if ($medicineId <= 0 || $minimumQuantity < 0) {
        jsonResponse(['success' => false, 'message' => 'Ngưỡng tồn kho không hợp lệ.'], 400);
    }
    $stmt = $db->prepare('
        INSERT INTO warehouse_thresholds (warehouse_id, medicine_id, minimum_quantity)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE minimum_quantity = VALUES(minimum_quantity)
    ');
    $stmt->execute([$warehouseId, $medicineId, $minimumQuantity]);
    jsonResponse(['success' => true, 'message' => 'Đã cập nhật ngưỡng tồn kho tối thiểu.']);
}

if ($action === 'warehouse_inventory_requests' && $method === 'GET') {
    requireRole(['PHARMACIST', 'ADMIN'], true);
    ensureWarehouseSchema($db);
    $warehouseId = (int)($_GET['warehouse_id'] ?? 0);
    $stmt = $db->prepare('
        SELECT r.id, r.type, r.quantity, r.status, r.note,
               COALESCE(m.name, "") AS medicineName,
               COALESCE(u.full_name, "Hệ thống") AS requestedBy,
               r.batch_id AS batchId
        FROM warehouse_inventory_requests r
        LEFT JOIN medicines m ON m.id = r.medicine_id
        LEFT JOIN users u ON u.id = r.requested_by
        WHERE r.warehouse_id = ?
        ORDER BY r.created_at DESC
    ');
    $stmt->execute([$warehouseId]);
    jsonResponse($stmt->fetchAll());
}

if ($action === 'warehouse_review_request' && $method === 'PUT') {
    requireRole(['PHARMACIST', 'ADMIN'], true);
    ensureWarehouseSchema($db);
    $warehouseId = (int)($_GET['warehouse_id'] ?? 0);
    $requestId = (int)($_GET['request_id'] ?? 0);
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;
    $approve = (bool)($data['approve'] ?? false);
    $note = trim((string)($data['note'] ?? ''));

    $status = $approve ? 'APPROVED' : 'REJECTED';
    $stmt = $db->prepare('
        UPDATE warehouse_inventory_requests
        SET status = ?, note = ?
        WHERE id = ? AND warehouse_id = ? AND status = "PENDING"
    ');
    $stmt->execute([$status, $note !== '' ? $note : null, $requestId, $warehouseId]);
    if ($stmt->rowCount() === 0) {
        jsonResponse(['success' => false, 'message' => 'Không tìm thấy phiếu kho đang chờ duyệt.'], 404);
    }
    logActivity('WAREHOUSE_REQUEST_REVIEW', 'WAREHOUSE', (string)$requestId, $approve ? 'Phê duyệt phiếu kho' : 'Từ chối phiếu kho');
    jsonResponse(['success' => true, 'message' => $approve ? 'Đã phê duyệt phiếu kho.' : 'Đã từ chối phiếu kho.']);
}

if ($method === 'GET') {
    // Sắp xếp theo FEFO: First Expired, First Out
    $sql = '
        SELECT i.*, m.name AS medicine_name, m.code AS medicine_code, m.unit, m.sale_price,
               m.requires_prescription, c.name AS category_name, s.name AS supplier_name,
               DATEDIFF(i.expiry_date, CURRENT_DATE) AS days_until_expiry,
               CASE
                   WHEN i.expiry_date < CURRENT_DATE THEN "EXPIRED"
                   WHEN DATEDIFF(i.expiry_date, CURRENT_DATE) <= 90 THEN "NEAR_EXPIRY"
                   ELSE "NORMAL"
               END AS expiry_status,
               CASE
                   WHEN i.quantity <= i.min_threshold THEN "LOW_STOCK"
                   ELSE "ADEQUATE"
               END AS stock_status
        FROM inventory i
        JOIN medicines m ON i.medicine_id = m.id
        LEFT JOIN categories c ON m.category_id = c.id
        LEFT JOIN suppliers s ON m.supplier_id = s.id
        WHERE m.status = "ACTIVE"
        ORDER BY i.expiry_date ASC, i.quantity ASC
    ';

    $stmt = $db->query($sql);
    $batches = $stmt->fetchAll();

    jsonResponse(['success' => true, 'data' => $batches]);
}

if ($method === 'POST') {
    requireRole(['ADMIN', 'PHARMACIST'], true);

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;

    $medicineId = (int)($data['medicine_id'] ?? 0);
    $batchNumber = trim((string)($data['batch_number'] ?? ''));
    $expiryDate = trim((string)($data['expiry_date'] ?? ''));
    $quantity = (int)($data['quantity'] ?? 0);
    $location = trim((string)($data['location'] ?? 'KHO-CHINH'));

    if ($medicineId <= 0 || $batchNumber === '' || $expiryDate === '' || $quantity <= 0) {
        jsonResponse(['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin lô thuốc và số lượng.'], 400);
    }

    $stmt = $db->prepare('
        INSERT INTO inventory (medicine_id, batch_number, expiry_date, quantity, location)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity), expiry_date = VALUES(expiry_date), updated_at = NOW()
    ');
    $stmt->execute([$medicineId, $batchNumber, $expiryDate, $quantity, $location]);

    logActivity('INVENTORY_ADJUST', 'INVENTORY', $batchNumber, "Cập nhật tồn kho lô {$batchNumber} cho thuốc ID {$medicineId} (+{$quantity})");

    jsonResponse(['success' => true, 'message' => 'Cập nhật lô hàng tồn kho thành công!']);
}
