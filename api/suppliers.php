<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();
$sql = '
    SELECT s.*, COUNT(m.id) AS medicine_count
    FROM suppliers s
    LEFT JOIN medicines m ON s.id = m.supplier_id AND m.status = "ACTIVE"
    WHERE s.status = "ACTIVE"
    GROUP BY s.id
    ORDER BY s.id ASC
';
$suppliers = $db->query($sql)->fetchAll();

jsonResponse(['success' => true, 'data' => $suppliers]);
