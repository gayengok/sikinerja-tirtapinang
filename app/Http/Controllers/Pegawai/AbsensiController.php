<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Services\JadwalShiftOperatorService;
use App\Services\KalenderKerjaService;
use App\Services\LemburPresensiService;
use App\Services\PresensiHarianService;
use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AbsensiController extends Controller
{
    private const MAX_GPS_ACCURACY = 25;

    public function __construct(
        private readonly JadwalShiftOperatorService $jadwalShiftOperatorService,
        private readonly PresensiHarianService $presensiHarianService,
        private readonly LemburPresensiService $lembur
    ) {}

    public function kalender(Request $request, KalenderKerjaService $kalender)
    {
        $pegawai = $this->pegawaiLogin($request);
        $now = $this->waktuJakarta();
        $filter = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2026,2100'],
        ]);
        $month = Carbon::create((int) ($filter['tahun'] ?? $now->year), (int) ($filter['bulan'] ?? $now->month), 1, 0, 0, 0, 'Asia/Jakarta');

        return view('pegawai.absensi.kalender-kerja', [
            'attendanceRoute' => $this->attendanceRoute($request),
            'month' => $month,
            'today' => $now->toDateString(),
            'days' => $kalender->untukBulan($pegawai, $month, $now),
            'operator' => $pegawai->jenis_pegawai === 'operator',
        ]);
    }

    public function index(Request $request)
    {
        $pegawai = $this->pegawaiLogin($request);
        $waktuSekarang = $this->waktuJakarta();
        $query = $pegawai->absensis()->orderByDesc('tanggal');
        $bulan = $request->query('bulan', $waktuSekarang->month);
        $tahun = $request->query('tahun', $waktuSekarang->year);

        if ($request->filled('bulan') || $request->filled('tahun')) {
            $query->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $absensis = $query->paginate(15)->withQueryString();

        $ringkasanQuery = $pegawai->absensis()
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun);

        $ringkasan = [
            'hadir' => (clone $ringkasanQuery)
                ->whereIn('status', ['hadir', 'shift_1', 'shift_2', 'shift_3'])
                ->count(),
            'izin' => (clone $ringkasanQuery)->where('status', 'izin')->count(),
            'sakit' => (clone $ringkasanQuery)->where('status', 'sakit')->count(),
            'alpa' => (clone $ringkasanQuery)->where('status', 'alpa')->count(),
            'cuti' => (clone $ringkasanQuery)->where('status', 'cuti')->count(),
            'dinas_luar' => (clone $ringkasanQuery)->where('status', 'dinas_luar')->count(),
        ];

        $absensiHariIni = $this->presensiHarianService->untukTampilan($pegawai, $waktuSekarang);

        if (! $absensiHariIni && $this->tanggalIzin($pegawai, $waktuSekarang)->toDateString() !== $waktuSekarang->toDateString()) {
            $absensiHariIni = $pegawai->absensis()->whereDate('tanggal', $this->tanggalIzin($pegawai, $waktuSekarang)->toDateString())->first();
        }
        $tanggalPresensi = $absensiHariIni
            ? Carbon::parse($absensiHariIni->tanggal)
            : $this->tanggalIzin($pegawai, $waktuSekarang);
        $cutiHariIni = $pegawai->absensis()
            ->whereDate('tanggal', $tanggalPresensi->toDateString())
            ->where('status', 'cuti')
            ->exists() || ! empty(app(\App\Services\Cuti\PresensiCutiService::class)->tanggalDisetujui(
                $pegawai->id, $tanggalPresensi->toDateString(), $tanggalPresensi->toDateString()
            ));
        $operatorShiftStatus = ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator'
            ? $this->jadwalShiftOperatorService->statusPadaTanggal($pegawai, $tanggalPresensi)
            : null;
        $hariLiburHariIni = $pegawai->jenis_pegawai === 'operator'
            ? HariLibur::liburShift($operatorShiftStatus)
            : HariLibur::detail($tanggalPresensi->toDateString());
        if ($operatorShiftStatus === 'L') {
            $operatorShiftStatus = null;
        }
        $statusAwal = ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator'
            ? ($operatorShiftStatus && $operatorShiftStatus !== 'L' ? $operatorShiftStatus : '')
            : 'hadir';
        $statusAbsensiAwal = old('status', $absensiHariIni?->status ?? $statusAwal);
        $lemburAktif = $absensiHariIni?->lemburAktifPada($waktuSekarang) ?? false;
        if ($lemburAktif || $statusAbsensiAwal === 'lembur') {
            $statusAbsensiAwal = $absensiHariIni?->status ?? $statusAwal;
        }
        if (
            ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator'
            && preg_match('/^shift_[1-3]$/', $statusAbsensiAwal)
        ) {
            $operatorShiftStatus = $statusAbsensiAwal;
        }
        $jadwalKerjaHariIni = $this->jadwalKerjaUntukTanggal(
            $pegawai,
            $tanggalPresensi,
            $statusAbsensiAwal
        );
        $rentangAbsenMasuk = $jadwalKerjaHariIni?->rentangAbsenMasuk();
        $rentangAbsenPulang = $jadwalKerjaHariIni?->rentangAbsenPulang();
        $absensiMasukHariIni = filled($absensiHariIni?->jam_masuk);
        $absensiPulangHariIni = filled($absensiHariIni?->jam_pulang);
        $adaPresensiHariIni = $absensiMasukHariIni || $absensiPulangHariIni;
        $bisaUbahModePresensi = $pegawai->jenis_pegawai !== 'operator'
            && ($absensiMasukHariIni !== $absensiPulangHariIni)
            && in_array($absensiHariIni?->status, ['hadir', 'dinas_luar'], true);
        $statusPresensiDikunci = $pegawai->jenis_pegawai === 'operator'
            ? $absensiMasukHariIni
            : ($adaPresensiHariIni && ! $bisaUbahModePresensi);
        if ($adaPresensiHariIni && $pegawai->jenis_pegawai !== 'operator') {
            if ($statusPresensiDikunci || ! in_array($statusAbsensiAwal, ['hadir', 'dinas_luar'], true)) {
                $statusAbsensiAwal = $absensiHariIni->status;
            }
        }
        if ($absensiHariIni?->status === 'izin') {
            $statusAbsensiAwal = 'izin';
            $statusPresensiDikunci = true;
        }
        $rentangAbsenMasukAktif = $rentangAbsenMasuk !== null
            && $this->waktuDalamRentang($waktuSekarang, $rentangAbsenMasuk);
        $rentangAbsenPulangAktif = $rentangAbsenPulang !== null
            && $this->waktuDalamRentang($waktuSekarang, $rentangAbsenPulang);
        $bisaAbsenMasuk = $rentangAbsenMasukAktif && ! $absensiMasukHariIni;
        $bisaAbsenPulang = $rentangAbsenPulangAktif
            && ! $absensiPulangHariIni;
        $attendanceScheduleOptions = $this->attendanceScheduleOptions(
            $pegawai,
            $tanggalPresensi,
            $waktuSekarang,
            $absensiMasukHariIni,
            $absensiPulangHariIni,
            $operatorShiftStatus
        );
        if ($lemburAktif) {
            $statusAbsensiAwal = 'lembur';
            $statusPresensiDikunci = true;
            $bisaUbahModePresensi = false;
            $bisaAbsenMasuk = false;
            $rentangAbsenPulangAktif = $absensiHariIni->lemburBisaPulangPada($waktuSekarang);
            $bisaAbsenPulang = $rentangAbsenPulangAktif;
            $mulai = Carbon::createFromTimestamp($absensiHariIni->lembur_mulai_timestamp, 'Asia/Jakarta');
            $batas = Carbon::createFromTimestamp($absensiHariIni->lembur_batas_timestamp, 'Asia/Jakarta');
            $attendanceScheduleOptions['lembur'] = [
                'tersedia' => true,
                'lembur' => true,
                'rentang_masuk' => $rentangAbsenMasuk ? array_map(fn (Carbon $time) => $time->format('H:i'), $rentangAbsenMasuk) : null,
                'rentang_pulang' => [$mulai->format('d/m H:i'), $batas->format('d/m H:i')],
                'rentang_pulang_timestamp' => [$mulai->timestamp, $batas->timestamp],
                'bisa_masuk' => false,
                'bisa_pulang' => $bisaAbsenPulang,
            ];
        }
        $attendanceCalendarMonth = $waktuSekarang->copy()->startOfMonth();

        $attendanceCalendar = in_array($request->user()->role, ['atasan', 'kepala_bagian', 'direktur'], true)
            ? $pegawai->absensis()
            ->whereBetween('tanggal', [
                $attendanceCalendarMonth->toDateString(),
                $attendanceCalendarMonth->copy()->endOfMonth()->toDateString(),
            ])
            ->get(['tanggal', 'jam_masuk', 'jam_pulang', 'status'])
            ->keyBy(fn(Absensi $absensi) => (int) $absensi->tanggal->day)
            : collect();

        return view('pegawai.absensi.index', [
            'pegawai' => $pegawai,
            'lemburAktif' => $lemburAktif,
            'lemburMulai' => $lemburAktif ? $mulai : null,
            'lemburBatas' => $lemburAktif ? $batas : null,
            'lemburSelesai' => $absensiHariIni?->durasiLembur(),
            'absensis' => $absensis,
            'ringkasan' => $ringkasan,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'cutiHariIni' => $cutiHariIni,
            'statusAbsensiAwal' => $statusAbsensiAwal,
            'izinSudahTercatat' => $absensiHariIni?->status === 'izin',
            'bolehAjukanIzin' => $absensiHariIni === null && ! $lemburAktif,
            'statusPresensiDikunci' => $statusPresensiDikunci,
            'bisaUbahModePresensi' => $bisaUbahModePresensi,
            'operatorShiftStatus' => $operatorShiftStatus,
            'attendanceScheduleOptions' => $attendanceScheduleOptions,
            'hariLiburHariIni' => $hariLiburHariIni,
            'absensiMasukHariIni' => $absensiMasukHariIni,
            'detailPresensiHariIni' => $this->presensiHarianService->detail($absensiHariIni),
            'entryButton' => $this->entryButtonPresentation(
                $absensiHariIni,
                $jadwalKerjaHariIni,
                $tanggalPresensi,
                $waktuSekarang,
                $cutiHariIni || $hariLiburHariIni !== null,
                $rentangAbsenMasukAktif
            ),
            'tanggalPresensi' => $tanggalPresensi,
            'absensiPulangHariIni' => $absensiPulangHariIni,
            'jadwalKerjaHariIni' => $jadwalKerjaHariIni,
            'waktuSekarang' => $waktuSekarang,
            'rentangAbsenMasuk' => $rentangAbsenMasuk,
            'rentangAbsenPulang' => $rentangAbsenPulang,
            'rentangAbsenMasukAktif' => $rentangAbsenMasukAktif,
            'rentangAbsenPulangAktif' => $rentangAbsenPulangAktif,
            'bisaAbsenMasuk' => $bisaAbsenMasuk,
            'bisaAbsenPulang' => $bisaAbsenPulang,
            'attendanceCalendarMonth' => $attendanceCalendarMonth,
            'attendanceCalendar' => $attendanceCalendar,
            'attendanceRoute' => $this->attendanceRoute($request),
            'attendanceLabel' => $this->attendanceLabel($request),
            'dashboardRoute' => $this->dashboardRoute($request),
            'geofence' => $this->loadGeofence(),
        ]);
    }

    public function store(Request $request)
    {
        $pegawai = $this->pegawaiLogin($request);
        $jenisPresensi = $request->validate([
            'jenis_presensi' => ['required', 'in:masuk,pulang'],
        ])['jenis_presensi'];
        $waktuSekarang = $this->waktuJakarta();
        $status = $request->validate([
            'status' => ['required', 'in:hadir,dinas_luar,shift_1,shift_2,shift_3,izin,alpa,lembur'],
        ])['status'];
        $tanggalAbsensi = $status === 'izin'
            ? $this->tanggalIzin($pegawai, $waktuSekarang)->toDateString()
            : $waktuSekarang->toDateString();

        $isLembur = $status === 'lembur';
        $izinLembur = $this->lembur->aktifUntuk($pegawai, $waktuSekarang);
        if ($isLembur) {
            if ($jenisPresensi !== 'pulang' || ! $izinLembur?->lemburBisaPulangPada($waktuSekarang)) {
                return back()->with('error', 'Absen pulang lembur belum diizinkan atau di luar batas waktu lembur.');
            }
            $tanggalAbsensi = $izinLembur->tanggal->toDateString();
            // Keep the daily attendance classification; Lembur is a checkout mode.
            $status = $izinLembur->status;
        } elseif ($izinLembur) {
            return back()->with('error', 'Lembur sedang aktif. Muat ulang halaman dan gunakan status Lembur untuk absen pulang.');
        }

        if (! $isLembur && $jenisPresensi === 'pulang' && $status === 'shift_3') {
            $absensiShiftMalam = $this->absensiShiftMalamYangBisaPulang($pegawai, $waktuSekarang);

            if ($absensiShiftMalam) {
                $tanggalAbsensi = Carbon::parse($absensiShiftMalam->tanggal)->toDateString();
            }
        }

        $isOperator = ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator';
        $operatorShiftStatus = $isOperator
            ? $this->jadwalShiftOperatorService->statusPadaTanggal($pegawai, Carbon::parse($tanggalAbsensi))
            : null;

        if ($isOperator) {
            if ($operatorShiftStatus === 'L') {
                return back()->with('error', 'Tidak ada shift hari ini.');
            }
            if (! $operatorShiftStatus) {
                return back()->with('error', 'Jadwal shift pada tanggal ini belum ditetapkan atau diterbitkan oleh Atasan.');
            }

            if (
                ! in_array($status, [$operatorShiftStatus, 'izin', 'alpa', 'dinas_luar'], true)
            ) {
                return back()->with('error', 'Status presensi tidak sesuai dengan jadwal shift yang ditetapkan Atasan.');
            }
        } elseif (str_starts_with($status, 'shift_')) {
            return back()->with('error', 'Status presensi tidak sesuai dengan jenis pegawai Anda.');
        }

        if (app(\App\Services\Cuti\PresensiCutiService::class)->tanggalDisetujui($pegawai->id, $tanggalAbsensi, $tanggalAbsensi)) {
            return back()->with('error', 'Presensi tidak tersedia pada tanggal cuti yang disetujui.');
        }

        $hariLiburHariIni = $isOperator ? null : HariLibur::detail($tanggalAbsensi);

        if ($hariLiburHariIni) {
            return to_route($this->attendanceRoute($request) . '.index')
                ->with('error', "Presensi tidak tersedia pada {$hariLiburHariIni['label']}.");
        }

        $jadwalKerja = $this->jadwalKerjaUntukTanggal(
            $pegawai,
            Carbon::parse($tanggalAbsensi),
            $isOperator ? $operatorShiftStatus : $status
        );

        if (! $jadwalKerja) {
            $jenisJadwal = str_starts_with($status, 'shift_')
                ? 'Shift ' . substr($status, 6)
                : 'jam kerja normal';

            return back()->with('error', "Jadwal {$jenisJadwal} hari ini belum diatur. Silakan hubungi admin.");
        }

        $rentangPresensi = $jenisPresensi === 'masuk'
            ? $jadwalKerja->rentangAbsenMasuk()
            : $jadwalKerja->rentangAbsenPulang();

        // Reject an existing attendance before asking for an izin reason.
        // The locked transaction below repeats this guard for concurrent submits.
        if ($status === 'izin') {
            $presensiTercatat = $pegawai->absensis()->whereDate('tanggal', $tanggalAbsensi)->first();
            if ($presensiTercatat) {
                return back()->with('error', $presensiTercatat->status === 'izin'
                    ? 'Izin pada tanggal ini sudah tercatat. Tidak perlu mengirim presensi lagi.'
                    : 'Status presensi sebelumnya tidak dapat diubah. Pilih mode kerja yang sesuai.');
            }
        }

        if ($status === 'izin' && ! $this->dalamJamIzin($jadwalKerja, $tanggalAbsensi, $waktuSekarang)) {
            return back()->with('error', 'Izin hanya dapat diajukan selama jam kerja yang dijadwalkan.');
        }
        if ($status !== 'izin' && ! $isLembur && ! $this->waktuDalamRentang($waktuSekarang, $rentangPresensi)) {
            return back()->with('error', $this->pesanDiLuarRentang($jenisPresensi, $rentangPresensi, $waktuSekarang));
        }

        $validated = $request->validate([
            'keterangan' => [$status === 'izin' ? 'required' : 'nullable', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => [
                'required',
                'numeric',
                'min:0',
            ],
            'foto' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ], [
            'keterangan.required' => 'Alasan izin wajib diisi.',
            'latitude.required' => 'Lokasi GPS belum tersedia.',
            'longitude.required' => 'Lokasi GPS belum tersedia.',
            'foto.required' => 'Foto presensi wajib diambil.',
            'foto.image' => 'Foto presensi harus berupa gambar yang valid.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
        ]);
        $validated['status'] = $status;

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $accuracy = (float) $validated['accuracy'];

        $office = $this->detectOffice($latitude, $longitude);
        $diLuarKantor = $office === null;

        $lokasiAbsensi = $pegawai->lokasiAbsensiDiperbolehkan();

        if ($status !== 'izin' && ! $isLembur && $office && ! in_array($office['id'], $lokasiAbsensi, true)) {
            $namaLokasi = collect($lokasiAbsensi)
                ->map(fn(string $id) => Pegawai::LOKASI_KANTOR[$id] ?? $id)
                ->implode(', ');

            return back()->with(
                'error',
                "Presensi ditolak. Lokasi absensi pegawai hanya di: {$namaLokasi}."
            );
        }

        if ($diLuarKantor && ! $isLembur && ! in_array($status, ['dinas_luar', 'izin'], true)) {
            return back()->with(
                'error',
                'Presensi ditolak. Lokasi berada di luar area kantor. Jika menggunakan laptop, periksa Layanan lokasi Windows dan Wi-Fi; jangan kirim presensi sampai titik lokasi valid.'
            );
        }

        // Overtime may be anywhere; still keep coordinates and measured accuracy.
        // Within a known office apply the ordinary accuracy requirement.
        if ($status !== 'izin' && ($isLembur ? ! $diLuarKantor : $status !== 'dinas_luar') && $accuracy > self::MAX_GPS_ACCURACY) {
            return back()->with(
                'error',
                'Akurasi lokasi melebihi 25 meter. Aktifkan Layanan lokasi dan Wi-Fi; laptop tanpa GPS fisik mungkin perlu menggunakan status Bekerja Di Luar.'
            );
        }

        $distance = $office
            ? $this->distanceInMeters(
                $latitude,
                $longitude,
                (float) $office['distance_lat'],
                (float) $office['distance_lng']
            )
            : null;
        $officeId = $office['id'] ?? null;

        $kolomWaktu = $jenisPresensi === 'masuk' ? 'jam_masuk' : 'jam_pulang';

        $result = DB::transaction(function () use (
            $pegawai,
            $jadwalKerja,
            $jenisPresensi,
            $kolomWaktu,
            $validated,
            $distance,
            $request,
            $tanggalAbsensi,
            $diLuarKantor,
            $officeId,
            $isLembur,
            $izinLembur
        ): array {
            $pegawai->newQuery()
                ->whereKey($pegawai->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $waktuSekarang = $this->waktuJakarta();
            $tanggal = $tanggalAbsensi;
            $absensiHariIni = $pegawai->absensis()
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();

            if ($absensiHariIni?->status === 'cuti' || app(\App\Services\Cuti\PresensiCutiService::class)->tanggalDisetujui($pegawai->id, $tanggal, $tanggal)) {
                return [
                    'error' => 'Absensi tidak dapat diubah karena Anda sedang cuti hari ini.',
                ];
            }

            // Recheck the authorization while holding the same employee lock as
            // the supervisor. A stale form cannot bypass activation or the deadline.
            $izinSaatIni = $this->lembur->aktifUntuk($pegawai, $waktuSekarang);
            if ($isLembur && (! $izinSaatIni?->lemburBisaPulangPada($waktuSekarang)
                || $absensiHariIni?->id !== $izinLembur?->id
                || $izinSaatIni?->id !== $izinLembur?->id
                || $absensiHariIni?->status !== $validated['status'])) {
                return ['error' => 'Izin lembur tidak berlaku lagi. Muat ulang halaman.'];
            }
            if (! $isLembur && $izinSaatIni) {
                return ['error' => 'Lembur sedang aktif. Muat ulang halaman dan gunakan status Lembur untuk absen pulang.'];
            }

            if ($absensiHariIni?->status === 'izin') {
                return ['error' => 'Izin pada tanggal ini sudah tercatat. Tidak perlu mengirim presensi lagi.'];
            }
            if ($validated['status'] === 'izin' && $absensiHariIni) {
                return ['error' => 'Status presensi sebelumnya tidak dapat diubah. Pilih mode kerja yang sesuai.'];
            }
            if (filled($absensiHariIni?->{$kolomWaktu})) {
                return [
                    'warning' => "Presensi {$jenisPresensi} hari ini sudah tercatat.",
                ];
            }

            // A second punch may change its work location/mode, but cannot turn
            // an existing normal attendance into a whole-day excuse.
            if ($pegawai->jenis_pegawai !== 'operator' && $absensiHariIni
                && (filled($absensiHariIni->jam_masuk) || filled($absensiHariIni->jam_pulang))) {
                $existing = $absensiHariIni->status;
                $requested = $validated['status'];
                $workModes = ['hadir', 'dinas_luar'];
                if ($existing !== $requested
                    && (! in_array($existing, $workModes, true) || ! in_array($requested, $workModes, true))) {
                    return ['error' => 'Status presensi sebelumnya tidak dapat diubah. Pilih mode kerja yang sesuai.'];
                }
            }

            $rentangPresensi = $jenisPresensi === 'masuk'
                ? $jadwalKerja->rentangAbsenMasuk()
                : $jadwalKerja->rentangAbsenPulang();
            if ($validated['status'] === 'izin') {
                if (! $this->dalamJamIzin($jadwalKerja, $tanggal, $waktuSekarang)) {
                    return ['error' => 'Izin hanya dapat diajukan selama jam kerja yang dijadwalkan.'];
                }
            } elseif (! $isLembur && ! $this->waktuDalamRentang($waktuSekarang, $rentangPresensi)) {
                return [
                    'error' => $this->pesanDiLuarRentang($jenisPresensi, $rentangPresensi, $waktuSekarang),
                ];
            }

            $fotoPath = $request->file('foto')->store('absensi', 'public');

            $dataAbsensi = [
                'jenis_presensi' => $jenisPresensi,
                'jam_masuk' => $jenisPresensi === 'masuk'
                    ? $waktuSekarang->format('H:i:s')
                    : $absensiHariIni?->jam_masuk,
                'jam_pulang' => $jenisPresensi === 'pulang'
                    ? $waktuSekarang->format('H:i:s')
                    : $absensiHariIni?->jam_pulang,
                'status' => $validated['status'],
                'sumber' => 'manual',
                'keterangan' => $validated['keterangan'] ?? null,
                'foto_path' => $fotoPath,
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'jarak_lokasi' => $distance !== null ? round($distance, 2) : null,
                'di_luar_kantor' => $diLuarKantor,
                'lokasi_kantor' => $officeId,
                'akurasi_gps' => round((float) $validated['accuracy'], 2),
                'status_verifikasi' => null,
                'catatan_verifikasi' => null,
                'diverifikasi_oleh' => null,
                'diverifikasi_pada' => null,
            ];

            $bukti = $absensiHariIni?->buktiPresensi() ?? [];
            $bukti[$jenisPresensi] = array_intersect_key($dataAbsensi, array_flip(Absensi::BUKTI_FIELDS));
            if ($validated['status'] === 'izin') {
                $bukti[$jenisPresensi]['izin_potong_cuti'] = true;
            }
            if ($isLembur) {
                $bukti['pulang']['status'] = 'lembur';
                $dataAbsensi['lembur_selesai_timestamp'] = $waktuSekarang->timestamp;
            }
            $dataAbsensi['detail_presensi'] = $bukti;

            // Keep the normal daily-attendance classification for a mixed day
            // so switching to outside-office cannot erase normal time rules.
            if ($pegawai->jenis_pegawai !== 'operator'
                && $absensiHariIni
                && (filled($absensiHariIni->jam_masuk) || filled($absensiHariIni->jam_pulang))
                && in_array($absensiHariIni->status, ['hadir', 'dinas_luar'], true)
                && in_array($validated['status'], ['hadir', 'dinas_luar'], true)
                && in_array('hadir', [$absensiHariIni->status, $validated['status']], true)) {
                $dataAbsensi['status'] = 'hadir';
            }

            if ($absensiHariIni) {
                $absensiHariIni->update($dataAbsensi);
                $savedAttendance = $absensiHariIni;
            } else {
                $savedAttendance = $pegawai->absensis()->create(
                    array_merge(['tanggal' => $tanggal], $dataAbsensi)
                );
            }

            app(\App\Services\TeamAttendancePushService::class)->recorded(
                $savedAttendance,
                $jenisPresensi,
                $waktuSekarang,
                $diLuarKantor
            );

            if (\App\Services\WebPushService::configured()) {
                $late = $jenisPresensi === 'masuk' && $waktuSekarang->gt(Carbon::parse($tanggal, 'Asia/Jakarta')->setTimeFromTimeString($jadwalKerja->jam_masuk)->addMinutes((int) $jadwalKerja->toleransi_menit));
                $messages = $jenisPresensi === 'masuk' ? ($late ? ['Duh, hari ini terlambat. Besok lebih awal, ya!', 'Yuk, tingkatkan kedisiplinan besok. Tetap semangat!'] : ['Hebat! Kamu datang tepat waktu. Pertahankan, ya!', 'Awal yang baik! Semangat bekerja hari ini.']) : ($isLembur ? ['Terima kasih sudah bekerja ekstra. Hati-hati di jalan pulang!'] : ['Hati-hati di jalan pulang! Terima kasih atas kerja kerasmu.', 'Selamat beristirahat. Semoga perjalananmu aman!']);
                if (in_array($validated['status'], ['izin','alpa','sakit'], true)) {
                    $messages = ['Status '.ucfirst($validated['status']).' sudah tercatat. Silakan pantau hasil verifikasinya.'];
                }
                app(\App\Services\WebPushService::class)->enqueue($request->user(), 'personal-punch:'.$savedAttendance->id.':'.$jenisPresensi, 'personal_punch', $savedAttendance->tanggal->toDateString(), 'Presensi berhasil', $pegawai->nama.', '.$messages[array_rand($messages)], route($this->attendanceRoute($request).'.index', [], false), now()->addHours(2));
            }

            // Both photo paths are retained in detail_presensi for the reviewer.
            return ['success' => true];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        if (isset($result['warning'])) {
            return to_route($this->attendanceRoute($request) . '.index')
                ->with('attendance_warning', $result['warning'])
                ->with('attendance_warning_type', $jenisPresensi);
        }

        return to_route($this->attendanceRoute($request) . '.index')
            ->with(
                'success',
                $isLembur
                    ? 'Presensi pulang lembur berhasil disimpan.'
                    : ($status === 'izin' ? 'Izin berhasil diajukan. Kuota cuti tahunan berkurang satu hari setelah verifikasi.' : ($diLuarKantor
                        ? 'Data absensi berhasil disimpan. Lokasi terdeteksi di luar kantor dan telah dicatat untuk verifikasi.'
                        : 'Presensi berhasil disimpan.'))
            );
    }

    public function show(Request $request, Absensi $absensi)
    {
        $pegawai = $this->pegawaiLogin($request);
        $data = $pegawai->absensis()->find($absensi->id);

        abort_if(!$data, 404, 'Data absensi tidak ditemukan.');
        $officeNames = [];

        foreach ($this->loadGeofence()['features'] as $feature) {
            $officeNames[$feature['properties']['id']] = $feature['properties']['name'];
        }

        return view('pegawai.absensi.show', [
            'absensi' => $data,
            'officeNames' => $officeNames,
            'attendanceRoute' => $this->attendanceRoute($request),
            'attendanceLabel' => $this->attendanceLabel($request),
            'dashboardRoute' => $this->dashboardRoute($request),
        ]);
    }

    private function attendanceRoute(Request $request): string
    {
        return match ($request->user()->role) {
            'atasan' => 'atasan.absensi-saya',
            'kepala_bagian' => 'kepala_bagian.absensi-saya',
            'direktur' => 'direktur.absensi-saya',
            default => 'pegawai.absensi',
        };
    }

    private function attendanceLabel(Request $request): string
    {
        return match ($request->user()->role) {
            'atasan' => 'Atasan',
            'kepala_bagian' => 'Kepala Bagian',
            'direktur' => 'Direktur',
            default => 'Pegawai',
        };
    }

    private function dashboardRoute(Request $request): string
    {
        return match ($request->user()->role) {
            'atasan' => 'atasan.dashboard',
            'kepala_bagian' => 'kepala_bagian.dashboard',
            'direktur' => 'direktur.dashboard',
            default => 'pegawai.dashboard',
        };
    }

    private function pegawaiLogin(Request $request)
    {
        $pegawai = $request->user()->pegawai;

        abort_if(
            !$pegawai,
            403,
            'Data pegawai untuk akun Anda tidak ditemukan.'
        );

        return $pegawai;
    }

    private function jadwalKerjaUntukTanggal(
        Pegawai $pegawai,
        Carbon $tanggal,
        string $status = 'hadir'
    ): ?MasterJamKerja {
        if (
            ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator'
            && ! preg_match('/^shift_[1-3]$/', $status)
        ) {
            $status = $this->jadwalShiftOperatorService->statusPadaTanggal($pegawai, $tanggal) ?? $status;
        }

        return MasterJamKerja::untukPegawaiPadaTanggal($pegawai, $tanggal, $status);
    }

    private function absensiShiftMalamYangBisaPulang(Pegawai $pegawai, Carbon $waktuSekarang): ?Absensi
    {
        return $this->presensiHarianService->shiftMalamYangBisaPulang($pegawai, $waktuSekarang);
    }

    private function tanggalIzin(Pegawai $pegawai, Carbon $sekarang): Carbon
    {
        if ($pegawai->jenis_pegawai === 'operator') {
            $kemarin = $sekarang->copy()->subDay();
            $shift = $this->jadwalShiftOperatorService->statusPadaTanggal($pegawai, $kemarin);
            $jadwal = $shift && $shift !== 'L' ? $this->jadwalKerjaUntukTanggal($pegawai, $kemarin, $shift) : null;
            if ($jadwal && $jadwal->isOvernight() && $this->dalamJamIzin($jadwal, $kemarin->toDateString(), $sekarang)) {
                return $kemarin;
            }
        }
        return $sekarang;
    }

    private function rentangIzin(MasterJamKerja $jadwal, string $tanggal): array
    {
        $awal = Carbon::parse($tanggal, 'Asia/Jakarta')->setTimeFromTimeString($jadwal->jam_masuk);
        $akhir = Carbon::parse($tanggal, 'Asia/Jakarta')->setTimeFromTimeString($jadwal->jam_pulang);
        if ($jadwal->isOvernight()) $akhir->addDay();
        return [$awal, $akhir];
    }

    private function dalamJamIzin(MasterJamKerja $jadwal, string $tanggal, Carbon $sekarang): bool
    {
        [$awal, $akhir] = $this->rentangIzin($jadwal, $tanggal);
        return $sekarang->betweenIncluded($awal, $akhir);
    }

    private function attendanceScheduleOptions(
        Pegawai $pegawai,
        Carbon $tanggal,
        Carbon $waktuSekarang,
        bool $absensiMasukHariIni,
        bool $absensiPulangHariIni,
        ?string $operatorShiftStatus
    ): array {
        $options = [];

        $statuses = ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator'
            ? array_filter([
                $operatorShiftStatus,
                'izin',
                'alpa',
            ])
            : ['hadir', 'dinas_luar', 'izin', 'alpa'];

        foreach ($statuses as $status) {
            $jadwal = $this->jadwalKerjaUntukTanggal($pegawai, $tanggal, $status);
            $rentangMasuk = $jadwal?->rentangAbsenMasuk();
            $rentangPulang = $jadwal?->rentangAbsenPulang();

            if ($status === 'izin' && $jadwal) {
                $rentangMasuk = $rentangPulang = $this->rentangIzin($jadwal, $tanggal->toDateString());
            }
            $options[$status] = [
                'tersedia' => $jadwal !== null,
                'jam_masuk' => $jadwal ? substr((string) $jadwal->jam_masuk, 0, 5) : null,
                'jam_pulang' => $jadwal ? substr((string) $jadwal->jam_pulang, 0, 5) : null,
                'rentang_masuk' => $rentangMasuk
                    ? array_map(fn(Carbon $waktu) => $waktu->format('H:i'), $rentangMasuk)
                    : null,
                'rentang_pulang' => $rentangPulang
                    ? array_map(fn(Carbon $waktu) => $waktu->format('H:i'), $rentangPulang)
                    : null,
                'rentang_masuk_timestamp' => $rentangMasuk ? array_map(fn(Carbon $waktu) => $status === 'izin' ? $waktu->timestamp : $waktuSekarang->copy()->setTimeFromTimeString($waktu->format('H:i:s'))->timestamp, $rentangMasuk) : null,
                'rentang_pulang_timestamp' => $rentangPulang ? array_map(fn(Carbon $waktu) => $status === 'izin' ? $waktu->timestamp : $waktuSekarang->copy()->setTimeFromTimeString($waktu->format('H:i:s'))->timestamp, $rentangPulang) : null,
                'bisa_masuk' => $rentangMasuk !== null
                    && ($status === 'izin' ? $this->dalamJamIzin($jadwal, $tanggal->toDateString(), $waktuSekarang) : $this->waktuDalamRentang($waktuSekarang, $rentangMasuk))
                    && ! $absensiMasukHariIni,
                'bisa_pulang' => $rentangPulang !== null
                    && ($status === 'izin' ? $this->dalamJamIzin($jadwal, $tanggal->toDateString(), $waktuSekarang) : $this->waktuDalamRentang($waktuSekarang, $rentangPulang))
                    && ! $absensiPulangHariIni,
            ];
        }

        return $options;
    }

    private function entryButtonPresentation(
        ?Absensi $absensi,
        ?MasterJamKerja $jadwal,
        Carbon $tanggal,
        Carbon $sekarang,
        bool $locked,
        bool $rentangAktif
    ): array {
        $status = $absensi?->status;
        $entry = ['state' => 'waiting', 'label' => 'Masuk', 'duration' => null, 'missing_after' => null];
        $baseDate = Carbon::parse($tanggal->toDateString(), 'Asia/Jakarta');

        if (filled($absensi?->jam_masuk)) {
            if (in_array($status, ['izin', 'sakit', 'cuti'], true)) {
                return array_replace($entry, ['state' => 'excused', 'label' => ucfirst($status)]);
            }

            $entry = array_replace($entry, ['state' => 'present', 'label' => 'Hadir']);

            if ($jadwal && in_array($status, ['hadir', 'dinas_luar', 'shift_1', 'shift_2', 'shift_3'], true)) {
                $batas = $baseDate->copy()->setTimeFromTimeString($jadwal->jam_masuk)
                    ->addMinutes((int) $jadwal->toleransi_menit);
                $aktual = $baseDate->copy()->setTimeFromTimeString($absensi->jam_masuk);
                $detik = $aktual->timestamp - $batas->timestamp;

                if ($detik > 0) {
                    return array_replace($entry, [
                        'state' => 'late',
                        'label' => 'Hadir telat',
                        'duration' => ($detik >= 3600 ? intdiv($detik, 3600) . ' jam ' : '')
                            . intdiv($detik % 3600, 60) . ' menit '
                            . ($detik % 60) . ' detik',
                    ]);
                }
            }

            return $entry;
        }

        if ($locked || ! $jadwal || in_array($status, ['izin', 'sakit', 'cuti'], true)) {
            return $entry;
        }

        [$buka, $tutup] = $jadwal->rentangAbsenMasuk();
        $batasTutup = $baseDate->copy()->setTimeFromTimeString($tutup->format('H:i:s'));
        if (
            $tutup->format('H:i:s') < $buka->format('H:i:s')
            && $jadwal->jam_masuk >= $buka->format('H:i:s')
        ) {
            $batasTutup->addDay();
        }

        $entry['missing_after'] = $batasTutup->timestamp;

        if (! $rentangAktif && $sekarang->timestamp > $entry['missing_after']) {
            $entry['state'] = 'missed';
            $entry['label'] = 'Tidak absen';
        }

        return $entry;
    }

    private function waktuDalamRentang(Carbon $waktuSekarang, array $rentang): bool
    {
        return $this->presensiHarianService->waktuDalamRentang($waktuSekarang, $rentang);
    }

    private function waktuJakarta(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    private function pesanDiLuarRentang(string $jenisPresensi, array $rentang, Carbon $waktuSekarang): string
    {
        [$waktuBuka, $waktuTutup] = $rentang;
        $labelJenis = $jenisPresensi === 'masuk' ? 'masuk' : 'pulang';
        $labelBuka = $waktuBuka->format('H:i');
        $labelTutup = $waktuTutup->format('H:i');

        if ($waktuSekarang->format('H:i:s') < $waktuBuka->format('H:i:s')) {
            return "Absen {$labelJenis} baru dibuka pukul {$labelBuka}.";
        }

        return "Batas absen {$labelJenis} pukul {$labelTutup} sudah lewat.";
    }

    private function loadGeofence(): array
    {
        $path = resource_path('geojson/GeofencingPDAM.geojson');

        if (!is_file($path)) {
            throw new RuntimeException('File GeoJSON tidak ditemukan: ' . $path);
        }

        $geojson = json_decode(
            file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (($geojson['type'] ?? null) !== 'FeatureCollection') {
            throw new RuntimeException('GeoJSON harus berupa FeatureCollection.');
        }

        $features = $geojson['features'] ?? [];

        if (!is_array($features) || $features === []) {
            throw new RuntimeException('GeoJSON harus memiliki minimal satu feature.');
        }

        foreach ($features as $feature) {
            $properties = $feature['properties'] ?? [];
            $geometry = $feature['geometry'] ?? [];

            if (
                ($feature['type'] ?? null) !== 'Feature'
                || !is_string($properties['id'] ?? null)
                || !is_string($properties['name'] ?? null)
                || !is_numeric($properties['distance_lat'] ?? null)
                || !is_numeric($properties['distance_lng'] ?? null)
            ) {
                throw new RuntimeException('Properties GeoJSON kantor tidak valid.');
            }

            if (($geometry['type'] ?? null) !== 'Polygon') {
                throw new RuntimeException('Geometry GeoJSON harus bertipe Polygon.');
            }

            $rings = $geometry['coordinates'] ?? [];

            if (!is_array($rings) || $rings === []) {
                throw new RuntimeException('Koordinat polygon GeoJSON tidak valid.');
            }

            foreach ($rings as $ring) {
                if (!is_array($ring) || count($ring) < 4) {
                    throw new RuntimeException('Koordinat polygon GeoJSON tidak valid.');
                }
            }
        }

        return $geojson;
    }

    private function detectOffice(float $latitude, float $longitude): ?array
    {
        foreach ($this->loadGeofence()['features'] as $feature) {
            $rings = $feature['geometry']['coordinates'];

            if (!$this->pointInRing($longitude, $latitude, $rings[0])) {
                continue;
            }

            foreach (array_slice($rings, 1) as $hole) {
                if ($this->pointInRing($longitude, $latitude, $hole)) {
                    continue 2;
                }
            }

            return $feature['properties'];
        }

        return null;
    }

    private function pointInRing(float $x, float $y, array $ring): bool
    {
        $inside = false;
        $count = count($ring);

        if ($count < 4) {
            return false;
        }

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];

            $cross = ($x - $xi) * ($yj - $yi)
                - ($y - $yi) * ($xj - $xi);

            if (
                abs($cross) < 1e-12
                && $x >= min($xi, $xj)
                && $x <= max($xi, $xj)
                && $y >= min($yi, $yj)
                && $y <= max($yi, $yj)
            ) {
                return true;
            }

            if (($yi > $y) !== ($yj > $y)) {
                $intersectionX = $xi
                    + ($y - $yi) * ($xj - $xi) / ($yj - $yi);

                if ($x < $intersectionX) {
                    $inside = !$inside;
                }
            }
        }

        return $inside;
    }

    private function distanceInMeters(
        float $latitude,
        float $longitude,
        float $officeLatitude,
        float $officeLongitude
    ): float {
        $earthRadius = 6371000;
        $latitudeDifference = deg2rad($latitude - $officeLatitude);
        $longitudeDifference = deg2rad($longitude - $officeLongitude);

        $a = sin($latitudeDifference / 2) ** 2
            + cos(deg2rad($officeLatitude))
            * cos(deg2rad($latitude))
            * sin($longitudeDifference / 2) ** 2;

        return $earthRadius * 2 * asin(min(1, sqrt($a)));
    }
}