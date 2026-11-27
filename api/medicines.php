<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = trim((string)($_GET['q'] ?? ''));
    $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($id > 0) {
        $stmt = $db->prepare('
            SELECT m.*, c.name AS category_name, s.name AS supplier_name,
                   COALESCE(SUM(i.quantity), 0) AS total_stock,
                   MIN(i.expiry_date) AS earliest_expiry
            FROM medicines m
            LEFT JOIN categories c ON m.category_id = c.id
            LEFT JOIN suppliers s ON m.supplier_id = s.id
            LEFT JOIN inventory i ON m.id = i.medicine_id
            WHERE m.id = ?
            GROUP BY m.id
        ');
        $stmt->execute([$id]);
        $medicine = $stmt->fetch();
        if (!$medicine) {
            jsonResponse(['success' => false, 'message' => 'Không tìm thấy thuốc.'], 404);
        }
        jsonResponse(['success' => true, 'data' => $medicine]);
    }

    $sql = '
        SELECT m.*, c.name AS category_name, s.name AS supplier_name,
               COALESCE(SUM(i.quantity), 0) AS total_stock,
               MIN(i.expiry_date) AS earliest_expiry,
               (SELECT batch_number FROM inventory WHERE medicine_id = m.id ORDER BY expiry_date ASC LIMIT 1) AS current_batch
        FROM medicines m
        LEFT JOIN categories c ON m.category_id = c.id
        LEFT JOIN suppliers s ON m.supplier_id = s.id
        LEFT JOIN inventory i ON m.id = i.medicine_id
        WHERE m.status = "ACTIVE"
    ';
    $params = [];

    if ($categoryId > 0) {
        $sql .= ' AND m.category_id = ?';
        $params[] = $categoryId;
    }

    if ($search !== '') {
        $sql .= ' AND (m.name LIKE ? OR m.active_ingredient LIKE ? OR m.barcode LIKE ? OR m.code LIKE ?)';
        $term = "%{$search}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    $sql .= ' GROUP BY m.id ORDER BY m.id ASC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $medicines = $stmt->fetchAll();

    jsonResponse(['success' => true, 'data' => $medicines]);
}

if ($method === 'POST') {
    requireRole(['ADMIN', 'PHARMACIST'], true);

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;

    $name = trim((string)($data['name'] ?? ''));
    $ingredient = trim((string)($data['active_ingredient'] ?? ($data['ingredient'] ?? '')));
    $categoryId = (int)($data['category_id'] ?? 1);
    $supplierId = !empty($data['supplier_id']) ? (int)$data['supplier_id'] : 1;
    $unit = trim((string)($data['unit'] ?? 'viên'));
    $salePrice = (float)($data['sale_price'] ?? ($data['price'] ?? 0));
    $importPrice = (float)($data['import_price'] ?? ($salePrice * 0.75));
    $strength = trim((string)($data['strength'] ?? ''));
    $dosageForm = trim((string)($data['dosage_form'] ?? 'Viên nén'));
    $barcode = trim((string)($data['barcode'] ?? ''));
    $reqRx = !empty($data['requires_prescription']) || ($data['type'] ?? '') === 'Rx' ? 1 : 0;
    $desc = trim((string)($data['description'] ?? ($data['desc'] ?? '')));
    $usage = trim((string)($data['usage_instruction'] ?? ''));
    $code = trim((string)($data['code'] ?? ''));

    // Lô hàng và tồn kho ban đầu (nếu có)
    $batchNumber = trim((string)($data['batch_number'] ?? ($data['batch'] ?? '')));
    $expiryDate = trim((string)($data['expiry_date'] ?? ($data['expiry'] ?? '')));
    $stock = (int)($data['stock'] ?? ($data['quantity'] ?? 0));

    if ($name === '' || $ingredient === '' || $salePrice <= 0) {
        jsonResponse(['success' => false, 'message' => 'Vui lòng nhập tên thuốc, hoạt chất và giá bán hợp lệ.'], 400);
    }

    if ($barcode === '') {
        $barcode = '893' . str_pad((string)mt_rand(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);
    }
    if ($code === '') {
        $code = 'MED-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $name), 0, 6)) . '-' . mt_rand(100, 999);
    }

    $db->beginTransaction();
    try {
        $stmt = $db->prepare('
            INSERT INTO medicines (code, name, category_id, supplier_id, active_ingredient, strength, dosage_form, unit, import_price, sale_price, barcode, requires_prescription, description, usage_instruction, image, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "ACTIVE", NOW())
        ');
        $image = 'img/Panadol.jpg';
        $stmt->execute([$code, $name, $categoryId, $supplierId, $ingredient, $strength, $dosageForm, $unit, $importPrice, $salePrice, $barcode, $reqRx, $desc, $usage, $image]);
        $medicineId = (int)$db->lastInsertId();

        // Tạo lô kho ban đầu nếu có
        if ($stock > 0 && $batchNumber !== '') {
            $formattedExpiry = $expiryDate;
            if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $expiryDate, $m)) {
                $formattedExpiry = "{$m[3]}-{$m[2]}-{$m[1]}";
            } elseif ($expiryDate === '') {
                $formattedExpiry = date('Y-m-d', strtotime('+1 year'));
            }

            $invStmt = $db->prepare('INSERT INTO inventory (medicine_id, batch_number, expiry_date, quantity, location, min_threshold) VALUES (?, ?, ?, ?, "KỆ-A1", 10)');
            $invStmt->execute([$medicineId, $batchNumber, $formattedExpiry, $stock]);
        }

        $db->commit();
        logActivity('CREATE_MEDICINE', 'MEDICINES', (string)$medicineId, "Thêm thuốc mới: {$name} ({$code})");

        jsonResponse([
            'success'    => true,
            'message'    => 'Đã thêm thuốc mới thành công!',
            'medicineId' => $medicineId,
        ], 201);
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Error adding medicine: ' . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Lỗi khi lưu thuốc: ' . $e->getMessage()], 500);
    }
}

