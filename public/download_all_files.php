<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

requireAuth(['KEUANGAN','STAFF','KETUA_TIM','PIMPINAN']);

$draft_id = $_GET['draft_id'] ?? null;

if (!$draft_id) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "draft_id wajib"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            l.file_laporan,
            d.signed_pdf_path,
            d.sppd_pdf_path,
            d.undangan_pdf_path
        FROM laporan_perjalanan l
        JOIN draft_tugas_pegawai d ON d.id = l.draft_id
        WHERE l.draft_id = ?
    ");
    $stmt->execute([$draft_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmtBukti = $pdo->prepare("
        SELECT file_path
        FROM laporan_bukti
        WHERE draft_id = ?
    ");
    $stmtBukti->execute([$draft_id]);
    $buktiList = $stmtBukti->fetchAll(PDO::FETCH_ASSOC);

    if (!$data) {
        throw new Exception("Data tidak ditemukan");
    }

    $rootPath = $_SERVER['DOCUMENT_ROOT'];
    $zipDir = $rootPath . '/storage/zip/';

    if (!is_dir($zipDir)) {
        mkdir($zipDir, 0777, true);
    }

    $zipName = "Laporan_{$draft_id}_" . time() . ".zip";
    $zipPath = $zipDir . $zipName;

    $zip = new ZipArchive();

    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        throw new Exception("Gagal membuat ZIP");
    }

    function addFileToZip($zip, $rootPath, $filePath, $folder = '', $rename = null) {
        if (!$filePath) return;

        $fullPath = $rootPath . '/' . $filePath;

        if (file_exists($fullPath)) {
            $fileName = $rename ?: basename($filePath);
            $zip->addFile($fullPath, $folder . $fileName);
        }
    }
    addFileToZip($zip, $rootPath, $data['file_laporan'], 'laporan/', 'laporan.docx');
    addFileToZip($zip, $rootPath, $data['signed_pdf_path'], 'surat/', 'surat_tugas.pdf');
    addFileToZip($zip, $rootPath, $data['sppd_pdf_path'], 'sppd/', 'sppd.pdf');
    addFileToZip($zip, $rootPath, $data['undangan_pdf_path'], 'undangan/', 'undangan.pdf');

    foreach ($buktiList as $i => $bukti) {
        $ext = pathinfo($bukti['file_path'], PATHINFO_EXTENSION);
        addFileToZip(
            $zip,
            $rootPath,
            $bukti['file_path'],
            'bukti/',
            'bukti_' . ($i + 1) . '.' . $ext
        );
    }

    $zip->close();

    echo json_encode([
        "success" => true,
        "url" => "https://surat-laporan-ppdsdm.web.id/storage/zip/" . $zipName
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}