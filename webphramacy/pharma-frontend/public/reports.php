<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth_helpers.php';

pharmacy_require_roles(['ADMIN']);
header('Location: ../../index.php?view=reports', true, 302);
exit;
