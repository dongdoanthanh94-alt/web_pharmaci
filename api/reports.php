<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDBConnection();

// 1. Doanh thu hôm nay
$todayStmt = $db->query('SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE DATE(order_date) = CURRENT_DATE AND order_status <> "CANCELLED"');
$todayRevenue = (float)$todayStmt->fetchColumn();

// 2. Tổng doanh thu
$totalRevStmt = $db->query('SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE order_status <> "CANCELLED"');
$totalRevenue = (float)$totalRevStmt->fetchColumn();

// 3. Tổng số đơn hàng
$orderCountStmt = $db->query('SELECT COUNT(*) FROM orders');
$orderCount = (int)$orderCountStmt->fetchColumn();

// 4. Số mặt hàng thuốc đang hoạt động
$medCountStmt = $db->query('SELECT COUNT(*) FROM medicines WHERE status = "ACTIVE"');
$medCount = (int)$medCountStmt->fetchColumn();

// 5. Số tài khoản người dùng
$userCountStmt = $db->query('SELECT COUNT(*) FROM users WHERE status = "ACTIVE"');
$userCount = (int)$userCountStmt->fetchColumn();

// 6. Số lượng thuốc sắp hết hàng (tồn <= min_threshold)
$lowStockStmt = $db->query('SELECT COUNT(*) FROM inventory WHERE quantity <= min_threshold');
$lowStockCount = (int)$lowStockStmt->fetchColumn();

// 7. Số lượng thuốc cận hạn sử dụng (<= 90 ngày)
$nearExpiryStmt = $db->query('SELECT COUNT(*) FROM inventory WHERE expiry_date <= DATE_ADD(CURRENT_DATE, INTERVAL 90 DAY)');
$nearExpiryCount = (int)$nearExpiryStmt->fetchColumn();

// 8. Thống kê doanh thu 7 ngày gần nhất
$chartStmt = $db->query('
    SELECT DATE(order_date) AS order_day, COALESCE(SUM(final_amount), 0) AS daily_total
    FROM orders
    WHERE order_date >= DATE_SUB(CURRENT_DATE, INTERVAL 6 DAY)
      AND order_status <> "CANCELLED"
    GROUP BY DATE(order_date)
    ORDER BY order_day ASC
');
$dailyData = $chartStmt->fetchAll();

jsonResponse([
    'success' => true,
    'data' => [
        'todayRevenue'    => $todayRevenue,
        'totalRevenue'    => $totalRevenue,
        'orderCount'      => $orderCount,
        'medicineCount'   => $medCount,
        'userCount'       => $userCount,
        'lowStockCount'   => $lowStockCount,
        'nearExpiryCount' => $nearExpiryCount,
        'dailyRevenue'    => $dailyData,
    ]
]);
