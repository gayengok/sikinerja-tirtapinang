<?php

namespace App\Services\Cuti;

use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\RiwayatCutiPegawai;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class RiwayatCutiService
{
    public function ambilJenisTerkait(JenisCuti $jenisCuti): array
    {
        $kelompok = $jenisCuti->kebijakan['kelompok_frekuensi'] ?? null;

        if (!$kelompok) {
            return [$jenisCuti->id];
        }

        return JenisCuti::query()
            ->where('kebijakan->kelompok_frekuensi', $kelompok)
            ->pluck('id')
            ->all();
    }

    public function hitungRiwayat(
        Pegawai $pegawai,
        JenisCuti $jenisCuti,
        ?CarbonImmutable $mulai = null,
        ?CarbonImmutable $selesai = null,
        bool $termasukPending = false
    ): int {
        $jenisIds = $this->ambilJenisTerkait($jenisCuti);

        $status = [
            'approved',
            'partially_approved',
        ];

        if ($termasukPending) {
            $status = array_merge($status, [
                'pending_atasan',
                'pending_kepala_bagian',
                'pending_direktur',
            ]);
        }

        $pengajuan = PengajuanCuti::query()
            ->where('pegawai_id', $pegawai->id)
            ->whereIn('jenis_cuti_id', $jenisIds)
            ->whereIn('status', $status);

        $riwayat = RiwayatCutiPegawai::query()
            ->where('pegawai_id', $pegawai->id)
            ->whereIn('jenis_cuti_id', $jenisIds);

        if ($mulai !== null) {
            $pengajuan->whereDate(
                'tanggal_mulai',
                '>=',
                $mulai->toDateString()
            );

            $riwayat->whereDate(
                'tanggal_mulai',
                '>=',
                $mulai->toDateString()
            );
        }

        if ($selesai !== null) {
            $pengajuan->whereDate(
                'tanggal_mulai',
                '<=',
                $selesai->toDateString()
            );

            $riwayat->whereDate(
                'tanggal_mulai',
                '<=',
                $selesai->toDateString()
            );
        }

        return $pengajuan->count() + $riwayat->count();
    }

    public function ambilPeriodeFrekuensi(
        Pegawai $pegawai,
        JenisCuti $jenisCuti,
        CarbonImmutable $tanggal
    ): array {
        $kebijakan = $jenisCuti->kebijakan ?? [];

        $periode = $kebijakan['periode_frekuensi'] ?? null;

        if ($periode === null || $periode === 'seumur_kerja') {
            return [null, null];
        }

        if ($periode === 'siklus_masa_kerja') {
            $panjang = (int) (
                $kebijakan['panjang_siklus_masa_kerja_bulan'] ?? 0
            );

            if (!$pegawai->tanggal_masuk || $panjang <= 0) {
                throw ValidationException::withMessages([
                    'jenis_cuti_id' => 'Konfigurasi siklus masa kerja tidak valid.',
                ]);
            }

            $masuk = CarbonImmutable::parse(
                $pegawai->tanggal_masuk->toDateString(),
                'Asia/Jakarta'
            )->startOfDay();

            if ($tanggal->lt($masuk)) {
                throw ValidationException::withMessages([
                    'tanggal_mulai' => 'Tanggal cuti mendahului masa kerja.',
                ]);
            }

            $siklus = intdiv(
                (int) $masuk->diffInMonths($tanggal),
                $panjang
            );

            $mulai = $masuk->addMonthsNoOverflow(
                $siklus * $panjang
            );

            while ($mulai->gt($tanggal)) {
                $siklus--;

                $mulai = $masuk->addMonthsNoOverflow(
                    $siklus * $panjang
                );
            }

            $selesai = $masuk->addMonthsNoOverflow(
                ($siklus + 1) * $panjang
            )->subDay();

            return [$mulai, $selesai];
        }

        throw ValidationException::withMessages([
            'jenis_cuti_id' => 'Periode frekuensi cuti tidak valid.',
        ]);
    }

    public function validasiFrekuensi(
        Pegawai $pegawai,
        JenisCuti $jenisCuti,
        CarbonImmutable $tanggalMulai
    ): void {
        $kebijakan = $jenisCuti->kebijakan ?? [];

        $minimal = (int) (
            $kebijakan['minimal_riwayat_pengambilan'] ?? 0
        );

        $maksimal = $kebijakan['maksimal_frekuensi'] ?? null;

        if ($minimal > 0) {
            $riwayat = $this->hitungRiwayat(
                $pegawai,
                $jenisCuti,
                null,
                $tanggalMulai->subDay()
            );

            if ($riwayat < $minimal) {
                throw ValidationException::withMessages([
                    'jenis_cuti_id' => 'Riwayat pengambilan cuti belum memenuhi persyaratan.',
                ]);
            }
        }

        if ($maksimal === null) {
            return;
        }

        [$mulai, $selesai] = $this->ambilPeriodeFrekuensi(
            $pegawai,
            $jenisCuti,
            $tanggalMulai
        );

        $jumlah = $this->hitungRiwayat(
            $pegawai,
            $jenisCuti,
            $mulai,
            $selesai,
            true
        );

        if ($jumlah >= (int) $maksimal) {
            throw ValidationException::withMessages([
                'jenis_cuti_id' => 'Batas frekuensi pengambilan cuti telah tercapai.',
            ]);
        }
    }
}