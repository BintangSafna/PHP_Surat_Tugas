<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

$auth_user = requireAuth(); 
$userRole = $auth_user->role ?? null;

$data = json_decode(file_get_contents("php://input"), true);

$id = $data['id'] ?? null;
$status = $data['status'] ?? null;

if (!$id || !$status) {
    http_response_code(400);
    exit(json_encode([
        'error' => true,
        'message' => 'ID dan status wajib diisi'
    ]));
}

$allowed = false;

if (in_array($userRole, ['STAFF', 'KETUA_TIM'])) {
    $allowed = in_array($status, [
        'PERJALANAN_DINAS',
        'LAPORAN_SELESAI'
    ]);
} elseif ($userRole === 'SECRETARY') {
    $allowed = in_array($status, [
        'SENT_TO_ADMIN',
        'SIGNED_BY_ADMIN'
    ]);
} elseif ($userRole === 'PIMPINAN') {
    $allowed = true;
}

if (!$allowed) {
    http_response_code(403);
    exit(json_encode([
        'error' => true,
        'message' => 'Akses ditolak',
        'role' => $userRole,
        'status' => $status
    ]));
}

$stmt = $pdo->prepare("
    UPDATE draft_tugas_pegawai
    SET status = ?
    WHERE id = ?
");

$stmt->execute([$status, $id]);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    exit(json_encode([
        'error' => true,
        'message' => 'Draft tidak ditemukan / status sama'
    ]));
}

echo json_encode([
    'success' => true,
    'id' => $id,
    'status' => $status
]);