<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use App\LaporanPerjalananGenerator;

header('Content-Type: application/json');

$auth = requireAuth(['KEUANGAN']);

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['draft_id']) || empty($data['action'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'draft_id dan action wajib'
    ]);
    exit;
}

$action = strtoupper($data['action']);

if (!in_array($action, ['LAPORAN_DITERIMA', 'LAPORAN_DITOLAK'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Action tidak valid'
    ]);
    exit;
}

try {
    $pdo->beginTransaction();

    if ($action === 'LAPORAN_DITERIMA') {

        // ===== UPDATE STATUS =====
        $stmt = $pdo->prepare("
            UPDATE laporan_perjalanan
            SET status = 'LAPORAN_DITERIMA',
                nomor_kwitansi = :nomor_kwitansi,
                tanggal_kwitansi = CURDATE()
            WHERE draft_id = :draft_id
        ");

        $stmt->execute([
            ':draft_id' => $data['draft_id'],
            ':nomor_kwitansi' => $data['nomor_kwitansi'] ?? null
        ]);

        // ===== AMBIL DATA UTAMA =====
        $stmtData = $pdo->prepare("
            SELECT
                l.*,
                s.*,
                d.judul_tugas,
                JSON_UNQUOTE(JSON_EXTRACT(d.peserta_json, '$[0].nama')) AS nama_pegawai,
                JSON_UNQUOTE(JSON_EXTRACT(d.peserta_json, '$[0].nip')) AS nip_pegawai,
                JSON_UNQUOTE(JSON_EXTRACT(d.peserta_json, '$[0].gol')) AS golongan,
                JSON_UNQUOTE(JSON_EXTRACT(d.peserta_json, '$[0].jabatan')) AS jabatan
            FROM laporan_perjalanan l
            JOIN sppd s ON s.draft_id = l.draft_id
            JOIN draft_tugas_pegawai d ON d.id = l.draft_id
            WHERE l.draft_id = ?
            FOR UPDATE
        ");
        $stmtData->execute([$data['draft_id']]);
        $row = $stmtData->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new Exception("Data laporan tidak ditemukan");
        }

        // ===== AMBIL BUKTI =====
        $stmtBukti = $pdo->prepare("
            SELECT jenis, file_path
            FROM laporan_bukti
            WHERE draft_id = ?
            ORDER BY created_at ASC
        ");
        $stmtBukti->execute([$data['draft_id']]);
        $buktiList = $stmtBukti->fetchAll(PDO::FETCH_ASSOC);

        // inject ke data
        $row['bukti_list'] = $buktiList;

        // ===== FORMAT DATA =====
        $row['tanggal_kwitansi'] = date('Y-m-d');

        $start = new DateTime($row['tanggal_berangkat']);
        $end = new DateTime($row['tanggal_pulang']);
        $row['lama_perjalanan'] = $start->diff($end)->days + 1;

        // ===== GENERATE DOCX =====
        $docxPath = LaporanPerjalananGenerator::generate($row);
        $relativePath = 'storage/output/' . basename($docxPath);

        // ===== SAVE FILE =====
        $updateFile = $pdo->prepare("
            UPDATE laporan_perjalanan
            SET file_laporan = ?
            WHERE draft_id = ?
        ");
        $updateFile->execute([$relativePath, $data['draft_id']]);

        // ===== UPDATE DRAFT =====
        $updateDraft = $pdo->prepare("
            UPDATE draft_tugas_pegawai
            SET status = 'LAPORAN_DITERIMA'
            WHERE id = ?
        ");
        $updateDraft->execute([$data['draft_id']]);

    } else {

        $stmt = $pdo->prepare("
            UPDATE laporan_perjalanan
            SET status = 'LAPORAN_DITOLAK',
                catatan_penolakan = :catatan
            WHERE draft_id = :draft_id
        ");

        $stmt->execute([
            ':draft_id' => $data['draft_id'],
            ':catatan' => $data['catatan'] ?? 'Perlu perbaikan'
        ]);

        $updateDraft = $pdo->prepare("
            UPDATE draft_tugas_pegawai
            SET status = 'LAPORAN_DITOLAK'
            WHERE id = ?
        ");
        $updateDraft->execute([$data['draft_id']]);
    }

    $pdo->commit();

    echo json_encode(['success' => true]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}