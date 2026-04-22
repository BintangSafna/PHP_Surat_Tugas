<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

$auth = requireAuth('STAFF');

if (!isset($_FILES['pdf']) || !isset($_POST['draft_id'])) {
    http_response_code(400);
    echo json_encode(['message' => 'PDF dan draft_id wajib']);
    exit;
}

$draftId = $_POST['draft_id'];

$filename = uniqid('undangan_') . '.pdf';
$relativePath = 'uploads/undangan/' . $filename;

$targetDir = __DIR__ . '/../../uploads/undangan/';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0775, true);
}

if (!move_uploaded_file($_FILES['pdf']['tmp_name'], $targetDir . $filename)) {
    http_response_code(500);
    echo json_encode(['message' => 'Upload gagal']);
    exit;
}

$stmt = $pdo->prepare("
    UPDATE draft_tugas_pegawai
    SET undangan_pdf_path = ?
    WHERE id = ?
");
$stmt->execute([$relativePath, $draftId]);

echo json_encode([
    'success' => true,
    'path' => $relativePath
]);