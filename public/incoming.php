<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

$auth_user = requireAuth('SECRETARY');

$stmt = $pdo->prepare("
    SELECT 
        id,
        pegawai_email,
        pegawai_nama,
        judul_tugas,
        kota_tujuan,
        waktu_pelaksanaan,
        keterangan,
        peserta_json,
        undangan_pdf_path,
        status,
        created_at
    FROM draft_tugas_pegawai
    WHERE status IN ('SENT_TO_ADMIN', 'SIGNED_BY_ADMIN')
    ORDER BY created_at DESC
");

$stmt->execute();
$drafts = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($drafts as &$draft) {
    $draft['peserta'] = json_decode($draft['peserta_json'], true) ?? [];
    unset($draft['peserta_json']); 
}

echo json_encode($drafts);