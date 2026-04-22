<?php
// config/jwt.php
require_once __DIR__ . '/../vendor/autoload.php';

return [
    // Gunakan string acak yang panjangnya minimal 32 karakter
    'secret' => 'BintangFahriZakiNurulAishaMagangLembagaPPSDMKHIT2026!', 
    'expire' => 86400,
    'issuer' => 'https://surat-laporan-ppdsdm.web.id'
];