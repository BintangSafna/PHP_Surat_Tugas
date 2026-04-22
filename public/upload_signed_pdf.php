<?php
header('Content-Type: application/json');

require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/../config/db.php';

$auth = requireAuth('SECRETARY');

if (!isset($_FILES['pdf']) || !isset($_POST['draft_id'])) {
    http_response_code(400);
    echo json_encode(['message' => 'PDF dan draft_id wajib']);
    exit;
}

$draftId = $_POST['draft_id'];

$filename = uniqid('signed_') . '.pdf';
$relativePath = 'uploads/signed/' . $filename;

$targetDir = __DIR__ . '/../uploads/signed/';
$target = $targetDir . $filename;

if (!is_dir($targetDir)) {
    mkdir($targetDir, 0775, true);
}

if (!move_uploaded_file($_FILES['pdf']['tmp_name'], $target)) {
    http_response_code(500);
    echo json_encode([
        'message' => 'Upload gagal',
        'error' => error_get_last()
    ]);
    exit;
}

$stmt = $pdo->prepare("
    UPDATE draft_tugas_pegawai
    SET signed_pdf_path = ?, status = 'SIGNED_BY_ADMIN'
    WHERE id = ?
");
$stmt->execute([$relativePath, $draftId]);

echo json_encode([
    'success' => true,
    'path' => $relativePath
]);