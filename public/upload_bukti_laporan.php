<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth = requireAuth(['STAFF']);

if (!isset($_POST['draft_id']) || !isset($_POST['jenis'])) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "draft_id dan jenis wajib"
    ]);
    exit;
}

if (!isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "File wajib"
    ]);
    exit;
}

$draftId = $_POST['draft_id'];
$jenis = $_POST['jenis'];

try {

    $check = $pdo->prepare("
        SELECT status FROM draft_tugas_pegawai
        WHERE id=? AND pegawai_id=?
    ");
    $check->execute([$draftId, $auth->uid]);
    $status = $check->fetchColumn();

    if (!$status) {
        throw new Exception("Draft tidak ditemukan");
    }

    if (!in_array($status, ['LAPORAN_DRAFT','LAPORAN_DITOLAK','LAPORAN_DIAJUKAN'])) {
        throw new Exception("Status tidak valid untuk upload bukti");
    }

    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . "/storage/bukti/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $originalName = $_FILES['file']['name'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!$ext) {
        $mime = mime_content_type($_FILES['file']['tmp_name']);

        if ($mime === 'application/pdf') {
            $ext = 'pdf';
        } elseif ($mime === 'image/jpeg') {
            $ext = 'jpg';
        } elseif ($mime === 'image/png') {
            $ext = 'png';
        } else {
            $ext = 'bin';
        }
    }
    $filename = uniqid("bukti_") . "." . $ext;

    $path = $uploadDir . $filename;

    if (!move_uploaded_file($_FILES['file']['tmp_name'], $path)) {
        throw new Exception("Upload gagal");
    }

    $relative = "storage/bukti/" . $filename;

    $stmt = $pdo->prepare("
        INSERT INTO laporan_bukti
        (id,draft_id,jenis,file_path)
        VALUES (UUID(),?,?,?)
    ");

    $stmt->execute([
        $draftId,
        $jenis,
        $relative
    ]);

    echo json_encode([
        "success" => true,
        "path" => $relative
    ]);

} catch (Throwable $e) {

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}