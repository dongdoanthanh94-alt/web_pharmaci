<?php
declare(strict_types=1);

/**
 * Tiệm thuốc Thanh Đồng - Trang chuyển hướng tự động
 */
$target = 'webphramacy/' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
header('Location: ' . $target, true, 302);
exit;
