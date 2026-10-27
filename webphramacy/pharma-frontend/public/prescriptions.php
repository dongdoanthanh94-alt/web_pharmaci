<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth_helpers.php';

pharmacy_require_roles(['CUSTOMER', 'SALES_STAFF', 'PHARMACIST', 'ADMIN']);
header('Location: ../../index.php?view=prescription', true, 302);
exit;
