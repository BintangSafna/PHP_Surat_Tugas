<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

$auth_user = requireAuth([
    'STAFF',
    'KETUA_TIM',
    'PIMPINAN'
]);

$userId = $auth_user->uid;
$role   = $auth_user->role;
$unitId = $auth_user->unit_id;

$where  = [];
$params = [];

switch ($role) {
    case 'STAFF':
        $where[] = 'd.pegawai_id = ?';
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
        $where[] = 'u.unit_id = ?';
        $params[] = $unitId;
        break;

    case 'PIMPINAN':
        break;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
SELECT
    ts.draft_id,

    u.id AS pegawai_id,
    u.name AS pegawai_nama,
    un.nama_unit AS unit_nama,

    tp.latitude  AS last_lat,
    tp.longitude AS last_lng,
    tp.created_at AS last_time

FROM tracking_sessions ts

JOIN draft_tugas_pegawai d
    ON d.id = ts.draft_id

JOIN users u
    ON u.id = d.pegawai_id

LEFT JOIN units un
    ON un.id = u.unit_id

JOIN tracking_points tp
    ON tp.id = (
        SELECT id
        FROM tracking_points
        WHERE draft_id = ts.draft_id
        ORDER BY created_at DESC
        LIMIT 1
    )

WHERE ts.ended_at IS NULL
$whereSql

ORDER BY last_time DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));