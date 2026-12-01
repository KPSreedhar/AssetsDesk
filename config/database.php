<?php
declare(strict_types=1);

// Local XAMPP configuration. Set DB_PASSWORD in Apache's environment or
// enter your local MySQL password in $pass below. Do not commit credentials.
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$name = getenv('DB_DATABASE') ?: 'it_asset_manager_2_0';
$user = getenv('DB_USERNAME') ?: 'root';
$pass = getenv('DB_PASSWORD');
if ($pass === false) {
    $pass = 'dqsdqs'; // Replace with your local MySQL password if needed.
}
$dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
$options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_STRINGIFY_FETCHES=>false];
try {
    $pdo = new PDO($dsn,$user,$pass,$options);
} catch (PDOException $e) {
    error_log('Database connection failed: '.$e->getMessage());
    http_response_code(503);
    exit('Database unavailable. Check config/database.php and the MySQL service.');
}
