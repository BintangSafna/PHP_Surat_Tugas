<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../config/db.php';

use PhpOffice\PhpWord\TemplateProcessor;

while (ob_get_level()) {
    ob_end_clean();
}

$draftId = $_GET['draft_id'] ?? '';
$token   = $_GET['token'] ?? '';

if (!$draftId || !$token) {
    http_response_code(400);
    exit;
}

$secret   = 'SPPD_SECRET_2026';
$expected = hash_hmac('sha256', $draftId, $secret);

if (!hash_equals($expected, $token)) {
    http_response_code(403);
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        d.kota_tujuan,
        d.waktu_pelaksanaan,
        u.name AS pegawai_nama
    FROM draft_tugas_pegawai d
    JOIN users u ON u.id = d.pegawai_id
    WHERE d.id = ?
");
$stmt->execute([$draftId]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    http_response_code(404);
    exit;
}

$tanggalBerangkat = '';
$tanggalPulang    = '';

if (
    !empty($data['waktu_pelaksanaan']) &&
    str_contains($data['waktu_pelaksanaan'], ' s.d ')
) {
    [$tanggalBerangkat, $tanggalPulang] =
        explode(' s.d ', $data['waktu_pelaksanaan']);
}

$templatePath = __DIR__ . '/../../storage/templates/templatesppdkosong.docx';
$template     = new TemplateProcessor($templatePath);

$template->setValue('kota_tujuan', $data['kota_tujuan']);
$template->setValue('tanggal_berangkat', trim($tanggalBerangkat));
$template->setValue('tanggal_pulang', trim($tanggalPulang));
$template->setValue('asal_berangkat', 'Bekasi');

$tmpFile = tempnam(sys_get_temp_dir(), 'sppd_');
$template->saveAs($tmpFile);

header('Content-Description: File Transfer');
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="SPPD_Kosong.docx"');
header('Content-Length: ' . filesize($tmpFile));
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($tmpFile);
unlink($tmpFile);
exit;