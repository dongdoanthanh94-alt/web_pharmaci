<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];
$user = getCurrentUser();
$userId = $user ? $user['id'] : 4; // Mặc định tài khoản demo nếu chưa đăng nhập

if ($method === 'GET') {
    $stmt = $db->prepare('SELECT * FROM reminders WHERE user_id = ? OR user_id = 4 ORDER BY reminder_time ASC');
    $stmt->execute([$userId]);
    $reminders = $stmt->fetchAll();

    $grouped = [
        'MORNING' => [],
        'NOON'    => [],
        'EVENING' => [],
    ];
    $totalCount = count($reminders);
    $takenCount = 0;

    foreach ($reminders as $r) {
        $sess = $r['session_time'];
        if (isset($grouped[$sess])) {
            $grouped[$sess][] = $r;
        }
        if ((int)$r['is_taken'] === 1) {
            $takenCount++;
        }
    }

    $adherenceRate = $totalCount > 0 ? (int)round(($takenCount / $totalCount) * 100) : 0;

    jsonResponse([
        'success'       => true,
        'data'          => $reminders,
        'grouped'       => $grouped,
        'adherenceRate' => $adherenceRate,
        'takenCount'    => $takenCount,
        'totalCount'    => $totalCount,
    ]);
}

if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: $_POST;

    $name = trim((string)($data['medicine_name'] ?? ($data['name'] ?? '')));
    $session = strtoupper(trim((string)($data['session'] ?? 'MORNING')));
    $time = trim((string)($data['time'] ?? '08:00'));
    $dose = trim((string)($data['dosage'] ?? ($data['dose'] ?? '1 viên')));

    if ($name === '') {
        jsonResponse(['success' => false, 'message' => 'Vui lòng nhập tên thuốc cần nhắc.'], 400);
    }
    if (!in_array($session, ['MORNING', 'NOON', 'EVENING'], true)) {
        $session = 'MORNING';
    }

    $stmt = $db->prepare('INSERT INTO reminders (user_id, session_time, reminder_time, medicine_name, dosage, is_taken, reminder_date, created_at) VALUES (?, ?, ?, ?, ?, 0, CURRENT_DATE, NOW())');
    $stmt->execute([$userId, $session, $time, $name, $dose]);
    $reminderId = (int)$db->lastInsertId();

    jsonResponse([
        'success'    => true,
        'message'    => "Đã thêm lịch nhắc uống {$name} vào buổi {$session}!",
        'reminderId' => $reminderId,
    ], 201);
}

if ($method === 'PUT') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?: [];

    $id = (int)($data['id'] ?? 0);
    $taken = !empty($data['taken']) || !empty($data['is_taken']) ? 1 : 0;

    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID lịch nhắc không hợp lệ.'], 400);
    }

    $stmt = $db->prepare('UPDATE reminders SET is_taken = ? WHERE id = ?');
    $stmt->execute([$taken, $id]);

    jsonResponse(['success' => true, 'message' => 'Đã cập nhật trạng thái uống thuốc!']);
}

if ($method === 'DELETE') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID lịch nhắc không hợp lệ.'], 400);
    }

    $stmt = $db->prepare('DELETE FROM reminders WHERE id = ?');
    $stmt->execute([$id]);

    jsonResponse(['success' => true, 'message' => 'Đã xóa lịch nhắc uống thuốc thành công!']);
}
