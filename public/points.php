<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth_user = requireAuth(['PEGAWAI', 'KETUA_TIM', 'PIMPINAN']);

$draftId = $_GET['draft_id'] ?? null;
if (!$draftId) {
    http_response_code(400);
    echo json_encode(["error" => "draft_id required"]);
    exit;
}

$userId = $auth_user->uid;
$role   = $auth_user->role;

$sqlCheck = "
SELECT id, pegawai_id
FROM tracking_sessions
WHERE draft_id = :draft_id
";

$params = ['draft_id' => $draftId];

if ($role === 'PEGAWAI') {
    $sqlCheck .= " AND pegawai_id = :user_id";
    $params['user_id'] = $userId;
}

$stmt = $pdo->prepare($sqlCheck);
$stmt->execute($params);

if (!$stmt->fetch()) {
    http_response_code(403);
    echo json_encode(["error" => "forbidden"]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT latitude, longitude, created_at
    FROM tracking_points
    WHERE draft_id = :draft_id
    ORDER BY created_at ASC
");
$stmt->execute(['draft_id' => $draftId]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));