<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "PDO MySQL driver belum aktif (pdo_mysql).\n";
        echo "Perbaikan cepat (Windows):\n";
        echo "1) Copy C:\\Program Files\\php-8.4.12\\php.ini-development menjadi php.ini\n";
        echo "2) Di php.ini: set extension_dir=\"C:\\Program Files\\php-8.4.12\\ext\"\n";
        echo "3) Di php.ini: aktifkan extension=php_pdo_mysql dan extension=php_mysqli\n";
        echo "4) Restart server: php -S localhost:8000 -t .\n";
        exit;
    }

    $dbHost = '127.0.0.1';
    $dbName = 'micro_feedback_v2';
    $dbUser = 'root';
    $dbPass = '';
    $dbCharset = 'utf8mb4';

    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

