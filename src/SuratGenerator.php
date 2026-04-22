<?php

namespace App;

use PhpOffice\PhpWord\TemplateProcessor;

class SuratGenerator
{
    public static function generate(array $data): string
    {
        $rootPath = $_SERVER['DOCUMENT_ROOT'];
        $templatePath = $rootPath . '/storage/templates/template.docx';

        if (!file_exists($templatePath)) {
            throw new \Exception("Template tidak ditemukan di: " . $templatePath);
        }

        $template = new TemplateProcessor($templatePath);

        $tujuanRaw = $data['tujuan_surat'] ?? '';
        $lines = preg_split("/\r\n|\n|\r/", trim($tujuanRaw));
        $formatted = [];
        $number = 1;

        foreach ($lines as $line) {
            if (trim($line) !== '') {
                $formatted[] = $number . '. ' . trim($line);
                $number++;
            }
        }

        $tujuanFinal = implode('<w:br/>', $formatted);

        $template->setValue('nomor_surat', $data['nomor_surat']);
        $template->setValue('menimbang', $data['menimbang'] ?? '');
        $template->setValue('tanggal_surat', $data['tanggal_surat'] ?? '');
        $template->setValue('nama_pengirim', $data['nama_pengirim'] ?? '');
        $template->setValue('jabatan_pengirim', $data['jabatan_pengirim'] ?? '');
        $template->setValue('kota_tujuan', $data['kota_tujuan'] ?? '');
        $template->setValue('waktu_pelaksanaan', $data['waktu_pelaksanaan'] ?? '');
        $template->setValue('tujuan_surat', $tujuanFinal);

        $peserta = $data['peserta'];

        if (!empty($peserta)) {
            $template->cloneRow('no', count($peserta));

            foreach ($peserta as $i => $p) {
                $row = $i + 1;
                $template->setValue("no#{$row}", $row);
                $template->setValue("nama#{$row}", $p['nama'] ?? '');
                $template->setValue("gol#{$row}", $p['gol'] ?? '');
                $template->setValue("nip#{$row}", $p['nip'] ?? '');
                $template->setValue("kota_tujuan#{$row}", $p['kota_tujuan'] ?? '');
                $template->setValue("waktu#{$row}", $p['waktu'] ?? '');
            }
        }

        $outputDir = $rootPath . '/storage/output/';
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0777, true);
        }

        $nama = $peserta[0]['nama'] ?? 'Peserta';
        $nama = preg_replace('/[^A-Za-z0-9 ]/', '', $nama);
        $nama = str_replace(' ', '_', $nama);

        $filename = "Surat_Tugas_{$nama}.docx";
        $outputPath = $outputDir . $filename;

        $template->saveAs($outputPath);

        return $outputPath;
    }
}