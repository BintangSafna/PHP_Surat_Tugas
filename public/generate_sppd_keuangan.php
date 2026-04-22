<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use App\SppdGenerator;

header('Content-Type: application/json');

$auth = requireAuth(['KEUANGAN']);

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['draft_id'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'draft_id wajib'
    ]);
    exit;
}

function toDate(?string $str): ?string {
    if (!$str) return null;
    $dt = DateTime::createFromFormat(
        'd F Y',
        $str,
        new DateTimeZone('Asia/Jakarta')
    );
    return $dt ? $dt->format('Y-m-d') : null;
}

try {
    $pdo->beginTransaction();

    $check = $pdo->prepare("
        SELECT status FROM draft_tugas_pegawai
        WHERE id = ?
    ");
    $check->execute([$data['draft_id']]);
    $status = $check->fetchColumn();

    if ($status !== 'SPPD_REQUESTED') {
        throw new Exception('Status draft tidak valid');
    }

    $stmt = $pdo->prepare("
        UPDATE sppd SET
            nomor_surat = :nomor_surat,
            tanggal_surat = :tanggal_surat,
            tingkat_biaya = :tingkat_biaya,
            mata_anggaran_kegiatan = :mata_anggaran
        WHERE draft_id = :draft_id
    ");

    $stmt->execute([
        ':draft_id' => $data['draft_id'],
        ':nomor_surat' => $data['nomor_surat'] ?? '',
        ':tanggal_surat' => $data['tanggal_surat'], 
        ':tingkat_biaya' => $data['tingkat_biaya'] ?? '',
        ':mata_anggaran' => $data['mata_anggaran_kegiatan'] ?? '',
    ]);

    $fetch = $pdo->prepare("
        SELECT
            s.*,
            d.judul_tugas,
            JSON_UNQUOTE(JSON_EXTRACT(d.peserta_json, '$[0].nama')) AS nama_pegawai,
            JSON_UNQUOTE(JSON_EXTRACT(d.peserta_json, '$[0].nip')) AS nip_pegawai,
            JSON_UNQUOTE(JSON_EXTRACT(d.peserta_json, '$[0].gol')) AS golongan,
            JSON_UNQUOTE(JSON_EXTRACT(d.peserta_json, '$[0].jabatan')) AS jabatan
        FROM sppd s
        JOIN draft_tugas_pegawai d ON d.id = s.draft_id
        WHERE s.draft_id = ?
    ");
    $fetch->execute([$data['draft_id']]);
    $sppd = $fetch->fetch(PDO::FETCH_ASSOC);

    if (!$sppd) {
        throw new Exception('Data SPPD tidak ditemukan');
    }

    $docxPath = SppdGenerator::generate($sppd);

    $savePath = $pdo->prepare("
        UPDATE sppd
        SET docx_path = ?
        WHERE draft_id = ?
    ");
    $savePath->execute([
        basename($docxPath),
        $data['draft_id']
    ]);

    $update = $pdo->prepare("
        UPDATE draft_tugas_pegawai
        SET status = 'PERJALANAN_DINAS'
        WHERE id = ?
    ");
    $update->execute([$data['draft_id']]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'docx_url' =>
            'https://surat-laporan-ppdsdm.web.id/storage/output/' .
            basename($docxPath)
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}