<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

$auth_user = requireAuth('STAFF');

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['id'])) {
    http_response_code(400);
    exit(json_encode(['message' => 'ID wajib dikirim']));
}

$stmt = $pdo->prepare("
    UPDATE draft_tugas_pegawai
    SET status = 'SENT_TO_ADMIN'
    WHERE 
        id = ?
        AND pegawai_email = ?
        AND status = 'DRAFT'
");

$stmt->execute([$data['id'], $auth_user->email]);

if ($stmt->rowCount() === 0) {
    http_response_code(400);
    echo json_encode([
        "message" => "Draft sudah dikirim atau sudah diproses"
    ]);
    exit;
}

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo json_encode([
        "message" => "Draft tidak ditemukan / bukan milik Anda",
        "id" => $data['id'],
        "email" => $auth_user->email
    ]);
    exit;
}

echo json_encode(["success" => true]);
