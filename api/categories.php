<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();
$sql = '
    SELECT c.*, COUNT(m.id) AS medicine_count
    FROM categories c
    LEFT JOIN medicines m ON c.id = m.category_id AND m.status = "ACTIVE"
    WHERE c.status = "ACTIVE"
    GROUP BY c.id
    ORDER BY c.id ASC
';
$categories = $db->query($sql)->fetchAll();

jsonResponse(['success' => true, 'data' => $categories]);
