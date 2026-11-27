<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $user = getCurrentUser();
    $sql = '
        SELECT p.*, u.full_name AS reviewer_name
        FROM prescriptions p
        LEFT JOIN users u ON p.reviewed_by = u.id
    ';
    $params = [];

    if ($user && !userHasAnyRole(['ADMIN', 'PHARMACIST'])) {
        $custStmt = $db->prepare('SELECT id FROM customers WHERE user_id = ? LIMIT 1');
        $custStmt->execute([$user['id']]);
        $cust = $custStmt->fetch();
        if ($cust) {
            $sql .= ' WHERE p.customer_id = ?';
            $params[] = $cust['id'];
        }
    }

    $sql .= ' ORDER BY CASE WHEN p.status = "PENDING" THEN 0 ELSE 1 END, p.id DESC';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $prescriptions = $stmt->fetchAll();

    jsonResponse(['success' => true, 'data' => $prescriptions]);
}

if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;

    $patientName = trim((string)($data['patientName'] ?? ($data['customer_name'] ?? '')));
    $patientPhone = trim((string)($data['patientPhone'] ?? ($data['phone'] ?? '')));
    $patientNote = trim((string)($data['patientNote'] ?? ($data['symptoms_note'] ?? '')));
    $imageBase64 = (string)($data['image_base64'] ?? '');

    if ($patientName === '' || $patientPhone === '') {
        jsonResponse(['success' => false, 'message' => 'Vui lòng nhập họ tên và số điện thoại người bệnh.'], 400);
    }

    $imagePath = 'img/Decolgen.jpg';

    // Lưu ảnh nếu có upload file hoặc base64
    if (isset($_FILES['prescription_file']) && $_FILES['prescription_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/prescriptions/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $filename = 'rx_' . date('Ymd_His') . '_' . mt_rand(100, 999) . '.' . pathinfo($_FILES['prescription_file']['name'], PATHINFO_EXTENSION);
        move_uploaded_file($_FILES['prescription_file']['tmp_name'], $uploadDir . $filename);
        $imagePath = 'uploads/prescriptions/' . $filename;
    } elseif ($imageBase64 !== '' && preg_match('/^data:image\/(\w+);base64,/', $imageBase64, $type)) {
        $uploadDir = __DIR__ . '/../uploads/prescriptions/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $dataImg = substr($imageBase64, strpos($imageBase64, ',') + 1);
        $dataImg = base64_decode($dataImg);
        $ext = strtolower($type[1]);
        $filename = 'rx_' . date('Ymd_His') . '_' . mt_rand(100, 999) . '.' . $ext;
        file_put_contents($uploadDir . $filename, $dataImg);
        $imagePath = 'uploads/prescriptions/' . $filename;
    }

    $user = getCurrentUser();
    $customerId = null;
    if ($user) {
        $cStmt = $db->prepare('SELECT id FROM customers WHERE user_id = ? LIMIT 1');
        $cStmt->execute([$user['id']]);
        $c = $cStmt->fetch();
        if ($c) {
            $customerId = (int)$c['id'];
        }
    }

    $stmt = $db->prepare('
        INSERT INTO prescriptions (customer_id, customer_name, phone, symptoms_note, image_path, status, created_at)
        VALUES (?, ?, ?, ?, ?, "PENDING", NOW())
    ');
    $stmt->execute([$customerId, $patientName, $patientPhone, $patientNote, $imagePath]);
    $rxId = (int)$db->lastInsertId();

    logActivity('UPLOAD_PRESCRIPTION', 'PRESCRIPTIONS', (string)$rxId, "Bệnh nhân {$patientName} ({$patientPhone}) gửi đơn thuốc số hóa #{$rxId}");

    jsonResponse([
        'success'        => true,
        'message'        => 'Đơn thuốc y tế đã được tải lên bảo mật thành công! Dược sĩ sẽ thẩm định trong vòng 5 phút.',
        'prescriptionId' => $rxId,
    ], 201);
}

if ($method === 'PUT') {
    requireRole(['ADMIN', 'PHARMACIST'], true);

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: [];

    $id = (int)($data['id'] ?? 0);
    $status = strtoupper(trim((string)($data['status'] ?? 'APPROVED')));
    $note = trim((string)($data['review_note'] ?? 'Đơn thuốc hợp lệ, đã thẩm định.'));

    if ($id <= 0 || !in_array($status, ['APPROVED', 'REJECTED'], true)) {
        jsonResponse(['success' => false, 'message' => 'Dữ liệu duyệt đơn thuốc không hợp lệ.'], 400);
    }

    $userId = (int)($_SESSION['user_id'] ?? 2);

    $stmt = $db->prepare('
        UPDATE prescriptions
        SET status = ?, reviewed_by = ?, reviewed_at = NOW(), review_note = ?
        WHERE id = ?
    ');
    $stmt->execute([$status, $userId, $note, $id]);

    logActivity('REVIEW_PRESCRIPTION', 'PRESCRIPTIONS', (string)$id, "Dược sĩ thẩm định đơn #{$id}: {$status}");

    jsonResponse(['success' => true, 'message' => "Đã thẩm định và cập nhật đơn thuốc #{$id} sang {$status}!"]);
}
