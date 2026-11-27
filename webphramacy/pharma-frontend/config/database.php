<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../config/database.php';

function pharmacy_database_connection(): PDO
{
    return getDBConnection();
}
