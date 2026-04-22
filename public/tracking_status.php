<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth_user = requireAuth(['STAFF']);

$stmt = $pdo->prepare("
    SELECT draft_id
    FROM tracking_sessions
    WHERE pegawai_id = ?
      AND ended_at IS NULL
    LIMIT 1
");

$stmt->execute([$auth_user->uid]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'active' => $row ? true : false,
    'draft_id' => $row['draft_id'] ?? null
]);