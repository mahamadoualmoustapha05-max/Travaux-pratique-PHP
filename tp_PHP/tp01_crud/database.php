<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $localConfigPath = dirname(__DIR__) . '/config.local.php';
    $localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
    if (!is_array($localConfig)) {
        throw new RuntimeException('La configuration locale MySQL est invalide.');
    }

    $dsn = getenv('TP_PHP_DSN');
    if ($dsn === false) {
        $dsn = $localConfig['dsn'] ?? 'mysql:host=127.0.0.1;port=3307;dbname=tp_php;charset=utf8mb4';
    }
    $user = getenv('TP_PHP_DB_USER');
    if ($user === false) {
        $user = $localConfig['user'] ?? 'root';
    }
    $password = getenv('TP_PHP_DB_PASSWORD');
    if ($password === false) {
        $password = $localConfig['password'] ?? '';
    }
    if (!is_string($dsn) || !is_string($user) || !is_string($password)) {
        throw new RuntimeException('La configuration locale MySQL est invalide.');
    }

    $connection = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $connection;
}