if ($method === 'PUT') {
    requireRole(['ADMIN', 'PHARMACIST'], true);

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: [];

    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID thuốc không hợp lệ.'], 400);
    }

    $name = trim((string)($data['name'] ?? ''));
    $ingredient = trim((string)($data['active_ingredient'] ?? ''));
    $salePrice = (float)($data['sale_price'] ?? 0);
    $unit = trim((string)($data['unit'] ?? ''));

    $stmt = $db->prepare('UPDATE medicines SET name = COALESCE(NULLIF(?, ""), name), active_ingredient = COALESCE(NULLIF(?, ""), active_ingredient), sale_price = CASE WHEN ? > 0 THEN ? ELSE sale_price END, unit = COALESCE(NULLIF(?, ""), unit), updated_at = NOW() WHERE id = ?');
    $stmt->execute([$name, $ingredient, $salePrice, $salePrice, $unit, $id]);

    logActivity('UPDATE_MEDICINE', 'MEDICINES', (string)$id, "Cập nhật thông tin thuốc ID {$id}");
    jsonResponse(['success' => true, 'message' => 'Cập nhật thông tin thuốc thành công!']);
}

if ($method === 'DELETE') {
    requireRole(['ADMIN'], true);

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID thuốc không hợp lệ.'], 400);
    }

    // Đổi trạng thái sang INACTIVE để bảo toàn toàn vẹn dữ liệu đơn hàng
    $stmt = $db->prepare('UPDATE medicines SET status = "INACTIVE", updated_at = NOW() WHERE id = ?');
    $stmt->execute([$id]);

    logActivity('DELETE_MEDICINE', 'MEDICINES', (string)$id, "Vô hiệu hóa thuốc ID {$id}");
    jsonResponse(['success' => true, 'message' => 'Đã ngừng kinh doanh thuốc thành công!']);
}
