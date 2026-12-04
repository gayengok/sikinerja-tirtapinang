<?php

namespace App\Services\Cuti;

use App\Models\JenisCuti;
use App\Models\Pegawai;
use LogicException;

class KebijakanCutiService
{
    public function ambilKebijakan(JenisCuti $jenisCuti): array
    {
        return array_replace([
            'khusus_pegawai_tetap' => true,
            'minimal_durasi_hari' => 1,
            'satuan_batas_pengajuan' => 'hari_kerja',
            'boleh_pengajuan_mundur' => false,
            'boleh_pengajuan_terlambat' => false,
            'boleh_mendesak' => false,
            'boleh_bertahap' => true,
            'wajib_serah_terima' => true,
            'wajib_lapor_kembali' => false,
            'wajib_persetujuan_direktur' => true,
            'tembusan_kepegawaian' => true,
            'maksimal_frekuensi' => null,
            'periode_frekuensi' => null,
            'kelompok_frekuensi' => null,
            'satuan_durasi' => 'hari',
            'minimal_durasi_bulan' => null,
            'maksimal_durasi_bulan' => null,
            'perlu_verifikasi_manual' => false,
            'perlu_verifikasi_hukum' => false,
            'boleh_cuti_sejenis_dalam_bulan' => true,
            'boleh_cuti_berbeda_dalam_bulan' => true,
        ], $jenisCuti->kebijakan ?? []);
    }

    public function validasiKelayakan(
        Pegawai $pegawai,
        JenisCuti $jenisCuti
    ): void {
        $kebijakan = $this->ambilKebijakan($jenisCuti);

        if ($pegawai->status !== 'aktif') {
            throw new LogicException('Pegawai tidak aktif.');
        }

        if (!$jenisCuti->is_active) {
            throw new LogicException('Jenis cuti tidak aktif.');
        }

        if (!$jenisCuti->kategoriCuti?->is_active) {
            throw new LogicException('Kategori cuti tidak aktif atau belum ditentukan.');
        }

        if (
            $kebijakan['khusus_pegawai_tetap']
            && $pegawai->status_kepegawaian !== 'tetap'
        ) {
            throw new LogicException(
                'Hak cuti hanya diberikan kepada pegawai tetap.'
            );
        }

        if ($kebijakan['perlu_verifikasi_hukum']) {
            throw new LogicException(
                'Kebijakan jenis cuti masih memerlukan verifikasi hukum.'
            );
        }
    }

    public function memenuhiKelayakan(
        Pegawai $pegawai,
        JenisCuti $jenisCuti
    ): bool {
        try {
            $this->validasiKelayakan($pegawai, $jenisCuti);

            return true;
        } catch (LogicException) {
            return false;
        }
    }
}