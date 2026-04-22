<?php

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
set_time_limit(120);
ini_set('memory_limit', '512M');

require __DIR__ . '/../vendor/autoload.php';

use App\SuratGenerator;

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'JSON tidak valid']);
    exit;
}

if (empty($data['nomor_surat']) || empty($data['peserta'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Data surat tidak lengkap']);
    exit;
}

try {
    $docxPath = SuratGenerator::generate($data);

    $baseUrl = "https://surat-laporan-ppdsdm.web.id";

    while (ob_get_level()) {
        ob_end_clean();
    }

    echo json_encode([
        'success' => true,
        'docx_url' => $baseUrl . '/storage/output/' . basename($docxPath)
    ]);
    exit;

} catch (Throwable $e) {
    while (ob_get_level()) {
        ob_end_clean();
    }

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    exit;
}