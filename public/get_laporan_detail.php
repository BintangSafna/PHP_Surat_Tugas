<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

requireAuth(['KEUANGAN','STAFF','KETUA_TIM','PIMPINAN']);

$draft_id = $_GET['draft_id'] ?? null;

if (!$draft_id) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "draft_id wajib"
    ]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        l.draft_id,
        l.jumlah_hari,
        l.uang_harian,
        l.biaya_transport,
        l.biaya_hotel,
        l.biaya_representasi,
        l.total,
        l.status,
        l.file_laporan,
        l.catatan_penolakan,

        d.judul_tugas,
        d.kota_tujuan,
        d.waktu_pelaksanaan,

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
    SELECT
        id,
        jenis,
        file_path,
        created_at
    FROM laporan_bukti
    WHERE draft_id = ?
    ORDER BY created_at DESC
");
$stmtBukti->execute([$draft_id]);
$bukti = $stmtBukti->fetchAll(PDO::FETCH_ASSOC);

if (!$data) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "error" => "Laporan tidak ditemukan"
    ]);
    exit;
}

echo json_encode([
    "success" => true,
    "data" => $data,
    "bukti" => $bukti
]);