<?php
$host = 'localhost';
$dbname = 'kwandlovu_restaurant';
$username = 'root';
$password = '';
$pdo = null;
try {
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    // The homepage can still display its starter menu before the database is configured.
}
