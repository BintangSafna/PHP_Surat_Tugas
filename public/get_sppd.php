<?php
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$draftId = $_GET['draft_id'] ?? null;

if (!$draftId) {
    http_response_code(400);
    echo json_encode(['error' => 'draft_id wajib']);
    exit;
}

$stmt = $pdo->prepare("
        SELECT
            nomor_surat,
            tanggal_surat,
            tingkat_biaya,
            mata_anggaran_kegiatan,
            asal_berangkat,
            kota_tujuan,
            tanggal_berangkat,
            tanggal_pulang,
            transportasi,
            tujuan_perjalanan,
            docx_path
        FROM sppd
        WHERE draft_id = ?
        LIMIT 1
    ");
    
$stmt->execute([$draftId]);

$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    echo json_encode(null);
    exit;
}

if ($data['docx_path']) {
    $data['docx_url'] =
        'https://surat-laporan-ppdsdm.web.id/storage/output/' .
        $data['docx_path'];
} else {
    $data['docx_url'] = null;
}

echo json_encode($data);
exit;