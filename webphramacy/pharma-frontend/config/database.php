<?php
declare(strict_types=1);

/**
 * Create a PDO connection to SQL Server.
 *
 * Configure SQLSERVER_HOST, SQLSERVER_DATABASE, and either
 * SQLSERVER_TRUSTED_CONNECTION=true or SQLSERVER_USERNAME/SQLSERVER_PASSWORD.
 *
 * @throws RuntimeException when the SQL Server PDO driver or configuration is missing.
 * @throws PDOException when SQL Server rejects the connection.
 */
function pharmacy_sqlserver_connection(): PDO
{
    if (!extension_loaded('pdo_sqlsrv')) {
        throw new RuntimeException(
            'The PHP pdo_sqlsrv extension is required to connect to SQL Server.'
        );
    }

    $host = getenv('SQLSERVER_HOST') ?: 'localhost';
    $database = getenv('SQLSERVER_DATABASE') ?: 'PharmacyCare';
    $useTrustedConnection = strtolower(getenv('SQLSERVER_TRUSTED_CONNECTION') ?: 'false') === 'true';

    $dsn = sprintf(
        'sqlsrv:Server=%s;Database=%s;Encrypt=%s;TrustServerCertificate=%s',
        $host,
        $database,
        getenv('SQLSERVER_ENCRYPT') ?: '1',
        getenv('SQLSERVER_TRUST_SERVER_CERTIFICATE') ?: '1'
    );

    $username = null;
    $password = null;
    if (!$useTrustedConnection) {
        $username = getenv('SQLSERVER_USERNAME') ?: '';
        $password = getenv('SQLSERVER_PASSWORD') ?: '';
        if ($username === '' || $password === '') {
            throw new RuntimeException(
                'Set SQLSERVER_USERNAME and SQLSERVER_PASSWORD, or enable SQLSERVER_TRUSTED_CONNECTION.'
            );
        }
    } else {
        $dsn .= ';Trusted_Connection=Yes';
    }

    return new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
