<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

$auth_user = requireAuth([
    'STAFF',
    'KETUA_TIM',
    'PIMPINAN',
    'KEUANGAN'
]);

try {

    $role = $auth_user->role;
    $userId = $auth_user->uid;
    $unitId = $auth_user->unit_id;

    $sql = "
    SELECT
        d.id,
        d.judul_tugas,
        d.kota_tujuan,
        d.waktu_pelaksanaan,
        d.keterangan,
        d.status,
        d.created_at,
        d.signed_pdf_path,
        d.sppd_pdf_path,
        d.undangan_pdf_path,
        d.peserta_json,

        u.name  AS pegawai_nama,
        u.email AS pegawai_email,
        un.nama_unit AS unit_nama
    FROM draft_tugas_pegawai d
    JOIN users u ON u.id = d.pegawai_id
    LEFT JOIN units un ON un.id = u.unit_id
    ";

    $params = [];

    switch ($role) {

        case 'STAFF':
        case 'KEUANGAN':
            $sql .= " WHERE d.pegawai_id = ?";
            $params[] = $userId;
            break;

        case 'KETUA_TIM':
            if (!$unitId) {
                http_response_code(400);
                exit(json_encode([
                    'error' => true,
                    'message' => 'Unit tidak ditemukan'
                ]));
            }

            $sql .= " WHERE u.unit_id = ?";
            $params[] = $unitId;
            break;

        case 'PIMPINAN':
            break;

        default:
            http_response_code(403);
            exit(json_encode([
                'error' => true,
                'message' => 'Role tidak diizinkan'
            ]));
    }

    $sql .= " ORDER BY d.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $drafts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($drafts as &$draft) {
        $draft['peserta'] =
            json_decode($draft['peserta_json'], true) ?? [];
        unset($draft['peserta_json']);
    }

    echo json_encode($drafts);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}