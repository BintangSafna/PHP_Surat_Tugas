<?php
header('Content-Type: application/json');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../config/db.php';
$config = require __DIR__ . '/../config/jwt.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/* Ambil token */
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    exit(json_encode(['error' => 'Unauthorized']));
}

$token = str_replace('Bearer ', '', $headers['Authorization']);

try {
    $decoded = JWT::decode($token, new Key($config['secret'], 'HS256'));
    $uid = $decoded->uid;
} catch (Exception $e) {
    http_response_code(401);
    exit(json_encode(['error' => 'Token invalid']));
}

/* Ambil email baru */
$email = $_POST['email'] ?? null;

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit(json_encode(['error' => 'Email tidak valid']));
}

/* Cek email sudah dipakai */
$check = $pdo->prepare("SELECT id FROM users WHERE email=? AND id!=?");
$check->execute([$email, $uid]);
if ($check->fetch()) {
    http_response_code(409);
    exit(json_encode(['error' => 'Email sudah digunakan']));
}

/* Update */
$stmt = $pdo->prepare("UPDATE users SET email=? WHERE id=?");
$stmt->execute([$email, $uid]);

echo json_encode([
    'success' => true,
    'email' => $email
]);