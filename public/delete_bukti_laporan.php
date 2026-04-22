<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth = requireAuth(['STAFF']);

$id = $_POST['id'] ?? null;

if (!$id) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "id wajib"
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT file_path 
        FROM laporan_bukti 
        WHERE id = ?
    ");
    $stmt->execute([$id]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$file) {
        throw new Exception("Bukti tidak ditemukan");
    }

    // hapus file fisik
    $fullPath = $_SERVER['DOCUMENT_ROOT'] . "/" . $file['file_path'];
    if (file_exists($fullPath)) {
        unlink($fullPath);
    }

    // hapus dari DB
    $del = $pdo->prepare("DELETE FROM laporan_bukti WHERE id=?");
    $del->execute([$id]);

    echo json_encode([
        "success" => true
    ]);

} catch (Throwable $e) {

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}