<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

$auth = requireAuth([
    'STAFF',
    'SECRETARY',
    'KETUA_TIM',
    'PIMPINAN',
    'KEUANGAN'
]);

$input = json_decode(file_get_contents("php://input"), true);

if (!isset($input['id'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'ID draft wajib dikirim'
    ]);
    exit;
}

$draftId = $input['id'];

if ($auth->role === 'STAFF') {
    $stmt = $pdo->prepare("
        SELECT id FROM draft_tugas_pegawai
        WHERE id = ? AND pegawai_id = ?
    ");
    $stmt->execute([$draftId, $auth->uid]);

    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Tidak diizinkan menghapus draft ini'
        ]);
        exit;
    }
}

try {
    $stmt = $pdo->prepare("
        SELECT signed_pdf_path 
        FROM draft_tugas_pegawai 
        WHERE id = ?
    ");
    $stmt->execute([$draftId]);
    $draft = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$draft) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Draft tidak ditemukan'
        ]);
        exit;
    }

    if (!empty($draft['signed_pdf_path'])) {
        $filePath = realpath(__DIR__ . '/../' . $draft['signed_pdf_path']);
    if ($filePath && file_exists($filePath)) {
         @unlink($filePath); 
        }
    }

    $deleteStmt = $pdo->prepare("
        DELETE FROM draft_tugas_pegawai
        WHERE id = ?
    ");
    $deleteStmt->execute([$draftId]);

    echo json_encode([
        'success' => true,
        'message' => 'Draft berhasil dihapus'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menghapus draft',
        'error' => $e->getMessage()
    ]);
}