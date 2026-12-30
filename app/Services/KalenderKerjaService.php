<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Services\Cuti\PresensiCutiService;
use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class KalenderKerjaService
{
    private const SHIFT = ['shift_1' => 'I', 'shift_2' => 'II', 'shift_3' => 'III'];

    public function __construct(
        private readonly JadwalShiftOperatorService $shifts,
        private readonly PresensiCutiService $leave,
    ) {}

    public function untukBulan(Pegawai $pegawai, Carbon $month, Carbon $now): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $operator = $pegawai->jenis_pegawai === 'operator';
        $records = $pegawai->absensis()
            ->where('tanggal', '>=', $start->toDateString())
            ->where('tanggal', '<', $end->copy()->addDay()->toDateString())
            ->get()->keyBy(fn (Absensi $a) => $a->tanggal->toDateString());
        $roster = $this->shifts->jadwalKalender($pegawai, $start, $end);
        $holidays = $operator ? [] : HariLibur::daftarUntukPegawai($pegawai);
        $leaveDates = array_fill_keys($this->leave->tanggalDisetujui($pegawai->id, $start->toDateString(), $end->toDateString()), true);
        $leaveNames = PengajuanCuti::query()->where('pegawai_id', $pegawai->id)
            ->whereIn('status', ['approved', 'partially_approved'])->whereHas('skCutiTerbit')
            ->with(['jenisCuti', 'details' => fn ($q) => $q->where('status', 'approved')->where('dihitung_kuota', true)
                ->where('tanggal', '>=', $start->toDateString())->where('tanggal', '<', $end->copy()->addDay()->toDateString())])
            ->get()->flatMap(fn ($p) => $p->details->mapWithKeys(fn ($d) => [$d->tanggal->toDateString() => $p->jenisCuti?->nama ?? 'Cuti']))->all();
        $schedules = MasterJamKerja::query()->where(fn ($q) => $q->whereNull('jabatan_id')
            ->orWhere('jabatan_id', $pegawai->jabatan_id))->get();

        $days = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $key = $date->toDateString();
            [$shiftCodes, $shiftOff] = $roster->get($key, [[], false]);
            sort($shiftCodes);
            $holiday = $operator
                ? HariLibur::liburShift($shiftCodes === [] && $shiftOff ? 'L' : null)
                : ($holidays[$key] ?? HariLibur::akhirPekan($date));

            if (! $operator && ! isset($holidays[$key]) && $date->isWeekend()) {
                $holiday['keterangan'] = 'Libur akhir pekan';
            }

            $days[$key] = $this->day(
                $pegawai, $date, $now, $records->get($key), $schedules,
                $operator, $shiftCodes, $holiday, isset($leaveDates[$key])
            );
            $days[$key]['leave_name'] = $leaveNames[$key] ?? $days[$key]['label'];
        }

        return $days;
    }

    private function day(
        Pegawai $pegawai, Carbon $date, Carbon $now, ?Absensi $record, Collection $schedules,
        bool $operator, array $shiftCodes, ?array $holiday, bool $onLeave
    ): array {
        $status = $record?->status;
        $weekday = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$date->dayOfWeek];
        $planned = $operator ? $shiftCodes : ['hadir'];
        $schedule = fn (string $code) => MasterJamKerja::pilihUntukPegawai($schedules, $pegawai, $weekday, $code);
        $lines = [];
        if (! $holiday) {
            foreach ($planned as $code) {
                $work = $schedule($code);
                $prefix = isset(self::SHIFT[$code]) ? 'Shift '.self::SHIFT[$code].': ' : '';
                $lines[] = $prefix.($work
                    ? substr($work->jam_masuk, 0, 5).' – '.substr($work->jam_pulang, 0, 5).' WIB'.($work->isOvernight() ? ' (+1 hari)' : '')
                    : 'jam belum diatur');
            }
        }

        $code = $operator
            ? (isset(self::SHIFT[$status ?? '']) ? $status : (count($shiftCodes) === 1 ? $shiftCodes[0] : null))
            : 'hadir';
        $work = $code ? $schedule($code) : null;
        $entry = filled($record?->jam_masuk) ? $date->copy()->setTimeFromTimeString($record->jam_masuk) : null;
        $exit = filled($record?->jam_pulang) ? $date->copy()->setTimeFromTimeString($record->jam_pulang) : null;
        $lemburAktif = $record?->lemburAktifPada($now) ?? false;
        if ($record?->lemburSelesai()) {
            $exit = $record->lemburSelesai();
        } elseif ($exit && $code === 'shift_3' && $work?->isOvernight()
            && $record->jam_pulang < ($record->jam_masuk ?? $work->jam_masuk)) {
            $exit->addDay();
        }

        $day = [
            'date' => $date->toDateString(),
            'title' => $date->copy()->locale('id')->translatedFormat('l, d F Y'),
            'number' => $date->day,
            'holiday' => $holiday !== null,
            'reason' => $holiday['keterangan'] ?? $holiday['label'] ?? null,
            'source' => $holiday['source'] ?? null,
            'has_record' => $record !== null,
            'verified' => $record?->status_verifikasi === 'terverifikasi',
            'verification' => $record?->status_verifikasi,
            'description' => $record?->keterangan,
            'overtime' => $record?->durasiLembur(),
            'workday' => ! $holiday && (! $operator || $planned !== [])
                && (! $pegawai->tanggal_masuk || $date->toDateString() >= $pegawai->tanggal_masuk->toDateString()),
            'shift' => $operator ? ($holiday ? 'L' : implode(' + ', array_map(fn ($c) => self::SHIFT[$c], $shiftCodes))) : '',
            'schedule' => $lines ? implode("\n", $lines) : ($holiday ? 'Libur' : 'Jadwal belum tersedia'),
            'entry' => $this->formatPunch($entry, $date),
            'exit' => $this->formatPunch($exit, $date),
            'note' => null,
            'state' => 'neutral',
            'label' => 'Jadwal belum tersedia',
        ];

        $late = $early = 0;
        if ($work && in_array($status, ['hadir', 'shift_1', 'shift_2', 'shift_3'], true)) {
            $expectedEntry = $date->copy()->setTimeFromTimeString($work->jam_masuk)->addMinutes((int) $work->toleransi_menit);
            $expectedExit = $date->copy()->setTimeFromTimeString($work->jam_pulang);
            if ($code === 'shift_3' && $work->isOvernight()) {
                $expectedExit->addDay();
            }
            if ($record?->lemburSelesai() && $record->lembur_mulai_timestamp !== null) {
                $expectedExit = Carbon::createFromTimestamp($record->lembur_mulai_timestamp, 'Asia/Jakarta');
            }
            $late = $entry ? max(0, $entry->timestamp - $expectedEntry->timestamp) : 0;
            $early = $exit ? max(0, $expectedExit->timestamp - $exit->timestamp) : 0;
            $notes = [];
            if ($late) $notes[] = 'Terlambat '.$this->duration($late);
            if ($early) $notes[] = 'Pulang lebih awal '.$this->duration($early);
            $day['note'] = $notes ? implode('. ', $notes).'.' : null;
        }

        [$state, $label] = match (true) {
            $holiday !== null => ['holiday', 'Hari libur'],
            in_array($status, ['izin', 'sakit', 'cuti'], true) => ['excused', ucfirst($status)],
            $onLeave => ['excused', 'Cuti'],
            in_array($status, ['alpa', 'tidak_hadir'], true) => ['missing', 'Tidak absen'],
            ! $record && $pegawai->tanggal_masuk && $date->toDateString() < $pegawai->tanggal_masuk->toDateString() => ['neutral', 'Sebelum mulai bekerja'],
            $date->toDateString() > $now->toDateString() && ! $record => ['neutral', $planned ? 'Belum absen' : 'Jadwal belum tersedia'],
            $operator && count($shiftCodes) > 1 => [$late || $early ? 'warning' : 'neutral', 'Jadwal ganda – periksa presensi'],
            $operator && $record && isset(self::SHIFT[$status ?? '']) && $shiftCodes !== [] && ! in_array($status, $shiftCodes, true) =>
                ['neutral', 'Presensi dan jadwal shift berbeda'],
            $lemburAktif => ['pending', 'Sedang lembur'],
            ! $work => ['neutral', $record ? 'Presensi tercatat (jadwal belum tersedia)' : 'Jadwal belum tersedia'],
            (! $entry && $now->gt($this->close($work, $date, 'masuk', $code)))
                || (! $exit && $now->gt($this->close($work, $date, 'pulang', $code))) =>
                ($entry || $exit) ? ['incomplete', 'Presensi tidak lengkap'] : ['missing', 'Tidak absen'],
            $late || $early => ['warning', $late && $early ? 'Terlambat dan pulang awal' : ($late ? 'Terlambat' : 'Pulang lebih awal')],
            $entry && $exit => ['complete', 'Absen lengkap'],
            default => ['pending', $entry || $exit ? 'Presensi belum lengkap' : 'Belum absen'],
        };

        // Daily attendance stores a single pair of punches; do not infer 2 completed shifts from it.
        $day['late_duration'] = $late ? $this->duration($late) : null;
        $day['early_duration'] = $early ? $this->duration($early) : null;
        $day['state'] = $state;
        $day['label'] = $label;
        // Distinguish a missing punch whose window is still open from an overdue punch.
        $unconfirmedShift = $operator && (count($shiftCodes) > 1
            || ($record && isset(self::SHIFT[$status ?? '']) && $shiftCodes !== [] && ! in_array($status, $shiftCodes, true)));
        $day['marker'] = match (true) {
            in_array($state, ['holiday', 'excused', 'missing', 'incomplete', 'complete'], true) => $state,
            ! $unconfirmedShift && $entry && $exit => ($late || $early) ? 'warning' : 'complete',
            ! $unconfirmedShift && ($entry || $exit) => 'awaiting',
            default => 'pending',
        };
        if (! $lemburAktif && $day['marker'] === 'awaiting' && in_array($state, ['pending', 'warning'], true)) {
            $day['label'] = $entry ? 'Belum absen pulang' : 'Belum absen masuk';
        }
        if ($record?->durasiLembur() !== null) {
            $day['note'] = trim(($day['note'] ?? '').' Lembur + '.$record->durasiLembur().'.');
        } elseif ($lemburAktif) {
            $batas = Carbon::createFromTimestamp($record->lembur_batas_timestamp, 'Asia/Jakarta');
            $day['note'] = trim(($day['note'] ?? '').' Izin absen pulang lembur sampai '.$batas->format('d/m/Y H:i').' WIB.');
        }
        if ($operator && count($shiftCodes) > 1) {
            $day['note'] = trim(($day['note'] ?? '').' Jadwal memuat lebih dari satu shift; riwayat menampilkan presensi harian yang tercatat.');
        }

        if ($day['verified'] && in_array($day['marker'], ['complete', 'warning', 'incomplete'], true)) {
            $day['marker'] .= '-verified';
        }
        return $day;
    }

    private function close(MasterJamKerja $work, Carbon $date, string $kind, string $code): Carbon
    {
        [$open, $close] = $kind === 'masuk' ? $work->rentangAbsenMasuk() : $work->rentangAbsenPulang();
        $openTime = $open->format('H:i:s');
        $closeTime = $close->format('H:i:s');
        $end = $date->copy()->setTimeFromTimeString($closeTime);
        if ($kind === 'pulang' && $code === 'shift_3' && $work->isOvernight()) {
            if ($closeTime <= $work->jam_masuk || $closeTime < $openTime) {
                $end->addDay();
            }
        } elseif ($closeTime < $openTime && ($kind === 'masuk' ? $work->jam_masuk : $work->jam_pulang) >= $openTime) {
            $end->addDay();
        }
        return $end;
    }

    private function formatPunch(?Carbon $punch, Carbon $date): ?string
    {
        return $punch ? $punch->format('H:i:s').' WIB'.($punch->isSameDay($date) ? '' : ' • '.$punch->copy()->locale('id')->translatedFormat('d M Y')) : null;
    }

    private function duration(int $seconds): string
    {
        return ($seconds >= 3600 ? intdiv($seconds, 3600).' jam ' : '')
            .intdiv($seconds % 3600, 60).' menit '.($seconds % 60).' detik';
    }
}
