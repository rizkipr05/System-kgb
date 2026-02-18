<?php

$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbName = getenv('DB_NAME') ?: 'sistem_kgb';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbCharset = getenv('DB_CHARSET') ?: 'utf8mb4';
$dbSocket = getenv('DB_SOCKET') ?: '/opt/lampp/var/mysql/mysql.sock';

$dsnCandidates = [
    "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}",
    "mysql:host=127.0.0.1;dbname={$dbName};charset={$dbCharset}",
    "mysql:unix_socket={$dbSocket};dbname={$dbName};charset={$dbCharset}",
];

$pdo = null;
$lastError = null;

foreach ($dsnCandidates as $dsn) {
    try {
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        break;
    } catch (PDOException $e) {
        $lastError = $e;
    }
}

if (!$pdo) {
    http_response_code(500);
    exit('Koneksi database gagal: ' . ($lastError ? $lastError->getMessage() : 'Unknown error'));
}
