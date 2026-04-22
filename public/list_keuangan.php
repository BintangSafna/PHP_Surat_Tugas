<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth = requireAuth(['KEUANGAN']);

try {
    $stmt = $pdo->prepare("
        SELECT
            d.id,
            d.pegawai_nama,
            d.pegawai_email,
            d.judul_tugas,
            d.kota_tujuan,
            d.waktu_pelaksanaan,
            d.keterangan,
            d.status,
            d.created_at,
            d.signed_pdf_path,
            d.undangan_pdf_path,
            d.peserta_json,
            NULL AS unit_nama
        FROM draft_tugas_pegawai d
        WHERE d.status IN ('SPPD_REQUESTED','LAPORAN_DIAJUKAN','LAPORAN_DITERIMA')
        ORDER BY d.created_at DESC
    ");

    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
        $row['peserta'] = json_decode($row['peserta_json'], true) ?? [];
        unset($row['peserta_json']);
    }

    echo json_encode($rows);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}