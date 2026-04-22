<?php

$host = "localhost";
$db   = "suratlap_ppsdm_db";
$user = "suratlap_ppsdm";
$pass = "ppsdmkhit123***";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'DB Connection failed'
    ]);
    exit;
}