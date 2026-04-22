<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
set_time_limit(120);
ini_set('memory_limit', '512M');

header('Content-Type: application/json');
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../config/db.php';
$config = require __DIR__ . '/../config/jwt.php';

use Firebase\JWT\JWT;

if (!empty($_POST)) {
    $data = $_POST;
} else {
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);
}
if (!isset($data['email']) || !isset($data['password'])) {
    http_response_code(400);
    exit(json_encode(['error' => 'Email dan Password wajib diisi']));
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
$stmt->execute([$data['email']]);
$user = $stmt->fetch();

if (!$user || !password_verify($data['password'], $user['password_hash'])) {
    http_response_code(401);
    exit(json_encode(['error' => 'Login gagal']));
}

try {
    $payload = [
        'iss' => $config['issuer'],
        'iat' => time(),
        'exp' => time() + $config['expire'],
        'uid' => $user['id'],
        'email' => $user['email'],
        'name' => $user['name'],
        'unit_id' => $user['unit_id'],
        'role' => $user['role']
    ];

    $jwt = JWT::encode($payload, $config['secret'], 'HS256');

    echo json_encode([
        'success' => true,
        'token'   => $jwt,
        'role'    => $user['role'],
        'name'    => $user['name'],
        'email'   => $user['email']
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Server JWT Error: ' . $e->getMessage()
    ]);
}
