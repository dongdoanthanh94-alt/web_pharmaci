<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $user = getCurrentUser();
    $sql = '
        SELECT o.*, c.full_name AS customer_name, c.phone AS customer_phone, u.full_name AS staff_name
        FROM orders o
        LEFT JOIN customers c ON o.customer_id = c.id
        LEFT JOIN users u ON o.user_id = u.id
    ';
    $params = [];

    // Nếu là khách hàng bình thường chỉ xem đơn của mình
    if ($user && !userHasAnyRole(['ADMIN', 'PHARMACIST', 'STAFF'])) {
        $custStmt = $db->prepare('SELECT id FROM customers WHERE user_id = ? LIMIT 1');
        $custStmt->execute([$user['id']]);
        $cust = $custStmt->fetch();
        if ($cust) {
            $sql .= ' WHERE o.customer_id = ?';
            $params[] = $cust['id'];
        } else {
            jsonResponse(['success' => true, 'data' => []]);
        }
    }

    $sql .= ' ORDER BY o.id DESC LIMIT 100';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    foreach ($orders as &$order) {
        $detailStmt = $db->prepare('
            SELECT od.*, m.name AS medicine_name, m.unit, m.barcode, m.image
            FROM order_details od
            JOIN medicines m ON od.medicine_id = m.id
            WHERE od.order_id = ?
        ');
        $detailStmt->execute([$order['id']]);
        $order['items'] = $detailStmt->fetchAll();
    }
    unset($order);

    jsonResponse(['success' => true, 'data' => $orders]);
}

