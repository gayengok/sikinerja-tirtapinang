<?php

namespace App\Support;

use App\Models\MasterHariLibur;
use App\Models\Pegawai;
use App\Services\JadwalShiftOperatorService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class HariLibur
{
    public static function detail(string $tanggal): ?array
    {
        $date = Carbon::parse($tanggal);

        // During an automatic deploy, the migration may not have run yet.
        try {
            $libur = MasterHariLibur::query()->where('tanggal', $date->toDateString())->where('aktif', true)->first();
        } catch (QueryException $e) {
            if (Schema::hasTable('master_hari_liburs')) {
                throw $e;
            }

            return self::akhirPekan($date);
        }

        if ($libur) {
            return [
                'label' => 'Hari libur: ' . $libur->keterangan,
                'keterangan' => $libur->keterangan,
                'source' => $libur->sumber,
                'jenis' => $libur->jenis,
                'tautan_sumber' => $libur->tautan_sumber,
            ];
        }

        return self::akhirPekan($date);
    }

    // Explicit holiday dates for calendar UIs. Weekends are computed only for non-operators.
    public static function daftarUntukPegawai(Pegawai $pegawai): array
    {
        if ($pegawai->jenis_pegawai === 'operator') {
            return app(JadwalShiftOperatorService::class)->tanggalLibur($pegawai)
                ->mapWithKeys(fn (string $tanggal) => [$tanggal => self::liburShift('L')])->all();
        }

        try {
            return MasterHariLibur::query()->where('aktif', true)->get()
                ->mapWithKeys(fn (MasterHariLibur $libur) => [
                    $libur->tanggal->toDateString() => [
                        'label' => 'Hari libur: ' . $libur->keterangan,
                        'keterangan' => $libur->keterangan,
                        'source' => $libur->sumber,
                    ],
                ])->all();
        } catch (QueryException $e) {
            if (Schema::hasTable('master_hari_liburs')) {
                throw $e;
            }

            // No explicit holidays until the master table is ready.
            return [];
        }
    }

    public static function jumlahHariKerjaReguler(Carbon $mulai, Carbon $selesai): int
    {
        try {
            $libur = MasterHariLibur::query()->where('aktif', true)
                ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
                ->pluck('tanggal')->map(fn ($tanggal) => Carbon::parse($tanggal)->toDateString())->flip();
        } catch (QueryException $e) {
            if (Schema::hasTable('master_hari_liburs')) {
                throw $e;
            }
            $libur = null;
        }

        $jumlah = 0;
        for ($tanggal = $mulai->copy()->startOfDay(); $tanggal->lte($selesai); $tanggal->addDay()) {
            if ($tanggal->isWeekday() && ($libur === null || ! $libur->has($tanggal->toDateString()))) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    public static function untukPegawai(Pegawai $pegawai, string $tanggal): ?array
    {
        if ($pegawai->jenis_pegawai === 'operator') {
            $status = app(JadwalShiftOperatorService::class)->statusPadaTanggal($pegawai, Carbon::parse($tanggal));

            return self::liburShift($status);
        }

        return self::detail($tanggal);
    }

    public static function liburShift(?string $status): ?array
    {
        return $status === 'L'
            ? ['label' => 'Hari libur shift (L)', 'keterangan' => 'Tidak ada shift hari ini', 'source' => 'Jadwal shift operator yang diterbitkan']
            : null;
    }

    public static function akhirPekan(Carbon $date): ?array
    {
        if ($date->isWeekend()) {
            $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

            return [
                'label' => 'hari libur akhir pekan (' . $namaHari[$date->dayOfWeek] . ')',
                'keterangan' => 'hari libur akhir pekan (' . $namaHari[$date->dayOfWeek] . ')',
                'source' => 'Jadwal libur akhir pekan',
            ];
        }

        return null;
    }
}
