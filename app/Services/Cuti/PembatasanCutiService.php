<?php

namespace App\Services\Cuti;

use App\Models\AturanPembatasanCuti;
use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\RiwayatCutiPegawai;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class PembatasanCutiService
{
    public function ambilAturanTarget(
        JenisCuti $jenisCuti
    ) {
        return AturanPembatasanCuti::query()
            ->where('jenis_cuti_target_id', $jenisCuti->id)
            ->where('is_active', true)
            ->where('periode', 'tahun_berjalan')
            ->where('tindakan', 'hilangkan_hak')
            ->get();
    }

    public function ambilAturanPemicu(
        JenisCuti $jenisCuti
    ) {
        return AturanPembatasanCuti::query()
            ->where('jenis_cuti_pemicu_id', $jenisCuti->id)
            ->where('is_active', true)
            ->where('periode', 'tahun_berjalan')
            ->where('tindakan', 'hilangkan_hak')
            ->get();
    }

    public function memilikiRiwayat(
        Pegawai $pegawai,
        int $jenisCutiId,
        int $tahun,
        bool $termasukPending = true
    ): bool {
        $mulai = CarbonImmutable::create(
            $tahun,
            1,
            1,
            0,
            0,
            0,
            'Asia/Jakarta'
        )->toDateString();

        $selesai = CarbonImmutable::create(
            $tahun,
            12,
            31,
            0,
            0,
            0,
            'Asia/Jakarta'
        )->toDateString();

        $statusDetail = ['approved'];

        $statusPengajuan = [
            'approved',
            'partially_approved',
        ];

        if ($termasukPending) {
            $statusDetail[] = 'pending';

            $statusPengajuan = array_merge(
                $statusPengajuan,
                [
                    'pending_atasan',
                    'pending_kepala_bagian',
                    'pending_direktur',
                ]
            );
        }

        $pengajuan = PengajuanCuti::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('jenis_cuti_id', $jenisCutiId)
            ->whereIn('status', $statusPengajuan)
            ->whereHas('details', function ($query) use (
                $mulai,
                $selesai,
                $statusDetail
            ) {
                $query->whereBetween('tanggal', [
                    $mulai,
                    $selesai,
                ])
                    ->where('dihitung_kuota', true)
                    ->whereIn('status', $statusDetail);
            })
            ->exists();

        if ($pengajuan) {
            return true;
        }

        return RiwayatCutiPegawai::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('jenis_cuti_id', $jenisCutiId)
            ->whereDate('tanggal_mulai', '<=', $selesai)
            ->whereDate('tanggal_selesai', '>=', $mulai)
            ->exists();
    }

    public function hakDibatasi(
        Pegawai $pegawai,
        JenisCuti $jenisCuti,
        int $tahun,
        bool $termasukPending = true
    ): bool {
        foreach ($this->ambilAturanTarget($jenisCuti) as $aturan) {
            if ($this->memilikiRiwayat(
                $pegawai,
                (int) $aturan->jenis_cuti_pemicu_id,
                $tahun,
                $termasukPending
            )) {
                return true;
            }
        }

        return false;
    }

    public function validasiPengajuan(
        Pegawai $pegawai,
        JenisCuti $jenisCuti,
        CarbonImmutable $mulai,
        CarbonImmutable $selesai
    ): void {
        for ($tahun = $mulai->year; $tahun <= $selesai->year; $tahun++) {
            if ($this->hakDibatasi(
                $pegawai,
                $jenisCuti,
                $tahun
            )) {
                throw ValidationException::withMessages([
                    'jenis_cuti_id' =>
                    "Hak cuti tahun {$tahun} dibatasi karena terdapat pengambilan atau pengajuan jenis cuti lain.",
                ]);
            }

            foreach ($this->ambilAturanPemicu($jenisCuti) as $aturan) {
                if ($this->memilikiRiwayat(
                    $pegawai,
                    (int) $aturan->jenis_cuti_target_id,
                    $tahun
                )) {
                    throw ValidationException::withMessages([
                        'jenis_cuti_id' =>
                        "Terdapat penggunaan atau pengajuan cuti yang bertentangan pada tahun {$tahun}. Hubungi bagian kepegawaian.",
                    ]);
                }
            }
        }
    }
}