if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;

    $items = (array)($data['items'] ?? []);
    if (empty($items)) {
        jsonResponse(['success' => false, 'message' => 'Đơn hàng chưa có sản phẩm nào.'], 400);
    }

    $paymentMethod = strtoupper(trim((string)($data['payment_method'] ?? 'CASH')));
    if (!in_array($paymentMethod, ['CASH', 'VNPAY', 'MOMO', 'VIETQR', 'BANK_TRANSFER'], true)) {
        $paymentMethod = 'CASH';
    }

    $shippingAddress = trim((string)($data['shipping_address'] ?? ($data['address'] ?? 'Nhận tại quầy')));
    $note = trim((string)($data['note'] ?? ''));
    $customerName = trim((string)($data['customer_name'] ?? 'Khách lẻ'));
    $customerPhone = trim((string)($data['customer_phone'] ?? ($data['phone'] ?? '')));

    $currentUser = getCurrentUser();
    $customerId = null;
    $staffUserId = null;

    if ($currentUser) {
        if (userHasAnyRole(['ADMIN', 'PHARMACIST', 'STAFF'])) {
            $staffUserId = $currentUser['id'];
        }
        $custStmt = $db->prepare('SELECT id FROM customers WHERE user_id = ? LIMIT 1');
        $custStmt->execute([$currentUser['id']]);
        $cust = $custStmt->fetch();
        if ($cust) {
            $customerId = (int)$cust['id'];
        }
    }

    $orderCode = 'DH-' . date('Ymd') . '-' . mt_rand(1000, 9999);
    $orderDate = date('Y-m-d H:i:s');

    $db->beginTransaction();
    try {
        $totalAmount = 0.0;

        // Tính tổng tiền
        foreach ($items as $item) {
            $medId = (int)($item['id'] ?? ($item['medicine_id'] ?? 0));
            $qty = (int)($item['quantity'] ?? ($item['qty'] ?? 1));
            $price = (float)($item['price'] ?? ($item['unit_price'] ?? 0));

            // Nếu giá chưa có thì truy vấn từ medicines
            if ($price <= 0) {
                $pStmt = $db->prepare('SELECT sale_price FROM medicines WHERE id = ?');
                $pStmt->execute([$medId]);
                $pRow = $pStmt->fetch();
                $price = $pRow ? (float)$pRow['sale_price'] : 0.0;
            }

            $totalAmount += ($qty * $price);
        }

        $paymentStatus = in_array($paymentMethod, ['VNPAY', 'MOMO', 'VIETQR'], true) ? 'PAID' : 'PAID';
        $orderStatus = 'COMPLETED';

        $orderStmt = $db->prepare('
            INSERT INTO orders (order_code, customer_id, user_id, order_date, total_amount, discount_amount, final_amount, payment_method, payment_status, order_status, shipping_address, note, created_at)
            VALUES (?, ?, ?, NOW(), ?, 0.00, ?, ?, ?, ?, ?, ?, NOW())
        ');
        $orderStmt->execute([$orderCode, $customerId, $staffUserId, $totalAmount, $totalAmount, $paymentMethod, $paymentStatus, $orderStatus, $shippingAddress, $note]);
        $orderId = (int)$db->lastInsertId();

        $detailStmt = $db->prepare('
            INSERT INTO order_details (order_id, medicine_id, batch_number, quantity, unit_price, subtotal)
            VALUES (?, ?, ?, ?, ?, ?)
        ');

        // Phân bổ lô xuất theo nguyên tắc FEFO và trừ tồn kho
        foreach ($items as $item) {
            $medId = (int)($item['id'] ?? ($item['medicine_id'] ?? 0));
            $needQty = (int)($item['quantity'] ?? ($item['qty'] ?? 1));
            $price = (float)($item['price'] ?? ($item['unit_price'] ?? 0));
            if ($price <= 0) {
                $pStmt = $db->prepare('SELECT sale_price FROM medicines WHERE id = ?');
                $pStmt->execute([$medId]);
                $pRow = $pStmt->fetch();
                $price = $pRow ? (float)$pRow['sale_price'] : 0.0;
            }

            // Tìm các lô khả dụng theo FEFO (hạn dùng gần nhất trước)
            $batchStmt = $db->prepare('SELECT id, batch_number, quantity FROM inventory WHERE medicine_id = ? AND quantity > 0 ORDER BY expiry_date ASC');
            $batchStmt->execute([$medId]);
            $batches = $batchStmt->fetchAll();

            $remaining = $needQty;
            $usedBatch = 'KHO-CHINH';

            foreach ($batches as $b) {
                if ($remaining <= 0) break;
                $usedBatch = $b['batch_number'];
                $deduct = min($remaining, (int)$b['quantity']);
                $db->prepare('UPDATE inventory SET quantity = quantity - ?, updated_at = NOW() WHERE id = ?')->execute([$deduct, $b['id']]);
                $remaining -= $deduct;
            }

            $subtotal = $needQty * $price;
            $detailStmt->execute([$orderId, $medId, $usedBatch, $needQty, $price, $subtotal]);
        }

        $db->commit();
        logActivity('CREATE_ORDER', 'ORDERS', $orderCode, "Đơn hàng mới {$orderCode} trị giá " . number_format($totalAmount) . " đ qua {$paymentMethod}");

        jsonResponse([
            'success'   => true,
            'message'   => "Đặt hàng thành công! Mã đơn: {$orderCode}",
            'orderId'   => $orderId,
            'orderCode' => $orderCode,
            'total'     => $totalAmount,
        ], 201);
    } catch (Exception $e) {
        $db->rollBack();
        error_log('Order creation error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Lỗi khi tạo đơn hàng: ' . $e->getMessage()], 500);
    }
}

if ($method === 'PUT') {
    requireRole(['ADMIN', 'PHARMACIST', 'STAFF'], true);

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: [];

    $id = (int)($data['id'] ?? 0);
    $status = trim((string)($data['status'] ?? ''));

    if ($id <= 0 || !in_array($status, ['PENDING', 'CONFIRMED', 'DELIVERING', 'COMPLETED', 'CANCELLED'], true)) {
        jsonResponse(['success' => false, 'message' => 'Dữ liệu cập nhật đơn hàng không hợp lệ.'], 400);
    }

    $stmt = $db->prepare('UPDATE orders SET order_status = ? WHERE id = ?');
    $stmt->execute([$status, $id]);

    logActivity('UPDATE_ORDER_STATUS', 'ORDERS', (string)$id, "Cập nhật trạng thái đơn ID {$id} sang {$status}");
    jsonResponse(['success' => true, 'message' => "Đã cập nhật trạng thái đơn sang {$status}."]);
}
