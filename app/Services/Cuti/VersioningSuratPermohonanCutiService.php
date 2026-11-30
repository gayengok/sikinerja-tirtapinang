<?php

namespace App\Services\Cuti;

use App\Models\PengajuanCuti;
use App\Models\SuratPermohonanCuti;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

class VersioningSuratPermohonanCutiService
{
    public function versiBerikutnya(
        int $pengajuanId
    ): int {
        $this->kunciPengajuan($pengajuanId);

        $terakhir = SuratPermohonanCuti::query()
            ->pengajuan($pengajuanId)
            ->terbaru()
            ->lockForUpdate()
            ->first();

        $versi = $terakhir
            ? $terakhir->versi + 1
            : 1;

        if (
            $versi > FileSuratPermohonanCutiService::MAKSIMAL_VERSI
        ) {
            throw new RuntimeException(
                'Versi surat permohonan cuti telah mencapai batas maksimal.'
            );
        }

        return $versi;
    }

    public function ambilVersiAktif(
        int $pengajuanId
    ): ?SuratPermohonanCuti {
        $this->kunciPengajuan($pengajuanId);

        return SuratPermohonanCuti::query()
            ->pengajuan($pengajuanId)
            ->versiAktif()
            ->lockForUpdate()
            ->first();
    }

    public function validasiPenerbitanAwal(
        int $pengajuanId
    ): void {
        $this->kunciPengajuan($pengajuanId);

        if (
            SuratPermohonanCuti::query()
            ->pengajuan($pengajuanId)
            ->exists()
        ) {
            throw new LogicException(
                'Surat permohonan cuti sudah pernah diterbitkan atau dibuat.'
            );
        }
    }

    public function nonaktifkanVersiAktif(
        int $pengajuanId
    ): ?SuratPermohonanCuti {
        $surat = $this->ambilVersiAktif(
            $pengajuanId
        );

        if ($surat === null) {
            return null;
        }

        if (!$surat->isFinal()) {
            throw new LogicException(
                'Status versi aktif surat permohonan cuti tidak valid.'
            );
        }

        $surat->status_dokumen =
            SuratPermohonanCuti::STATUS_SUPERSEDED;

        $surat->is_latest = false;

        if (!$surat->save()) {
            throw new RuntimeException(
                'Gagal menonaktifkan versi surat permohonan cuti.'
            );
        }

        return $surat;
    }

    private function kunciPengajuan(
        int $pengajuanId
    ): PengajuanCuti {
        if (DB::transactionLevel() === 0) {
            throw new LogicException(
                'Versioning surat wajib dilakukan dalam transaksi database.'
            );
        }

        if ($pengajuanId <= 0) {
            throw new LogicException(
                'ID pengajuan cuti tidak valid.'
            );
        }

        return PengajuanCuti::query()
            ->lockForUpdate()
            ->findOrFail($pengajuanId);
    }
}