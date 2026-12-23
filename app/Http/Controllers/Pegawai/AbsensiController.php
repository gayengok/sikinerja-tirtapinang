<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Services\JadwalShiftOperatorService;
use App\Services\PresensiHarianService;
use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AbsensiController extends Controller
{
    private const MAX_GPS_ACCURACY = 25;

    public function __construct(
        private readonly JadwalShiftOperatorService $jadwalShiftOperatorService,
        private readonly PresensiHarianService $presensiHarianService
    ) {}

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

        $tanggalPresensi = $absensiHariIni
            ? Carbon::parse($absensiHariIni->tanggal)
            : $waktuSekarang;
        $cutiHariIni = $pegawai->absensis()
            ->whereDate('tanggal', $tanggalPresensi->toDateString())
            ->where('status', 'cuti')
            ->exists();
        $operatorShiftStatus = ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator'
            ? $this->jadwalShiftOperatorService->statusPadaTanggal($pegawai, $tanggalPresensi)
            : null;
        if ($operatorShiftStatus === 'L') {
            $operatorShiftStatus = null;
        }
        $statusAwal = ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator'
            ? ($operatorShiftStatus && $operatorShiftStatus !== 'L' ? $operatorShiftStatus : '')
            : 'hadir';
        $statusAbsensiAwal = old('status', $absensiHariIni?->status ?? $statusAwal);
        if (
            ($pegawai->jenis_pegawai ?? 'pegawai') === 'operator'
            && preg_match('/^shift_[1-3]$/', $statusAbsensiAwal)
        ) {
            $operatorShiftStatus = $statusAbsensiAwal;
        }
        $hariLiburHariIni = HariLibur::detail($tanggalPresensi->toDateString());
        $jadwalKerjaHariIni = $this->jadwalKerjaUntukTanggal(
            $pegawai,
            $tanggalPresensi,
            $statusAbsensiAwal
        );
        $rentangAbsenMasuk = $jadwalKerjaHariIni?->rentangAbsenMasuk();
        $rentangAbsenPulang = $jadwalKerjaHariIni?->rentangAbsenPulang();
        $absensiMasukHariIni = filled($absensiHariIni?->jam_masuk);
        $absensiPulangHariIni = filled($absensiHariIni?->jam_pulang);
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
        $attendanceCalendarMonth = $waktuSekarang->copy()->startOfMonth();

        $attendanceCalendar = in_array($request->user()->role, ['atasan', 'kepala_bagian'], true)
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
            'absensis' => $absensis,
            'ringkasan' => $ringkasan,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'cutiHariIni' => $cutiHariIni,
            'statusAbsensiAwal' => $statusAbsensiAwal,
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
            'status' => ['required', 'in:hadir,dinas_luar,shift_1,shift_2,shift_3,izin,alpa'],
        ])['status'];
        $tanggalAbsensi = $waktuSekarang->toDateString();

        if ($jenisPresensi === 'pulang' && $status === 'shift_3') {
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
            if (! $operatorShiftStatus || $operatorShiftStatus === 'L') {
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

        $hariLiburHariIni = HariLibur::detail($tanggalAbsensi);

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

        if (! $this->waktuDalamRentang($waktuSekarang, $rentangPresensi)) {
            return back()->with('error', $this->pesanDiLuarRentang($jenisPresensi, $rentangPresensi, $waktuSekarang));
        }

        $validated = $request->validate([
            'keterangan' => ['nullable', 'string', 'max:1000'],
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

        if ($office && ! in_array($office['id'], $lokasiAbsensi, true)) {
            $namaLokasi = collect($lokasiAbsensi)
                ->map(fn(string $id) => Pegawai::LOKASI_KANTOR[$id] ?? $id)
                ->implode(', ');

            return back()->with(
                'error',
                "Presensi ditolak. Lokasi absensi pegawai hanya di: {$namaLokasi}."
            );
        }

        if ($diLuarKantor && $status !== 'dinas_luar') {
            return back()->with(
                'error',
                'Presensi ditolak. Lokasi berada di luar area kantor. Jika menggunakan laptop, periksa Layanan lokasi Windows dan Wi-Fi; jangan kirim presensi sampai titik lokasi valid.'
            );
        }

        if ($status !== 'dinas_luar' && $accuracy > self::MAX_GPS_ACCURACY) {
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
            $officeId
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

            if (filled($absensiHariIni?->{$kolomWaktu})) {
                return [
                    'warning' => "Presensi {$jenisPresensi} hari ini sudah tercatat.",
                ];
            }

            $rentangPresensi = $jenisPresensi === 'masuk'
                ? $jadwalKerja->rentangAbsenMasuk()
                : $jadwalKerja->rentangAbsenPulang();
            if (! $this->waktuDalamRentang($waktuSekarang, $rentangPresensi)) {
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

            return [
                'foto_path' => $fotoPath,
                'old_foto_path' => $absensiHariIni?->foto_path,
            ];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        if (isset($result['warning'])) {
            return to_route($this->attendanceRoute($request) . '.index')
                ->with('attendance_warning', $result['warning'])
                ->with('attendance_warning_type', $jenisPresensi);
        }

        if (
            $result['old_foto_path']
            && $result['old_foto_path'] !== $result['foto_path']
        ) {
            Storage::disk('public')->delete($result['old_foto_path']);
        }

        return to_route($this->attendanceRoute($request) . '.index')
            ->with(
                'success',
                $diLuarKantor
                    ? 'Data absensi berhasil disimpan. Lokasi terdeteksi di luar kantor dan telah dicatat untuk verifikasi.'
                    : 'Presensi berhasil disimpan.'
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
            default => 'pegawai.absensi',
        };
    }

    private function attendanceLabel(Request $request): string
    {
        return match ($request->user()->role) {
            'atasan' => 'Atasan',
            'kepala_bagian' => 'Kepala Bagian',
            default => 'Pegawai',
        };
    }

    private function dashboardRoute(Request $request): string
    {
        return match ($request->user()->role) {
            'atasan' => 'atasan.dashboard',
            'kepala_bagian' => 'kepala_bagian.dashboard',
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
                'rentang_masuk_timestamp' => $rentangMasuk ? array_map(fn(Carbon $waktu) => $waktuSekarang->copy()->setTimeFromTimeString($waktu->format('H:i:s'))->timestamp, $rentangMasuk) : null,
                'rentang_pulang_timestamp' => $rentangPulang ? array_map(fn(Carbon $waktu) => $waktuSekarang->copy()->setTimeFromTimeString($waktu->format('H:i:s'))->timestamp, $rentangPulang) : null,
                'bisa_masuk' => $rentangMasuk !== null
                    && $this->waktuDalamRentang($waktuSekarang, $rentangMasuk)
                    && ! $absensiMasukHariIni,
                'bisa_pulang' => $rentangPulang !== null
                    && $this->waktuDalamRentang($waktuSekarang, $rentangPulang)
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

            if ($jadwal && in_array($status, ['hadir', 'shift_1', 'shift_2', 'shift_3'], true)) {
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