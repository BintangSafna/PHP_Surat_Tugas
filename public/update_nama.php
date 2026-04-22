<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../config/db.php';
$config = require __DIR__ . '/../config/jwt.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

header('Content-Type: application/json');

$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    exit(json_encode(['error' => 'Unauthorized']));
}

$token = str_replace('Bearer ', '', $headers['Authorization']);

$data = $_POST;
if (!isset($data['name'])) {
    http_response_code(400);
    exit(json_encode(['error' => 'Name required']));
}

try {
    $decoded = JWT::decode($token, new Key($config['secret'], 'HS256'));
    $uid = $decoded->uid;

    $stmt = $pdo->prepare("UPDATE users SET name=? WHERE id=?");
    $stmt->execute([$data['name'], $uid]);

    echo json_encode([
        'success' => true,
        'name' => $data['name']
    ]);

} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
}