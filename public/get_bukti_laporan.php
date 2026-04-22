<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

requireAuth(['STAFF','KEUANGAN','KETUA_TIM','PIMPINAN']);

$draft_id = $_GET['draft_id'] ?? null;

if (!$draft_id) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "draft_id wajib"
    ]);
    exit;
}

try {

    $stmt = $pdo->prepare("
        SELECT 
            id,
            jenis,
            file_path,
            created_at
        FROM laporan_bukti
        WHERE draft_id = ?
        ORDER BY created_at DESC
    ");

    $stmt->execute([$draft_id]);

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "data" => $data
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}