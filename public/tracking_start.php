<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth_user = requireAuth(['STAFF']);

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['draft_id'])) {
    http_response_code(400);
    exit(json_encode([
        'error' => true,
        'message' => 'draft_id wajib diisi'
    ]));
}

$draftId = $input['draft_id'];
$userId  = $auth_user->uid;

try {
    $stmt = $pdo->prepare("
        SELECT id FROM draft_tugas_pegawai
        WHERE id = ? AND pegawai_id = ?
    ");
    $stmt->execute([$draftId, $userId]);

    if (!$stmt->fetch()) {
        http_response_code(403);
        exit(json_encode([
            'error' => true,
            'message' => 'Draft bukan milik Anda'
        ]));
    }

    $stmt = $pdo->prepare("
        SELECT id FROM tracking_sessions
        WHERE draft_id = ? AND ended_at IS NULL
        LIMIT 1
    ");
    $stmt->execute([$draftId]);

    if ($stmt->fetch()) {
        echo json_encode([
            'success' => true,
            'message' => 'Tracking sudah aktif'
        ]);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO tracking_sessions (draft_id, pegawai_id, started_at)
        VALUES (?, ?, NOW())
    ");
    $stmt->execute([$draftId, $userId]);

    echo json_encode([
        'success' => true,
        'message' => 'Tracking dimulai'
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}