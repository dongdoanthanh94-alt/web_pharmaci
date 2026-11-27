<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['ADMIN', 'PHARMACIST'], true);

    $sql = '
        SELECT sr.*, s.name AS supplier_name, u.full_name AS created_by_name
        FROM stock_receipts sr
        LEFT JOIN suppliers s ON sr.supplier_id = s.id
        LEFT JOIN users u ON sr.user_id = u.id
        ORDER BY sr.id DESC
    ';
    $receipts = $db->query($sql)->fetchAll();

    foreach ($receipts as &$r) {
        $detailStmt = $db->prepare('
            SELECT srd.*, m.name AS medicine_name, m.code AS medicine_code, m.unit
            FROM stock_receipt_details srd
            JOIN medicines m ON srd.medicine_id = m.id
            WHERE srd.receipt_id = ?
        ');
        $detailStmt->execute([$r['id']]);
        $r['details'] = $detailStmt->fetchAll();
    }
    unset($r);

    jsonResponse(['success' => true, 'data' => $receipts]);
}

if ($method === 'POST') {
    requireRole(['ADMIN', 'PHARMACIST'], true);

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;

    $supplierId = (int)($data['supplier_id'] ?? 1);
    $note = trim((string)($data['note'] ?? ''));
    $items = (array)($data['items'] ?? []);

    if (empty($items)) {
        jsonResponse(['success' => false, 'message' => 'Phiếu nhập kho phải có ít nhất 1 sản phẩm.'], 400);
    }

    $receiptCode = 'NK-' . date('Ymd') . '-' . mt_rand(100, 999);
    $userId = (int)($_SESSION['user_id'] ?? 1);

    $db->beginTransaction();
    try {
        $totalAmount = 0.0;
        foreach ($items as $item) {
            $qty = (int)($item['quantity'] ?? 0);
            $price = (float)($item['unit_price'] ?? 0);
            $totalAmount += ($qty * $price);
        }

        $stmt = $db->prepare('
            INSERT INTO stock_receipts (receipt_code, supplier_id, user_id, receipt_date, total_amount, note, status, created_at)
            VALUES (?, ?, ?, CURRENT_DATE, ?, ?, "COMPLETED", NOW())
        ');
        $stmt->execute([$receiptCode, $supplierId, $userId, $totalAmount, $note]);
        $receiptId = (int)$db->lastInsertId();

        $detailStmt = $db->prepare('
            INSERT INTO stock_receipt_details (receipt_id, medicine_id, batch_number, expiry_date, quantity, unit_price, subtotal)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');

        $invStmt = $db->prepare('
            INSERT INTO inventory (medicine_id, batch_number, expiry_date, quantity, location)
            VALUES (?, ?, ?, ?, "KỆ-A1")
            ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity), expiry_date = VALUES(expiry_date), updated_at = NOW()
        ');

        foreach ($items as $item) {
            $medId = (int)$item['medicine_id'];
            $batch = trim((string)($item['batch_number'] ?? 'LÔ-' . date('ym')));
            $expiry = trim((string)($item['expiry_date'] ?? date('Y-m-d', strtotime('+2 years'))));
            $qty = (int)$item['quantity'];
            $price = (float)$item['unit_price'];
            $subtotal = $qty * $price;

            $detailStmt->execute([$receiptId, $medId, $batch, $expiry, $qty, $price, $subtotal]);
            $invStmt->execute([$medId, $batch, $expiry, $qty]);
        }

        $db->commit();
        logActivity('STOCK_RECEIPT', 'INVENTORY', $receiptCode, "Tạo phiếu nhập kho {$receiptCode} tổng tiền " . number_format($totalAmount) . ' đ');

        jsonResponse([
            'success'     => true,
            'message'     => "Đã tạo phiếu nhập kho {$receiptCode} thành công!",
            'receiptCode' => $receiptCode,
        ], 201);
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Stock receipt error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Lỗi khi nhập kho: ' . $e->getMessage()], 500);
    }
}
