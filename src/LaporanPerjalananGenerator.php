<?php

namespace App;

use PhpOffice\PhpWord\TemplateProcessor;
use PhpOffice\PhpWord\IOFactory;

class LaporanPerjalananGenerator
{
    private static function formatTanggalId(?string $date): string
    {
        if (!$date || $date === '0000-00-00') return '';

        try {
            $dt = new \DateTime($date);
        } catch (\Exception $e) {
            return '';
        }

        $bulan = [
            'Januari','Februari','Maret','April','Mei','Juni',
            'Juli','Agustus','September','Oktober','November','Desember'
        ];

        return $dt->format('d ') .
            $bulan[(int)$dt->format('m') - 1] .
            $dt->format(' Y');
    }

    private static function formatRupiah($angka): string
    {
        return 'Rp ' . number_format((float)$angka, 0, ',', '.');
    }

    private static function terbilang($angka)
    {
        $f = new \NumberFormatter("id", \NumberFormatter::SPELLOUT);
        return ucfirst($f->format($angka)) . " rupiah";
    }

    public static function generate(array $data): string
    {
        $rootPath = $_SERVER['DOCUMENT_ROOT'];
        $templatePath = $rootPath . '/storage/templates/template_laporan.docx';

        if (!file_exists($templatePath)) {
            throw new \Exception("Template laporan tidak ditemukan.");
        }

        // =========================
        // 1. ISI TEMPLATE
        // =========================
        $template = new TemplateProcessor($templatePath);

        $template->setValue('nomor_surat', $data['nomor_surat'] ?? '');
        $template->setValue('tanggal_surat', self::formatTanggalId($data['tanggal_surat'] ?? null));
        $template->setValue('mata_anggaran_kegiatan', $data['mata_anggaran_kegiatan'] ?? '');

        $template->setValue('nama_pegawai', $data['nama_pegawai'] ?? '');
        $template->setValue('nip_pegawai', $data['nip_pegawai'] ?? '');
        $template->setValue('golongan', $data['golongan'] ?? '');
        $template->setValue('jabatan', $data['jabatan'] ?? '');

        $template->setValue('asal_berangkat', $data['asal_berangkat'] ?? '');
        $template->setValue('kota_tujuan', $data['kota_tujuan'] ?? '');
        $template->setValue('transportasi', $data['transportasi'] ?? '');

        $template->setValue('lama_perjalanan', $data['lama_perjalanan'] ?? '');

        $template->setValue('uang_harian', self::formatRupiah($data['uang_harian']));
        $template->setValue('biaya_transport', self::formatRupiah($data['biaya_transport']));
        $template->setValue('biaya_hotel', self::formatRupiah($data['biaya_hotel']));
        $template->setValue('biaya_representasi', self::formatRupiah($data['biaya_representasi']));

        $template->setValue('total', self::formatRupiah($data['total']));
        $template->setValue('total_terbilang', self::terbilang($data['total']));

        $template->setValue('nomor_kwitansi', $data['nomor_kwitansi'] ?? '');
        $template->setValue(
            'tanggal_kwitansi',
            self::formatTanggalId($data['tanggal_kwitansi'] ?? null)
        );

        // ❗ HAPUS block bukti dari template
        $template->deleteBlock('bukti_block');

        // simpan sementara
        $tempFile = tempnam(sys_get_temp_dir(), 'laporan_') . '.docx';
        $template->saveAs($tempFile);

        // =========================
        // 2. TAMBAH GAMBAR BUKTI
        // =========================
        $phpWord = IOFactory::load($tempFile);

        $buktiList = $data['bukti_list'] ?? [];

        foreach ($buktiList as $i => $bukti) {

            $section = $phpWord->addSection();

            $section->addText("Lampiran Bukti #" . ($i + 1), ['bold' => true]);
            $section->addText("Jenis: " . strtoupper($bukti['jenis']));
            $section->addTextBreak(1);

            $filePath = $rootPath . "/" . $bukti['file_path'];
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

            if (in_array($ext, ['jpg','jpeg','png'])) {
                if (file_exists($filePath)) {
                    $section->addImage($filePath, [
                        'width' => 450,
                        'alignment' => 'center'
                    ]);
                } else {
                    $section->addText("Gambar tidak ditemukan");
                }
            } else {
                $section->addText("File: https://surat-laporan-ppdsdm.web.id/" . $bukti['file_path']);
            }
        }

        // =========================
        // 3. SAVE FINAL
        // =========================
        $outputDir = $rootPath . '/storage/output/';
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0777, true);
        }

        $safeName = str_replace(' ', '_', $data['nama_pegawai'] ?? 'pegawai');
        $finalPath = $outputDir . "LAPORAN_{$safeName}_{$data['draft_id']}.docx";

        $phpWord->save($finalPath, 'Word2007');

        return $finalPath;
    }
}