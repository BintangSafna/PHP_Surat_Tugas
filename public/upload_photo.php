<?php
header('Content-Type: application/json');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../config/db.php';
$config = require __DIR__ . '/../config/jwt.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/* Auth */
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
    exit(json_encode(['error' => 'Invalid token']));
}

/* File */
if (!isset($_FILES['photo'])) {
    http_response_code(400);
    exit(json_encode(['error' => 'File tidak ditemukan']));
}

$dir = __DIR__ . '/../uploads/profile/';
if (!is_dir($dir)) mkdir($dir, 0755, true);

$filename = uniqid() . '.jpg';
move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $filename);

/* Simpan path */
$path = "uploads/profile/$filename";
$stmt = $pdo->prepare("UPDATE users SET photo_path=? WHERE id=?");
$stmt->execute([$path, $uid]);

echo json_encode([
    'success' => true,
    'path' => $path
]);