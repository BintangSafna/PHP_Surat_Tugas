<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth_user = requireAuth(['STAFF']);

$input = json_decode(file_get_contents("php://input"), true);

if (!isset($input['draft_id'])) {
    http_response_code(400);
    echo json_encode(["error" => "draft_id required"]);
    exit;
}

$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare("
        UPDATE tracking_sessions 
        SET ended_at = NOW()
        WHERE draft_id = :draft_id 
        AND pegawai_id = :pegawai_id
        AND ended_at IS NULL
    ");

    $stmt->execute([
        'draft_id' => $input['draft_id'],
        'pegawai_id' => $auth_user->uid
    ]);

    if ($stmt->rowCount() === 0) {
        throw new Exception("Tracking session not found");
    }

    $stmt2 = $pdo->prepare("
        UPDATE draft_tugas_pegawai
        SET status = 'LAPORAN_DRAFT'
        WHERE id = :draft_id
    ");

    $stmt2->execute([
        'draft_id' => $input['draft_id']
    ]);

    $pdo->commit();

    echo json_encode(["success" => true]);

} catch (Exception $e) {

    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}