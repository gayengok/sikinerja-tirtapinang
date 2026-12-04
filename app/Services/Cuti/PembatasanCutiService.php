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
    public function ambilAturanTarget(JenisCuti $jenisCuti)
    {
        return AturanPembatasanCuti::query()
            ->where('jenis_cuti_target_id', $jenisCuti->id)
            ->where('is_active', true)
            ->where('periode', 'tahun_berjalan')
            ->where('tindakan', 'hilangkan_hak')
            ->get();
    }

    public function ambilAturanPemicu(JenisCuti $jenisCuti)
    {
        return AturanPembatasanCuti::query()
            ->where('jenis_cuti_pemicu_id', $jenisCuti->id)
            ->where('is_active', true)
            ->where('periode', 'tahun_berjalan')
            ->where('tindakan', 'hilangkan_hak')
            ->get();
    }

    private function batasTahun(int $tahun): array
    {
        return [
            CarbonImmutable::create(
                $tahun,
                1,
                1,
                0,
                0,
                0,
                'Asia/Jakarta'
            )->toDateString(),

            CarbonImmutable::create(
                $tahun,
                12,
                31,
                0,
                0,
                0,
                'Asia/Jakarta'
            )->toDateString(),
        ];
    }

    public function memilikiPengajuanPending(
        Pegawai $pegawai,
        int $jenisCutiId,
        int $tahun
    ): bool {
        [$mulai, $selesai] = $this->batasTahun($tahun);

        return PengajuanCuti::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('jenis_cuti_id', $jenisCutiId)
            ->whereIn('status', [
                'pending_atasan',
                'pending_kepala_bagian',
                'pending_direktur',
                'pending_konfirmasi_pemohon',
                'pending_penerbitan_sk',
            ])
            ->whereHas('details', function ($query) use (
                $mulai,
                $selesai
            ) {
                $query->whereBetween('tanggal', [
                    $mulai,
                    $selesai,
                ])
                    ->where('dihitung_kuota', true)
                    ->whereIn('status', [
                        'pending',
                        'approved',
                    ]);
            })
            ->exists();
    }

    public function memilikiRiwayat(
        Pegawai $pegawai,
        int $jenisCutiId,
        int $tahun,
        bool $termasukPending = true
    ): bool {
        [$mulai, $selesai] = $this->batasTahun($tahun);

        if (
            $termasukPending
            && $this->memilikiPengajuanPending(
                $pegawai,
                $jenisCutiId,
                $tahun
            )
        ) {
            return true;
        }

        $pengajuan = PengajuanCuti::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('jenis_cuti_id', $jenisCutiId)
            ->whereIn('status', [
                'approved',
                'partially_approved',
            ])
            ->whereHas('details', function ($query) use (
                $mulai,
                $selesai
            ) {
                $query->whereBetween('tanggal', [
                    $mulai,
                    $selesai,
                ])
                    ->where('dihitung_kuota', true)
                    ->where('status', 'approved');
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
        $aturanPemicu = $this->ambilAturanPemicu($jenisCuti);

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

            foreach ($aturanPemicu as $aturan) {
                if ($this->memilikiPengajuanPending(
                    $pegawai,
                    (int) $aturan->jenis_cuti_target_id,
                    $tahun
                )) {
                    throw ValidationException::withMessages([
                        'jenis_cuti_id' =>
                        "Masih terdapat pengajuan cuti yang bertentangan pada tahun {$tahun}. Selesaikan atau batalkan pengajuan tersebut terlebih dahulu.",
                    ]);
                }
            }
        }
    }
}