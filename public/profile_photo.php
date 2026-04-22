<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../config/db.php';
$config = require __DIR__ . '/../config/jwt.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

header('Content-Type: application/json');

$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'error' => 'Unauthorized']));
}

$token = str_replace('Bearer ', '', $headers['Authorization']);

try {
    $decoded = JWT::decode($token, new Key($config['secret'], 'HS256'));
    $uid = (int)$decoded->uid;
} catch (Exception $e) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'error' => 'Token invalid']));
}

$stmt = $pdo->prepare(
    "SELECT name, email, photo_path FROM users WHERE id = :id"
);
$stmt->bindValue(':id', $uid, PDO::PARAM_INT);
$stmt->execute();

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit(json_encode(['success' => false, 'error' => 'User not found']));
}

echo json_encode([
    'success' => true,
    'data' => [
        'name' => $user['name'],
        'email' => $user['email'],
        'photo' => $user['photo_path']
    ]
]);