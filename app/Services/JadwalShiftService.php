<?php

namespace App\Services;

use App\Models\JadwalOperator;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\RiwayatJadwalOperator;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class JadwalShiftService
{
    private const SHIFT_NUMBERS = [
        'I' => 1,
        'II' => 2,
        'III' => 3,
    ];

    private const HARI = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public function summaries(Collection $schedules): array
    {
        $jabatanIds = $schedules
            ->pluck('pegawai.jabatan_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $masterSchedules = $this->masterSchedules($jabatanIds);
        $summaries = [];

        foreach ($schedules as $schedule) {
            $minutes = 0;
            $missing = [];

            foreach ($schedule->details as $detail) {
                if ($detail->kode_shift === 'L') {
                    continue;
                }

                $shiftNumber = self::SHIFT_NUMBERS[$detail->kode_shift] ?? null;
                $date = $detail->tanggal instanceof Carbon
                    ? $detail->tanggal
                    : Carbon::parse($detail->tanggal);
                $jamKerja = $shiftNumber
                    ? $this->selectMasterSchedule(
                        $masterSchedules,
                        $schedule->pegawai,
                        $date,
                        $shiftNumber
                    )
                    : null;

                if (! $jamKerja) {
                    $missing[] = $date->toDateString();

                    continue;
                }

                $minutes += $this->durationMinutes($jamKerja);
            }

            $summaries[$schedule->id] = [
                'jam_kerja' => round($minutes / 60, 2),
                'konfigurasi_kurang' => $missing,
            ];
        }

        return $summaries;
    }

    public function hasMasterShift(Pegawai $pegawai, Carbon $date, string $kodeShift): bool
    {
        $shiftNumber = self::SHIFT_NUMBERS[$kodeShift] ?? null;

        if (! $shiftNumber) {
            return false;
        }

        $masterSchedules = $this->masterSchedules(
            array_filter([$pegawai->jabatan_id])
        );

        return $this->selectMasterSchedule($masterSchedules, $pegawai, $date, $shiftNumber) !== null;
    }

    public function recordHistory(
        JadwalOperator $schedule,
        Pegawai $actor,
        string $action,
        ?array $before,
        ?array $after
    ): void {
        RiwayatJadwalOperator::create([
            'jadwal_operator_id' => $schedule->id,
            'actor_id' => $actor->id,
            'aksi' => $action,
            'data_sebelum' => $before,
            'data_sesudah' => $after,
        ]);
    }

    private function masterSchedules(array $jabatanIds): Collection
    {
        return MasterJamKerja::query()
            ->where('jenis_jadwal', 'shift')
            ->where(function ($query) use ($jabatanIds) {
                $query->whereNull('jabatan_id');

                if ($jabatanIds !== []) {
                    $query->orWhereIn('jabatan_id', $jabatanIds);
                }
            })
            ->get();
    }

    private function selectMasterSchedule(
        Collection $masterSchedules,
        Pegawai $pegawai,
        Carbon $date,
        int $shiftNumber
    ): ?MasterJamKerja {
        $hari = self::HARI[$date->dayOfWeek];

        return MasterJamKerja::pilihUntukPegawai(
            $masterSchedules,
            $pegawai,
            $hari,
            'shift_'.$shiftNumber
        );
    }

    private function durationMinutes(MasterJamKerja $schedule): int
    {
        $start = Carbon::parse('2000-01-01 '.$schedule->jam_masuk);
        $end = Carbon::parse('2000-01-01 '.$schedule->jam_pulang);

        if ($schedule->isOvernight()) {
            $end->addDay();
        }

        return (int) $start->diffInMinutes($end);
    }
}
