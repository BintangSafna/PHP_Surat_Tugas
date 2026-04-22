<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth_user = requireAuth(['STAFF']);
$input = json_decode(file_get_contents("php://input"), true);

$stmt = $pdo->prepare("
    INSERT INTO tracking_points
    (draft_id, latitude, longitude, accuracy, pegawai_id)
    VALUES (?, ?, ?, ?, ?)
");

$stmt->execute([
    $input['draft_id'],
    $input['latitude'],
    $input['longitude'],
    $input['accuracy'],
    $auth_user->uid
]);

echo json_encode(["success" => true]);