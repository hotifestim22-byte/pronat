<?php
declare(strict_types=1);

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    $localEnvironment = parse_ini_file($envFile, false, INI_SCANNER_RAW);
    if ($localEnvironment === false) {
        http_response_code(500);
        exit('Skedari .env nuk mund të lexohet.');
    }

    foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USERNAME', 'DB_PASSWORD'] as $key) {
        if (getenv($key) === false && isset($localEnvironment[$key])) {
            putenv($key . '=' . $localEnvironment[$key]);
        }
    }
}

$host = getenv('DB_HOST');
$port = filter_var(getenv('DB_PORT'), FILTER_VALIDATE_INT);
$dbname = getenv('DB_NAME');
$username = getenv('DB_USERNAME');
$password = getenv('DB_PASSWORD');
$charset = 'utf8mb4';

if (!$host || !$port || !$dbname || !$username || $password === false) {
    http_response_code(500);
    exit('Mungon konfigurimi i databazës. Kontrolloni variablat DB_* në host.');
}

try {
    $GLOBALS['pdo'] = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Nuk u lidh me databazën. Importoni schema.sql në MySQL.');
}