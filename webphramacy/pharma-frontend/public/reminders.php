<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth_helpers.php';

pharmacy_require_roles(['CUSTOMER']);
header('Location: ../../index.php?view=reminder', true, 302);
exit;
