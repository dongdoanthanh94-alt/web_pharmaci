<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();
$sql = '
    SELECT a.*, u.full_name AS user_name, u.username
    FROM activity_logs a
    LEFT JOIN users u ON a.user_id = u.id
    ORDER BY a.id DESC
    LIMIT 100
';
$logs = $db->query($sql)->fetchAll();

jsonResponse(['success' => true, 'data' => $logs]);
