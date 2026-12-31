<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\MasterJamKerja;
use App\Models\Pegawai;
use App\Services\LemburPresensiService;
use App\Services\HasilPenilaianService;
use App\Services\PegawaiNotificationService;
use App\Services\TeamVisibilityService;
use App\Support\HariLibur;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AbsensiAtasanController extends Controller
{
    public function index(Request $request, TeamVisibilityService $teamVisibility, LemburPresensiService $lembur)
    {
        $pegawaiIds = $teamVisibility->attendanceEmployeeIds($request->user());

        $jenisPegawai = match ($request->user()->role) {
            'kepala_bagian' => 'Atasan',
            'direktur' => 'Kepala Bagian',
            default => 'Pegawai',
        };

        $validated = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'tanggal' => ['nullable', 'integer', 'between:1,31'],
            'status' => [
                'nullable',
                Rule::in([
                    'hadir',
                    'izin',
                    'sakit',
                    'alpa',
                    'tidak_hadir',
                    'cuti',
                    'dinas_luar',
                    'shift_1',
                    'shift_2',
                    'shift_3',
                ]),
            ],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $bulan = (int) ($validated['bulan'] ?? now()->month);
        $tahun = (int) ($validated['tahun'] ?? now()->year);
        $status = $validated['status'] ?? null;
        $search = trim((string) ($validated['search'] ?? ''));

        $awalPeriode = Carbon::create($tahun, $bulan, 1, 0, 0, 0, 'Asia/Jakarta')->startOfDay();
        $jumlahHari = $awalPeriode->daysInMonth;

        $tanggalDefault = $bulan === now()->month && $tahun === now()->year
            ? now()->day
            : 1;

        $tanggal = min(
            max((int) ($validated['tanggal'] ?? $tanggalDefault), 1),
            $jumlahHari
        );

        $tanggalDipilih = Carbon::create(
            $tahun,
            $bulan,
            $tanggal
        )->startOfDay();

        /*
         * Data tabel hanya untuk tanggal terpilih.
         * Status juga difilter berdasarkan tanggal tersebut.
         */
        $query = Pegawai::query()
            ->whereIn('id', $pegawaiIds)
            ->with([
                'jabatan.divisi',
                'absensis' => function ($absensiQuery) use ($tanggalDipilih) {
                    $absensiQuery
                        ->whereDate('tanggal', $tanggalDipilih->toDateString())
                        ->orderByDesc('id');
                },
            ])
            ->when($status, function ($pegawaiQuery) use ($tanggalDipilih, $status) {
                $pegawaiQuery->whereHas(
                    'absensis',
                    function ($absensiQuery) use ($tanggalDipilih, $status) {
                        $absensiQuery
                            ->whereDate('tanggal', $tanggalDipilih->toDateString())
                            ->where('status', $status);
                    }
                );
            })
            ->when($search !== '', function ($pegawaiQuery) use ($search) {
                $pegawaiQuery->where(function ($employeeQuery) use ($search) {
                    $employeeQuery
                        ->where('nama', 'like', '%' . $search . '%')
                        ->orWhere('nip', 'like', '%' . $search . '%')
                        ->orWhereHas('jabatan', function ($jabatanQuery) use ($search) {
                            $jabatanQuery
                                ->where('nama_jabatan', 'like', '%' . $search . '%')
                                ->orWhereHas('divisi', function ($divisiQuery) use ($search) {
                                    $divisiQuery->where(
                                        'nama_divisi',
                                        'like',
                                        '%' . $search . '%'
                                    );
                                });
                        });
                });
            })
            ->orderBy('nama');

        $pegawais = $query->paginate(10)->withQueryString();

        /*
         * Ringkasan bulanan tetap berdasarkan seluruh pegawai
         * yang boleh dilihat oleh atasan.
         */
        $pegawaiRingkasan = Pegawai::query()
            ->whereIn('id', $pegawaiIds)
            ->with([
                'jabatan.jamKerjas',
                'absensis' => function ($absensiQuery) use ($bulan, $tahun) {
                    $absensiQuery
                        ->whereMonth('tanggal', $bulan)
                        ->whereYear('tanggal', $tahun);
                },
            ])
            ->get();

        $ringkasan = [
            'total' => 0,
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpa' => 0,
            'telat' => 0,
            'cuti' => 0,
            'dinas_luar' => 0,
            'setengah_hari' => 0,
            'lembur' => 0,
        ];

        $namaHari = [
            'Minggu',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu',
        ];

        $grafikHarian = [];

        for ($hari = 1; $hari <= $jumlahHari; $hari++) {
            $grafikHarian[$hari] = [
                'day' => $hari,
                'counts' => [
                    'hadir' => 0,
                    'telat' => 0,
                    'setengah_hari' => 0,
                    'lembur' => 0,
                    'alpa' => 0,
                ],
            ];
        }

        $jadwalUmum = MasterJamKerja::whereNull('jabatan_id')->get();
        $waktuStatistik = Carbon::now('Asia/Jakarta');

        $kategoriTanggal = [];
        $shiftService = app(\App\Services\JadwalShiftOperatorService::class);
        $cutiService = app(\App\Services\Cuti\PresensiCutiService::class);
        $akhirBulan = $awalPeriode->copy()->endOfMonth();

        foreach ($pegawaiRingkasan as $pegawai) {
            $jamKerjas = ($pegawai->jabatan?->jamKerjas ?? collect())
                ->concat($jadwalUmum);

            $records = $pegawai->absensis->sortByDesc('id')->groupBy(fn ($a) => $a->tanggal->toDateString());
            foreach ($records as $group) {
                $absensi = $group->first();
                if ($absensi->status_verifikasi !== 'terverifikasi') {
                    continue;
                }

                $ringkasan['total']++;

                $tanggalAbsensi = Carbon::parse(
                    $absensi->tanggal,
                    'Asia/Jakarta'
                )->startOfDay();

                $hariAbsensi = $tanggalAbsensi->day;

                if (in_array($absensi->status, ['alpa', 'tidak_hadir'], true)) {
                    $ringkasan['alpa']++;
                    $grafikHarian[$hariAbsensi]['counts']['alpa']++;
                    $kategoriTanggal[$pegawai->id][$hariAbsensi] = 'alpa';
                    continue;
                }

                if ($absensi->status === 'cuti') {
                    $ringkasan['cuti']++;
                    $ringkasan['hadir']++;
                    $grafikHarian[$hariAbsensi]['counts']['hadir']++;
                    continue;
                }

                if (in_array($absensi->status, ['izin', 'sakit'], true)) {
                    $ringkasan[$absensi->status]++;
                    continue;
                }

                if (! in_array($absensi->status, [
                    'hadir', 'dinas_luar',
                    'shift_1', 'shift_2', 'shift_3',
                ], true)) {
                    continue;
                }

                if ($absensi->status === 'dinas_luar') {
                    $ringkasan['dinas_luar']++;
                }

                $jadwal = MasterJamKerja::pilihUntukPegawai(
                    $jamKerjas,
                    $pegawai,
                    $namaHari[$tanggalAbsensi->dayOfWeek],
                    $absensi->status
                );

                $hasMasuk = filled($absensi->jam_masuk);
                $hasPulang = filled($absensi->jam_pulang);

                $kategori = null;

                if ($absensi->lemburSelesai()) {
                    $kategori = 'lembur';
                } elseif ($hasMasuk && $hasPulang) {
                    $terlambat = false;

                    if ($jadwal) {
                        $batasMasuk = $tanggalAbsensi->copy()
                            ->setTimeFromTimeString($jadwal->jam_masuk)
                            ->addMinutes((int) ($jadwal->toleransi_menit ?? 0));

                        $jamMasuk = $tanggalAbsensi->copy()
                            ->setTimeFromTimeString($absensi->jam_masuk);

                        $terlambat = $jamMasuk->gt($batasMasuk);
                    }

                    $kategori = $terlambat ? 'telat' : 'hadir';
                } elseif ($hasMasuk || $hasPulang) {
                    // Verification finalizes an incomplete attendance record.
                    $kategori = 'setengah_hari';
                } elseif (! $absensi->lemburAktifPada($waktuStatistik)) {
                    $kategori = 'alpa';
                }

                if ($kategori !== null) {
                    $ringkasan[$kategori]++;
                    $grafikHarian[$hariAbsensi]['counts'][$kategori]++;
                    $kategoriTanggal[$pegawai->id][$hariAbsensi] = $kategori;
                }
            }

            if ($pegawai->status !== 'aktif') {
                continue;
            }
            $operator = $pegawai->jenis_pegawai === 'operator';
            $roster = $shiftService->jadwalKalender($pegawai, $awalPeriode, $akhirBulan);
            $holidays = $operator ? [] : HariLibur::daftarUntukPegawai($pegawai);
            $leaveDates = array_fill_keys($cutiService->tanggalDisetujui($pegawai->id,
                $awalPeriode->toDateString(), $akhirBulan->toDateString()), true);
            for ($date = $awalPeriode->copy()->timezone('Asia/Jakarta')->startOfDay();
                $date->lte($akhirBulan) && $date->lte($waktuStatistik); $date->addDay()) {
                $key = $date->toDateString();
                if ($pegawai->tanggal_masuk && $key < $pegawai->tanggal_masuk->toDateString()) {
                    continue;
                }
                $group = $records->get($key, collect());
                if ($group->isNotEmpty() || isset($leaveDates[$key])) {
                    continue;
                }
                [$codes, $off] = $roster->get($key, [[], false]);
                if ($operator ? ($codes === []) : (isset($holidays[$key]) || HariLibur::akhirPekan($date))) {
                    continue;
                }
                $closed = true;
                foreach ($operator ? $codes : ['hadir'] as $code) {
                    $work = MasterJamKerja::pilihUntukPegawai($jamKerjas, $pegawai, $namaHari[$date->dayOfWeek], $code);
                    if (! $work) { $closed = false; break; }
                    $end = $date->copy()->setTimeFromTimeString($work->jam_pulang);
                    if ($work->isOvernight()) { $end->addDay(); }
                    [$open, $close] = $work->rentangAbsenPulang();
                    $opens = $end->copy()->setTimeFromTimeString($open->format('H:i:s'));
                    if ($opens->gt($end->copy()->addHours(12))) { $opens->subDay(); }
                    elseif ($opens->lt($end->copy()->subHours(12))) { $opens->addDay(); }
                    $closing = $opens->copy()->setTimeFromTimeString($close->format('H:i:s'));
                    if ($closing->lt($opens)) { $closing->addDay(); }
                    if ($waktuStatistik->lte($closing)) { $closed = false; break; }
                }
                if ($closed) {
                    $ringkasan['total']++;
                    $ringkasan['alpa']++;
                    $grafikHarian[$date->day]['counts']['alpa']++;
                    $kategoriTanggal[$pegawai->id][$date->day] = 'alpa';
                }
            }
        }

        $akhirPeriode = $awalPeriode->copy()->endOfMonth();
        $hariKerja = 0;

        if ($awalPeriode->lte(now())) {
            if ($akhirPeriode->gt(now())) {
                $akhirPeriode = now()->startOfDay();
            }

            $hariKerja = HariLibur::jumlahHariKerjaReguler($awalPeriode, $akhirPeriode);
        }

        $waktuLembur = Carbon::now('Asia/Jakarta');
        $liburPegawai = [];
        foreach ($pegawais as $pegawai) {
            if (! $pegawai->absensis->first() && HariLibur::untukPegawai($pegawai, $tanggalDipilih->toDateString())) {
                $liburPegawai[$pegawai->id] = true;
            }
        }
        $izinLembur = [];
        if ($request->user()->role === 'atasan' && Schema::hasColumn('absensis', 'lembur_dibuka_timestamp')) {
            foreach ($pegawais as $pegawai) {
                $absensi = $pegawai->absensis->first();
                if ($lembur->jadwalMulai($absensi ?? $lembur->calon($pegawai, $tanggalDipilih), $pegawai, $waktuLembur)) {
                    $izinLembur[$pegawai->id] = true;
                }
            }
        }

        $data = [
            'izinLembur' => $izinLembur,
            'liburPegawai' => $liburPegawai,
            'kategoriTanggal' => $kategoriTanggal,
            'waktuLembur' => $waktuLembur,
            'pegawais' => $pegawais,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'tanggal' => $tanggal,
            'tanggalDipilih' => $tanggalDipilih,
            'jumlahHari' => $jumlahHari,
            'status' => $status,
            'search' => $search,
            'ringkasan' => $ringkasan,
            'grafikHarian' => array_values($grafikHarian),
            'hariKerja' => $hariKerja,
            'jumlahPegawai' => $pegawaiRingkasan->count(),
            'jenisPegawai' => $jenisPegawai,
            'routePrefix' => $teamVisibility->routePrefix($request->user()),
        ];

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'html' => view('atasan.absensi.partials.list', $data)->render(),
                'total' => $pegawais->total(),
                'tanggal' => $tanggal,
                'tanggal_label' => $tanggalDipilih->translatedFormat('l, d F Y'),
            ]);
        }

        return view('atasan.absensi.data-absensi', $data);
    }

    public function aktifkanLembur(
        Request $request,
        Pegawai $pegawai,
        TeamVisibilityService $teamVisibility,
        LemburPresensiService $lembur,
        PegawaiNotificationService $notifications
    ) {
        abort_unless($request->user()->role === 'atasan', 403);
        $atasan = $request->user()->pegawai;
        abort_unless($atasan && $teamVisibility->attendanceEmployeeIds($request->user())->contains($pegawai->id), 403);

        if (! Schema::hasColumn('absensis', 'lembur_dibuka_timestamp')) {
            return back()->with('error', 'Fitur lembur belum siap. Hubungi admin.');
        }

        $date = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d']])['tanggal'];
        $result = DB::transaction(function () use ($pegawai, $date, $atasan, $lembur, $notifications) {
            // Same lock order as employee checkout; no activation after checkout.
            $pegawai = Pegawai::query()->whereKey($pegawai->id)
                ->where('atasan_id', $atasan->id)->lockForUpdate()->firstOrFail();
            $record = $pegawai->absensis()->whereDate('tanggal', $date)->lockForUpdate()->first()
                ?? $lembur->calon($pegawai, Carbon::parse($date, 'Asia/Jakarta'));
            $now = Carbon::now('Asia/Jakarta');
            if ($record->status_verifikasi === 'terverifikasi') {
                return false;
            }
            if ($record->lemburBisaPulangPada($now)) {
                return true;
            }

            $start = $lembur->jadwalMulai($record, $pegawai, $now);
            if (! $start) {
                return false;
            }

            $record->fill([
                'lembur_dibuka_timestamp' => $now->timestamp,
                'lembur_mulai_timestamp' => $start->timestamp,
                'lembur_batas_timestamp' => $start->copy()->addHours(24)->timestamp,
                'lembur_diaktifkan_oleh' => $atasan->id,
            ])->save();

            $notifications->send($pegawai, 'absensi', 'Izin lembur aktif',
                'Atasan telah mengaktifkan absen pulang lembur. Buka halaman presensi saat selesai bekerja.',
                route('pegawai.absensi.index', [], false));

            return true;
        });

        return back()->with($result ? 'success' : 'error', $result
            ? 'Lembur berhasil diaktifkan untuk pegawai.'
            : 'Batalkan verifikasi terlebih dahulu jika sudah terverifikasi. Lembur hanya dapat diaktifkan setelah batas absen pulang ditutup, jika pegawai belum absen pulang dan belum melewati batas 24 jam.');
    }

    public function show(
        Request $request,
        Absensi $absensi,
        TeamVisibilityService $teamVisibility
    ) {
        $dataAbsensi = Absensi::query()
            ->whereKey($absensi->getKey())
            ->whereIn(
                'pegawai_id',
                $teamVisibility->attendanceEmployeeIds($request->user())
            )
            ->with([
                'pegawai.jabatan.divisi',
                'pegawai.jabatan.jamKerjas',
                'diverifikasiOleh',
            ])
            ->firstOrFail();

        $fotoTersedia = $dataAbsensi->foto_path
            && Storage::disk('public')->exists($dataAbsensi->foto_path);

        return view('atasan.absensi.show', [
            'absensi' => $dataAbsensi,
            'fotoTersedia' => $fotoTersedia,
            'routePrefix' => $teamVisibility->routePrefix($request->user()),
            'reviewerLabel' => match ($request->user()->role) {
                'direktur' => 'Direktur',
                'kepala_bagian' => 'Kepala Bagian',
                default => 'Atasan',
            },
        ]);
    }

    public function foto(
        Request $request,
        Absensi $absensi,
        TeamVisibilityService $teamVisibility
    ) {
        $dataAbsensi = Absensi::query()
            ->whereKey($absensi->getKey())
            ->whereIn(
                'pegawai_id',
                $teamVisibility->attendanceEmployeeIds($request->user())
            )
            ->firstOrFail();

        $jenis = $request->query('jenis');
        abort_unless($jenis === null || in_array($jenis, ['masuk', 'pulang'], true), 404);
        $fotoPath = $jenis === null
            ? $dataAbsensi->foto_path
            : ($dataAbsensi->buktiPresensi()[$jenis]['foto_path'] ?? null);

        abort_if(
            ! $fotoPath || ! Storage::disk('public')->exists($fotoPath),
            404,
            'Foto bukti absensi tidak ditemukan.'
        );

        $disk = Storage::disk('public');

        return response()->file(
            $disk->path($fotoPath),
            ['Cache-Control' => 'private, max-age=300']
        );
    }



    public function verifikasi(
        Request $request,
        Absensi $absensi,
        TeamVisibilityService $teamVisibility,
        PegawaiNotificationService $notifications,
        HasilPenilaianService $hasilPenilaianService
    ) {
        $atasan = $request->user()->pegawai;

        abort_if(! $atasan, 403, 'Data pegawai untuk akun Anda tidak ditemukan.');

        $dataAbsensi = Absensi::query()
            ->whereKey($absensi->getKey())
            ->whereIn(
                'pegawai_id',
                $teamVisibility->attendanceEmployeeIds($request->user())
            )
            ->firstOrFail();
        abort_if($dataAbsensi->pegawai_id === $atasan?->id, 403, 'Pegawai tidak boleh memverifikasi absensinya sendiri.');

        $validated = $request->validate([
            'keputusan' => [
                'required',
                'in:terverifikasi,perlu_klarifikasi,batalkan',
            ],
            'catatan_verifikasi' => [
                'nullable',
                'required_if:keputusan,perlu_klarifikasi',
                'string',
                'max:1000',
            ],
        ], [
            'catatan_verifikasi.required_if' =>
            'Catatan wajib diisi jika absensi perlu diklarifikasi.',
            'catatan_verifikasi.max' =>
            'Catatan verifikasi maksimal 1000 karakter.',
        ]);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:hadir,izin,sakit,alpa,tidak_hadir,cuti,dinas_luar,shift_1,shift_2,shift_3'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $reviewerLabel = match ($request->user()->role) {
            'direktur' => 'Direktur',
            'kepala_bagian' => 'Kepala Bagian',
            default => 'Atasan',
        };

        DB::transaction(function () use (
            $dataAbsensi,
            $validated,
            $atasan,
            $request,
            $reviewerLabel,
            $notifications,
            $request
        ) {
            Pegawai::query()->whereKey($dataAbsensi->pegawai_id)->lockForUpdate()->firstOrFail();
            $dataAbsensi = Absensi::query()->whereKey($dataAbsensi->id)->lockForUpdate()->firstOrFail();
            $statusVerifikasiSebelumnya = $dataAbsensi->status_verifikasi;
            if ($validated['keputusan'] === 'batalkan') {
                abort_unless($statusVerifikasiSebelumnya === 'terverifikasi', 409);
                app(\App\Services\Cuti\IzinPresensiKuotaService::class)->sinkronkan($dataAbsensi, false, $request->user()->id);
                $dataAbsensi->forceFill([
                    'status_verifikasi' => null,
                    'catatan_verifikasi' => null,
                    'diverifikasi_oleh' => null,
                    'diverifikasi_pada' => null,
                ])->save();
                $dataAbsensi->loadMissing('pegawai.user');
                $recipient = $dataAbsensi->pegawai->user;
                if ($recipient) $notifications->send($dataAbsensi->pegawai, 'absensi', 'Verifikasi dibatalkan',
                    'Status verifikasi presensi tanggal '.$dataAbsensi->tanggal->format('d/m/Y').' telah dibatalkan.',
                    route(\App\Services\WebPushService::attendanceRoute($recipient).'.show',$dataAbsensi,false));
                return;
            }
            abort_if($statusVerifikasiSebelumnya === 'terverifikasi', 409);
            if ($validated['keputusan'] === 'terverifikasi') {
                app(\App\Services\Cuti\IzinPresensiKuotaService::class)->sinkronkan($dataAbsensi, true, $request->user()->id);
            }

            $dataAbsensi->forceFill([
                'status_verifikasi' => $validated['keputusan'],
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
                'diverifikasi_oleh' => $atasan->getKey(),
                'diverifikasi_pada' => now(),
            ])->save();

            if ($statusVerifikasiSebelumnya === $validated['keputusan']) {
                return;
            }

            $tanggal = $dataAbsensi->tanggal->copy()->locale('id')->translatedFormat('d F Y');
            $jamVerifikasi = $dataAbsensi->diverifikasi_pada->copy()->timezone('Asia/Jakarta')->format('H:i:s');
            $terverifikasi = $validated['keputusan'] === 'terverifikasi';
            $pesan = $terverifikasi
                ? "Absensi tanggal {$tanggal} telah diverifikasi {$reviewerLabel} pukul {$jamVerifikasi} WIB."
                : "Absensi tanggal {$tanggal} perlu klarifikasi dari {$reviewerLabel}. Catatan: {$validated['catatan_verifikasi']}";
            $dataAbsensi->loadMissing('pegawai.user');
            $routeAbsensiPenerima = match ($dataAbsensi->pegawai->user?->role) {
                'atasan' => 'atasan.absensi-saya.show',
                'kepala_bagian' => 'kepala_bagian.absensi-saya.show',
                'direktur' => 'direktur.absensi-saya.show',
                default => 'pegawai.absensi.show',
            };

            $notifications->send(
                $dataAbsensi->pegawai,
                'absensi',
                $terverifikasi ? 'Absensi terverifikasi' : 'Absensi perlu diperbaiki',
                $pesan,
                route($routeAbsensiPenerima, $dataAbsensi, false)
            );

            if ($terverifikasi) {
                app(\App\Services\WebPushService::class)->verified($dataAbsensi);
            }
        });

        $dataAbsensi = Absensi::with('pegawai')->findOrFail($dataAbsensi->id);
        try {
            $sync = $hasilPenilaianService->syncForDate(
                $dataAbsensi->pegawai,
                $dataAbsensi->tanggal->toDateString()
            );
        } catch (\Throwable $e) {
            report($e);
            $sync = ['result' => null, 'issue' => 'Verifikasi tersimpan; sinkronisasi KPI/Tukin perlu diperiksa.'];
        }
        $pesan = $validated['keputusan'] === 'terverifikasi'
            ? 'Data absensi berhasil diverifikasi.'
            : ($validated['keputusan'] === 'batalkan' ? 'Verifikasi berhasil dibatalkan.' : 'Data absensi ditandai perlu klarifikasi.');
        $pesan .= $sync['result']
            ? ' Hasil Tukin diperbarui otomatis.'
            : ' Perhitungan tertunda: ' . $sync['issue'];

        if ($validated['keputusan'] === 'terverifikasi') {
            if (\App\Services\WebPushService::configured()) {
                app(\App\Services\WebPushService::class)->enqueue($request->user(),
                    'review-saved:'.$dataAbsensi->id.':'.$dataAbsensi->diverifikasi_pada?->timestamp,
                    'information',$dataAbsensi->tanggal->toDateString(),'Verifikasi tersimpan',
                    'Verifikasi presensi '.$dataAbsensi->pegawai->nama.' berhasil disimpan.',
                    route($teamVisibility->routePrefix($request->user()).'.absensi.index',[],false),now()->addHour());
            }
            return to_route($teamVisibility->routePrefix($request->user()).'.absensi.index', array_merge(
                ['bulan' => $dataAbsensi->tanggal->month, 'tahun' => $dataAbsensi->tanggal->year, 'tanggal' => $dataAbsensi->tanggal->day],
                array_filter($filters, fn ($value) => filled($value))
            ))->with('success', $pesan);
        }
        return to_route($teamVisibility->routePrefix($request->user()).'.absensi.show', $dataAbsensi)
            ->with('success', $pesan);
    }
}
