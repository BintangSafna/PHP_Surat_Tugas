<?php
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../../config/db.php';

$auth_user = requireAuth('STAFF');

function uuidv4() {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

$draftId = uuidv4();

$judul       = $_POST['judul_tugas'] ?? null;
$kota        = $_POST['kota_tujuan'] ?? null;
$waktu       = $_POST['waktu_pelaksanaan'] ?? null;
$keterangan  = $_POST['keterangan'] ?? null;
$peserta     = json_decode($_POST['peserta'] ?? '[]', true);

if (!$judul || !$kota || !$waktu || empty($peserta)) {
    http_response_code(400);
    echo json_encode(['error' => 'Data draft tidak lengkap']);
    exit;
}
$undanganPath = null;

if (isset($_FILES['undangan_pdf'])) {
    $dir = __DIR__ . '/../../uploads/undangan/';
    if (!is_dir($dir)) mkdir($dir, 0775, true);

    $filename = 'undangan_' . $draftId . '.pdf';
    $target = $dir . $filename;

    move_uploaded_file($_FILES['undangan_pdf']['tmp_name'], $target);
    $undanganPath = 'uploads/undangan/' . $filename;
}

/** ===== INSERT ===== */
$stmt = $pdo->prepare("
    INSERT INTO draft_tugas_pegawai (
        id, pegawai_id, pegawai_email, pegawai_nama,
        judul_tugas, kota_tujuan, waktu_pelaksanaan,
        keterangan, peserta_json, undangan_pdf_path, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'DRAFT')
");

$stmt->execute([
    $draftId,
    $auth_user->uid,
    $auth_user->email,
    $auth_user->name,
    $judul,
    $kota,
    $waktu,
    $keterangan,
    json_encode($peserta),
    $undanganPath
]);

echo json_encode([
    'success' => true,
    'draft_id' => $draftId,
    'undangan_pdf_path' => $undanganPath
]);