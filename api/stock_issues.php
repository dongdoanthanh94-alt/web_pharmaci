<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['ADMIN', 'PHARMACIST'], true);

    $sql = '
        SELECT si.*, u.full_name AS created_by_name
        FROM stock_issues si
        LEFT JOIN users u ON si.user_id = u.id
        ORDER BY si.id DESC
    ';
    $issues = $db->query($sql)->fetchAll();

    foreach ($issues as &$issue) {
        $detailStmt = $db->prepare('
            SELECT sid.*, m.name AS medicine_name, m.code AS medicine_code, m.unit
            FROM stock_issue_details sid
            JOIN medicines m ON sid.medicine_id = m.id
            WHERE sid.issue_id = ?
        ');
        $detailStmt->execute([$issue['id']]);
        $issue['details'] = $detailStmt->fetchAll();
    }
    unset($issue);

    jsonResponse(['success' => true, 'data' => $issues]);
}

if ($method === 'POST') {
    requireRole(['ADMIN', 'PHARMACIST', 'STAFF'], true);

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;

    $reason = trim((string)($data['reason'] ?? 'Xuất bán lẻ'));
    $note = trim((string)($data['note'] ?? ''));
    $items = (array)($data['items'] ?? []);

    if (empty($items)) {
        jsonResponse(['success' => false, 'message' => 'Phiếu xuất kho phải có ít nhất 1 sản phẩm.'], 400);
    }

    $issueCode = 'XK-' . date('Ymd') . '-' . mt_rand(100, 999);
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
            INSERT INTO stock_issues (issue_code, user_id, issue_date, reason, total_amount, note, status, created_at)
            VALUES (?, ?, CURRENT_DATE, ?, ?, ?, "COMPLETED", NOW())
        ');
        $stmt->execute([$issueCode, $userId, $reason, $totalAmount, $note]);
        $issueId = (int)$db->lastInsertId();

        $detailStmt = $db->prepare('
            INSERT INTO stock_issue_details (issue_id, medicine_id, batch_number, quantity, unit_price, subtotal)
            VALUES (?, ?, ?, ?, ?, ?)
        ');

        $deductStmt = $db->prepare('
            UPDATE inventory
            SET quantity = GREATEST(0, quantity - ?), updated_at = NOW()
            WHERE medicine_id = ? AND batch_number = ?
        ');

        foreach ($items as $item) {
            $medId = (int)$item['medicine_id'];
            $batch = trim((string)($item['batch_number'] ?? ''));
            $qty = (int)$item['quantity'];
            $price = (float)$item['unit_price'];
            $subtotal = $qty * $price;

            $detailStmt->execute([$issueId, $medId, $batch, $qty, $price, $subtotal]);
            if ($batch !== '') {
                $deductStmt->execute([$qty, $medId, $batch]);
            } else {
                // Tự động trừ lô có hạn dùng gần nhất (FEFO)
                $fefoBatch = $db->prepare('SELECT batch_number, quantity FROM inventory WHERE medicine_id = ? AND quantity > 0 ORDER BY expiry_date ASC LIMIT 1');
                $fefoBatch->execute([$medId]);
                $foundBatch = $fefoBatch->fetch();
                if ($foundBatch) {
                    $deductStmt->execute([$qty, $medId, $foundBatch['batch_number']]);
                }
            }
        }

        $db->commit();
        logActivity('STOCK_ISSUE', 'INVENTORY', $issueCode, "Tạo phiếu xuất kho {$issueCode} lý do: {$reason}");

        jsonResponse([
            'success'   => true,
            'message'   => "Đã tạo phiếu xuất kho {$issueCode} thành công!",
            'issueCode' => $issueCode,
        ], 201);
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Stock issue error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Lỗi khi xuất kho: ' . $e->getMessage()], 500);
    }
}
