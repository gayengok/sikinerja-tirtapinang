<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\JadwalOperator;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Models\PergantianOperator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalShiftSayaController extends Controller
{
    private const STATUS_TERBIT = ['published', 'revised'];

    private const LOKASI = [
        'bacang' => 'IPA Bacang',
        'pedindang' => 'IPA Pedindang',
    ];

    private const NOMOR_SHIFT = [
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

    public function index(Request $request)
    {
        $user = $request->user();
        $pegawai = $user?->pegawai;

        abort_unless(
            $user?->role === 'pegawai' && $pegawai?->jenis_pegawai === 'operator',
            403
        );

        $pegawai->loadMissing('jabatan');


        $yearOptions = range(now()->year + 5, now()->year - 4);

        $filters = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', Rule::in($yearOptions)],
        ]);

        $bulan = (int) ($filters['bulan'] ?? now()->month);
        $tahun = (int) ($filters['tahun'] ?? now()->year);
        $periode = Carbon::create($tahun, $bulan, 1);

        $jadwalOperator = JadwalOperator::query()
            ->where('pegawai_id', $pegawai->id)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->whereIn('status', self::STATUS_TERBIT)
            ->with('details')
            ->orderBy('published_at')
            ->orderBy('id')
            ->get();

        $pergantianOperator = PergantianOperator::query()
            ->where('operator_pengganti_id', $pegawai->id)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->whereHas('jadwalOperator', fn($query) => $query
                ->whereIn('status', self::STATUS_TERBIT))
            ->with(['jadwalOperator.details', 'jadwalOperator.pegawai'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $penugasanPerTanggal = [];

        foreach ($jadwalOperator as $jadwal) {
            $detailsByDate = $jadwal->details
                ->sortBy('shift_ke')
                ->groupBy(fn ($detail) => $detail->tanggal->toDateString());

            foreach ($detailsByDate as $tanggal => $details) {
                $detail = $details->sortBy('shift_ke')->first();
                $secondDetail = $details->sortBy('shift_ke')->values()->get(1);
                $tanggal = $detail->tanggal->toDateString();
                $penugasanPerTanggal[$tanggal] = [
                    'kode_shift' => $detail->kode_shift,
                    'kode_shift_2' => $secondDetail?->kode_shift,
                    'lokasi' => self::LOKASI[$jadwal->lokasi_ipa] ?? $jadwal->lokasi_ipa,
                    'keterangan' => $detail->keterangan,
                    'is_pengganti' => false,
                    'operator_asli' => null,
                    'alasan_pengganti' => null,
                    'status' => $jadwal->status,
                ];
            }
        }

        foreach ($pergantianOperator as $pergantian) {
            $jadwalAsli = $pergantian->jadwalOperator;
            $tanggal = $pergantian->tanggal->toDateString();
            $detailAsli = $jadwalAsli->details->first(
                fn($detail) => $detail->tanggal->toDateString() === $tanggal
            );

            $penugasanPerTanggal[$tanggal] = [
                'kode_shift' => $pergantian->shift_digantikan,
                'lokasi' => self::LOKASI[$jadwalAsli->lokasi_ipa] ?? $jadwalAsli->lokasi_ipa,
                'keterangan' => $detailAsli?->keterangan,
                'is_pengganti' => true,
                'operator_asli' => $jadwalAsli->pegawai?->nama,
                'alasan_pengganti' => $pergantian->alasan,
                'status' => $jadwalAsli->status,
            ];
        }

        $masterSchedules = MasterJamKerja::query()
            ->where('jenis_jadwal', 'shift')
            ->where(function ($query) use ($pegawai) {
                $query->whereNull('jabatan_id')
                    ->orWhere('jabatan_id', $pegawai->jabatan_id);
            })
            ->get();

        $jumlahShift = ['I' => 0, 'II' => 0, 'III' => 0, 'L' => 0];
        $totalMenitKerja = 0;
        $hari = [];

        for ($nomorTanggal = 1; $nomorTanggal <= $periode->daysInMonth; $nomorTanggal++) {
            $tanggal = $periode->copy()->day($nomorTanggal);
            $tanggalKey = $tanggal->toDateString();
            $penugasan = $penugasanPerTanggal[$tanggalKey] ?? null;
            $kodeShift = $penugasan['kode_shift'] ?? null;
            $kodeShift2 = $penugasan['kode_shift_2'] ?? null;
            $jamKerja = null;
            $durasiMenit = null;
            $jamKerja2 = null;
            $durasiMenit2 = null;

            if (isset($jumlahShift[$kodeShift])) {
                $jumlahShift[$kodeShift]++;
            }
            if (isset($jumlahShift[$kodeShift2])) {
                $jumlahShift[$kodeShift2]++;
            }

            if (isset(self::NOMOR_SHIFT[$kodeShift])) {
                $jamKerja = MasterJamKerja::pilihUntukPegawai(
                    $masterSchedules,
                    $pegawai,
                    self::HARI[$tanggal->dayOfWeek],
                    'shift_' . self::NOMOR_SHIFT[$kodeShift]
                );

                if ($jamKerja) {
                    $mulai = Carbon::parse('2000-01-01 ' . $jamKerja->jam_masuk);
                    $selesai = Carbon::parse('2000-01-01 ' . $jamKerja->jam_pulang);

                    if ($jamKerja->isOvernight()) {
                        $selesai->addDay();
                    }

                    $durasiMenit = (int) $mulai->diffInMinutes($selesai);
                    $totalMenitKerja += $durasiMenit;
                }
            }
            if (isset(self::NOMOR_SHIFT[$kodeShift2])) {
                $jamKerja2 = MasterJamKerja::pilihUntukPegawai(
                    $masterSchedules,
                    $pegawai,
                    self::HARI[$tanggal->dayOfWeek],
                    'shift_' . self::NOMOR_SHIFT[$kodeShift2]
                );

                if ($jamKerja2) {
                    $mulai = Carbon::parse('2000-01-01 ' . $jamKerja2->jam_masuk);
                    $selesai = Carbon::parse('2000-01-01 ' . $jamKerja2->jam_pulang);
                    if ($jamKerja2->isOvernight()) {
                        $selesai->addDay();
                    }
                    $durasiMenit2 = (int) $mulai->diffInMinutes($selesai);
                    $totalMenitKerja += $durasiMenit2;
                }
            }

            $hari[] = [
                'tanggal' => $tanggal,
                'kode_shift' => $kodeShift,
                'kode_shift_2' => $kodeShift2,
                'lokasi' => $penugasan['lokasi'] ?? null,
                'keterangan' => $penugasan['keterangan'] ?? null,
                'is_pengganti' => $penugasan['is_pengganti'] ?? false,
                'operator_asli' => $penugasan['operator_asli'] ?? null,
                'alasan_pengganti' => $penugasan['alasan_pengganti'] ?? null,
                'jam_masuk' => $jamKerja?->jam_masuk ? substr((string) $jamKerja->jam_masuk, 0, 5) : null,
                'jam_pulang' => $jamKerja?->jam_pulang ? substr((string) $jamKerja->jam_pulang, 0, 5) : null,
                'melewati_tengah_malam' => $jamKerja?->isOvernight() ?? false,
                'jam_masuk_2' => $jamKerja2?->jam_masuk ? substr((string) $jamKerja2->jam_masuk, 0, 5) : null,
                'jam_pulang_2' => $jamKerja2?->jam_pulang ? substr((string) $jamKerja2->jam_pulang, 0, 5) : null,
                'melewati_tengah_malam_2' => $jamKerja2?->isOvernight() ?? false,
            ];
        }

        $statusJadwal = $jadwalOperator->pluck('status')
            ->merge($pergantianOperator->pluck('jadwalOperator.status'))
            ->contains('revised')
            ? 'Revisi diterbitkan'
            : (($jadwalOperator->isNotEmpty() || $pergantianOperator->isNotEmpty())
                ? 'Published'
                : 'Belum diterbitkan');

        $lokasiPenugasan = collect($penugasanPerTanggal)
            ->pluck('lokasi')
            ->filter()
            ->unique()
            ->implode(', ');

        return view('pegawai.jadwal_shif.index', [
            'pegawai' => $pegawai,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode' => $periode,
            'tahun_options' => $yearOptions,
            'hari' => $hari,
            'jumlah_shift' => $jumlahShift,
            'jumlah_hari_kerja' => $jumlahShift['I'] + $jumlahShift['II'] + $jumlahShift['III'],
            'total_jam_kerja' => round($totalMenitKerja / 60, 2),
            'status_jadwal' => $statusJadwal,
            'lokasi_penugasan' => $lokasiPenugasan ?: '-',
            'periode_sebelumnya' => $periode->copy()->subMonth(),
            'periode_berikutnya' => $periode->copy()->addMonth(),
        ]);
    }
}
