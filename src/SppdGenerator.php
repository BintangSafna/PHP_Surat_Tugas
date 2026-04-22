<?php

namespace App;

use PhpOffice\PhpWord\TemplateProcessor;

class SppdGenerator
{
    private static function formatTanggalId(?string $date): string
    {
        if (!$date || $date === '0000-00-00') {
            return '';
        }

        try {
            $dt = new \DateTime($date);
        } catch (\Exception $e) {
            return '';
        }

        $bulan = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        return
            $dt->format('d ') .
            $bulan[(int)$dt->format('m') - 1] .
            $dt->format(' Y');
    }

    private static function hitungLamaHari(
        ?string $tglBerangkat,
        ?string $tglPulang
    ): string {
        if (!$tglBerangkat || !$tglPulang) return '';

        try {
            $start = new \DateTime($tglBerangkat);
            $end = new \DateTime($tglPulang);
            $days = $start->diff($end)->days + 1;
            return (string)$days;
        } catch (\Exception $e) {
            return '';
        }
    }

    public static function generate(array $data): string
    {
        $rootPath = $_SERVER['DOCUMENT_ROOT'];
        $templatePath = $rootPath . '/storage/templates/templatesppd.docx';

        if (!file_exists($templatePath)) {
            throw new \Exception("Template tidak ditemukan di: " . $templatePath);
        }

        $template = new TemplateProcessor($templatePath);
        $template->setValue('nomor_surat', $data['nomor_surat'] ?? '');
        $template->setValue('nama_pegawai', $data['nama_pegawai'] ?? '');
        $template->setValue('nip_pegawai', $data['nip_pegawai'] ?? '');
        $template->setValue('golongan', $data['golongan'] ?? '');
        $template->setValue('jabatan', $data['jabatan'] ?? '');
        $template->setValue('tingkat_biaya', $data['tingkat_biaya'] ?? '');
        $template->setValue('tujuan_perjalanan', $data['tujuan_perjalanan'] ?? '');
        $template->setValue('transportasi', $data['transportasi'] ?? '');
        $template->setValue('asal_berangkat', $data['asal_berangkat'] ?? '');
        $template->setValue('kota_tujuan', $data['kota_tujuan'] ?? '');
        $template->setValue('tanggal_surat',self::formatTanggalId($data['tanggal_surat'] ?? null));
        $template->setValue('tanggal_berangkat', self::formatTanggalId($data['tanggal_berangkat'] ?? null));
        $template->setValue('tanggal_pulang',self::formatTanggalId($data['tanggal_pulang'] ?? null));
        $lamaHari = self::hitungLamaHari($data['tanggal_berangkat'] ?? null,$data['tanggal_pulang'] ?? null);
        $template->setValue('lama_perjalanan', $lamaHari);
        $template->setValue(
            'mata_anggaran_kegiatan',
            $data['mata_anggaran_kegiatan'] ?? ''
        );

        $outputDir = $rootPath . '/storage/output/';
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0777, true);
        }

        $safeName = str_replace(' ', '_', $data['nama_pegawai'] ?? 'unknown');
        $filename = "SPPD_{$safeName}.docx";
        $outputPath = $outputDir . $filename;
        $template->saveAs($outputPath);

        return $outputPath;
    }
}
