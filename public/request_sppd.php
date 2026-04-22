<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth = requireAuth(['STAFF', 'KETUA_TIM']);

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

    $checkDraft = $pdo->prepare("
        SELECT id FROM draft_tugas_pegawai
        WHERE id = ? AND pegawai_id = ?
    ");
    $checkDraft->execute([$data['draft_id'], $auth->uid]);

    if (!$checkDraft->fetchColumn()) {
        throw new Exception('Draft tidak ditemukan atau tidak berhak');
    }

    $checkSppd = $pdo->prepare("SELECT id FROM sppd WHERE draft_id = ?");
    $checkSppd->execute([$data['draft_id']]);
    $exists = $checkSppd->fetchColumn();

    if ($exists) {
        $sql = "
            UPDATE sppd SET
                asal_berangkat = :asal,
                kota_tujuan = :tujuan,
                tanggal_berangkat = :tgl_berangkat,
                tanggal_pulang = :tgl_pulang,
                transportasi = :transportasi,
                tujuan_perjalanan = :tujuan_perjalanan
            WHERE draft_id = :draft_id
        ";
    } else {
        $sql = "
            INSERT INTO sppd (
                id, draft_id,
                asal_berangkat, kota_tujuan,
                tanggal_berangkat, tanggal_pulang,
                transportasi, tujuan_perjalanan
            ) VALUES (
                UUID(), :draft_id,
                :asal, :tujuan,
                :tgl_berangkat, :tgl_pulang,
                :transportasi, :tujuan_perjalanan
            )
        ";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':draft_id' => $data['draft_id'],
        ':asal' => $data['asal_berangkat'] ?? '',
        ':tujuan' => $data['kota_tujuan'] ?? '',
        ':tgl_berangkat' => $data['tanggal_berangkat'], 
        ':tgl_pulang' => $data['tanggal_pulang'],       
        ':transportasi' => $data['transportasi'] ?? '',
        ':tujuan_perjalanan' => $data['tujuan_perjalanan'] ?? '',
    ]);

    $update = $pdo->prepare("
        UPDATE draft_tugas_pegawai
        SET status = 'SPPD_REQUESTED'
        WHERE id = ?
    ");
    $update->execute([$data['draft_id']]);

    $pdo->commit();

    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}