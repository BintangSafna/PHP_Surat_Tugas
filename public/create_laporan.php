<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth = requireAuth(['STAFF']);

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['draft_id'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'draft_id wajib'
    ]);
    exit;
}

try {
    $pdo->beginTransaction();
    $check = $pdo->prepare("
        SELECT status FROM draft_tugas_pegawai
        WHERE id = ? AND pegawai_id = ?
    ");
    $check->execute([$data['draft_id'], $auth->uid]);
    $status = $check->fetchColumn();

    if ($status === false) {
        throw new Exception("Draft tidak ditemukan");
    }

    if ($status !== 'LAPORAN_DRAFT' && $status !== 'LAPORAN_DITOLAK') {
        throw new Exception("Status draft tidak valid untuk membuat laporan");
    }

    $uangHarian = (float)($data['uang_harian'] ?? 0);
    $transport = (float)($data['biaya_transport'] ?? 0);
    $hotel = (float)($data['biaya_hotel'] ?? 0);
    $representasi = (float)($data['biaya_representasi'] ?? 0);
    $getTanggal = $pdo->prepare("
        SELECT tanggal_berangkat, tanggal_pulang
        FROM sppd
        WHERE draft_id = ?
    ");
    $getTanggal->execute([$data['draft_id']]);
    $rowTanggal = $getTanggal->fetch(PDO::FETCH_ASSOC);

    if (!$rowTanggal) {
        throw new Exception("Data SPPD tidak ditemukan");
    }

    $start = new DateTime($rowTanggal['tanggal_berangkat']);
    $end = new DateTime($rowTanggal['tanggal_pulang']);
    $jumlahHari = $start->diff($end)->days + 1;

    $total = ($jumlahHari * $uangHarian)
        + $transport
        + $hotel
        + $representasi;
    $checkLaporan = $pdo->prepare("
        SELECT id FROM laporan_perjalanan WHERE draft_id = ?
    ");
    $checkLaporan->execute([$data['draft_id']]);
    $exists = $checkLaporan->fetchColumn();

    if ($exists) {
        $stmt = $pdo->prepare("
            UPDATE laporan_perjalanan SET
                jumlah_hari = :jumlah_hari,
                uang_harian = :uang_harian,
                biaya_transport = :transport,
                biaya_hotel = :hotel,
                biaya_representasi = :representasi,
                total = :total,
                status = 'LAPORAN_DIAJUKAN',
                catatan_penolakan = NULL,
                updated_at = NOW()
            WHERE draft_id = :draft_id
        ");
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO laporan_perjalanan (
                id, draft_id,
                jumlah_hari,
                uang_harian,
                biaya_transport,
                biaya_hotel,
                biaya_representasi,
                total,
                status
            ) VALUES (
                UUID(), :draft_id,
                :jumlah_hari,
                :uang_harian,
                :transport,
                :hotel,
                :representasi,
                :total,
                'LAPORAN_DIAJUKAN'
            )
        ");
    }

    $stmt->execute([
        ':draft_id' => $data['draft_id'],
        ':jumlah_hari' => $jumlahHari,
        ':uang_harian' => $uangHarian,
        ':transport' => $transport,
        ':hotel' => $hotel,
        ':representasi' => $representasi,
        ':total' => $total
    ]);

    $updateDraft = $pdo->prepare("
        UPDATE draft_tugas_pegawai
        SET status = 'LAPORAN_DIAJUKAN'
        WHERE id = ?
    ");
    $updateDraft->execute([$data['draft_id']]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'total' => $total
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}