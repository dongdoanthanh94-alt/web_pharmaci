<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth_helpers.php';

pharmacy_require_roles(['ADMIN', 'SALES_STAFF', 'PHARMACIST', 'WAREHOUSE']);
header('Location: ../../index.php?view=warehouse-fefo', true, 302);
exit;
