<?php

use App\Http\Controllers\Atasan\AbsensiAtasanController;
use App\Http\Controllers\Atasan\ApprovalLaporanController;
use App\Http\Controllers\Atasan\DashboardAtasanController;
use App\Http\Controllers\Atasan\HasilPenilaianController;
use App\Http\Controllers\Atasan\JadwalShiftController;
use App\Http\Controllers\Atasan\PegawaiAtasanController;
use App\Http\Controllers\Atasan\PenilaianKpiController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\KepalaBagian\DashboardKepalaBagianController;
use App\Http\Controllers\KepalaBagian\PegawaiTimController;
use App\Http\Controllers\KepalaBagian\PenilaianAtasanController;
use App\Http\Controllers\KepalaBagian\RekapDataController;
use App\Http\Controllers\Direktur\DashboardDirekturController;
use App\Http\Controllers\Direktur\PenilaianKepalaBagianController;
use App\Http\Controllers\Master\DashboardController;
use App\Http\Controllers\Master\DivisiController;
use App\Http\Controllers\Master\JabatanController;
use App\Http\Controllers\Master\JamKerjaController;
use App\Http\Controllers\Master\JenisPotonganController;
use App\Http\Controllers\Master\MasterKpiController;
use App\Http\Controllers\Master\PegawaiController;
use App\Http\Controllers\Master\PeriodePenilaianController;
use App\Http\Controllers\Master\RekapAbsensiController;
use App\Http\Controllers\Master\TemplateLaporanController;
use App\Http\Controllers\Pegawai\AbsensiController;
use App\Http\Controllers\Pegawai\CutiController;
use App\Http\Controllers\Pegawai\DashboardPegawaiController;
use App\Http\Controllers\Pegawai\JadwalShiftSayaController;
use App\Http\Controllers\Pegawai\LaporanHarianController;
use App\Http\Controllers\Pegawai\PegawaiNotificationController;
use App\Http\Controllers\Pegawai\ProfileController;
use App\Http\Controllers\Pegawai\RiwayatPenilaianController;
use Illuminate\Support\Facades\Route;















Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

Route::middleware('auth')->group(function () {
    Route::get('/foto-profil/{kind}/{id}', \App\Http\Controllers\ProfileImageController::class)
        ->whereIn('kind', ['pegawai', 'akun'])->whereNumber('id')->middleware('signed:relative')->name('profile.image');

    Route::prefix('web-push')->name('web-push.')->middleware('throttle:30,1,web-push')->group(function () {
        Route::post('/weather-location', [\App\Http\Controllers\WeatherLocationController::class, 'store'])->name('weather-location')->middleware('throttle:12,1');
        Route::post('/status', [\App\Http\Controllers\WebPushController::class, 'status'])->name('status');
        Route::post('/subscribe', [\App\Http\Controllers\WebPushController::class, 'subscribe'])->name('subscribe');
        Route::patch('/preference', [\App\Http\Controllers\WebPushController::class, 'preference'])->name('preference');
        Route::delete('/unsubscribe', [\App\Http\Controllers\WebPushController::class, 'unsubscribe'])->name('unsubscribe');
        Route::post('/test', [\App\Http\Controllers\WebPushController::class, 'test'])->name('test')->middleware('throttle:3,1,web-push-test');;
    });

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});


Route::middleware(['auth', 'role:master'])
    ->prefix('master')
    ->name('master.')
    ->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('report/rk-absensi', [RekapAbsensiController::class, 'index'])->name('report.rk-absensi');
        Route::get('report/rk-absensi/pdf', [RekapAbsensiController::class, 'downloadPdf'])->name('report.rk-absensi.pdf');
        Route::get('report/rk-absensi/excel', [RekapAbsensiController::class, 'downloadExcel'])->name('report.rk-absensi.excel');
        Route::resource('divisi', DivisiController::class);
        Route::resource('jabatan', JabatanController::class);
        Route::resource('pegawai', PegawaiController::class);
        Route::resource('periode-penilaian', PeriodePenilaianController::class)->parameters(['periode-penilaian' => 'periodePenilaian']);
        Route::resource('master-kpi', MasterKpiController::class)->parameters(['master-kpi' => 'masterKpi']);
        Route::resource('template-laporan', TemplateLaporanController::class)->parameters(['template-laporan' => 'templateLaporan']);
        Route::get('hari-libur/template', [\App\Http\Controllers\Master\HariLiburController::class, 'template'])->name('hari-libur.template');
        Route::post('hari-libur/import', [\App\Http\Controllers\Master\HariLiburController::class, 'import'])->name('hari-libur.import');
        Route::resource('hari-libur', \App\Http\Controllers\Master\HariLiburController::class)
            ->only(['index', 'store', 'update', 'destroy'])->parameters(['hari-libur' => 'hariLibur']);
        Route::resource('jam-kerja', JamKerjaController::class)->parameters(['jam-kerja' => 'jamKerja']);
        Route::resource('jenis-potongan', JenisPotonganController::class)->parameters(['jenis-potongan' => 'jenisPotongan']);
    });

Route::middleware(['auth', 'role:atasan', 'module.maintenance'])
    ->prefix('atasan')
    ->name('atasan.')
    ->group(function () {
        Route::get('dashboard', [DashboardAtasanController::class, 'index'])->name('dashboard');
        Route::get('riwayat-penilaian', [RiwayatPenilaianController::class, 'index'])->name('riwayat-penilaian.index');
        Route::get('riwayat-penilaian/{hasilPenilaian}', [RiwayatPenilaianController::class, 'show'])->name('riwayat-penilaian.show');
        Route::prefix('jadwal-shift')->name('jadwal-shift.')->group(function () {
            Route::get('/', [JadwalShiftController::class, 'index'])->name('index');
            Route::post('/', [JadwalShiftController::class, 'store'])->name('store');
            Route::post('/salin-bulan-lalu', [JadwalShiftController::class, 'copyPrevious'])->name('copy-previous');
            Route::get('/cetak/pdf', [JadwalShiftController::class, 'downloadPdf'])->name('pdf');
            Route::get('/ekspor/excel', [JadwalShiftController::class, 'downloadExcel'])->name('excel');
            Route::put('/{jadwalOperator}', [JadwalShiftController::class, 'saveDraft'])->name('save-draft');
            Route::delete('/{jadwalOperator}', [JadwalShiftController::class, 'destroy'])->name('destroy');
            Route::put('/{jadwalOperator}/tanggal', [JadwalShiftController::class, 'updateCell'])->name('cell');
            Route::post('/{jadwalOperator}/terbitkan', [JadwalShiftController::class, 'publish'])->name('publish');
            Route::post('/{jadwalOperator}/pergantian', [JadwalShiftController::class, 'storeReplacement'])->name('replacement.store');
        });

        Route::prefix('laporan-harian')->name('laporan-harian.')->group(function () {
            Route::get('/', [LaporanHarianController::class, 'index'])->name('index');
            Route::get('/create', [LaporanHarianController::class, 'create'])->name('create');
            Route::post('/', [LaporanHarianController::class, 'store'])->name('store');
            Route::get('/{laporanHarian}/image', [LaporanHarianController::class, 'image'])->name('image');
            Route::get('/{laporanHarian}', [LaporanHarianController::class, 'show'])->name('show');
            Route::get('/{laporanHarian}/edit', [LaporanHarianController::class, 'edit'])->name('edit');
            Route::put('/{laporanHarian}', [LaporanHarianController::class, 'update'])->name('update');
            Route::delete('/{laporanHarian}', [LaporanHarianController::class, 'destroy'])->name('destroy');
            Route::post('/{laporanHarian}/ajukan', [LaporanHarianController::class, 'ajukan'])->name('ajukan');
        });

        Route::get('pegawai', [PegawaiAtasanController::class, 'index'])->name('pegawai.index');
        Route::get('pegawai/{pegawai}', [PegawaiAtasanController::class, 'show'])->name('pegawai.show');

        Route::get('absensi', [AbsensiAtasanController::class, 'index'])->name('absensi.index');
        Route::get('absensi/{absensi}/foto', [AbsensiAtasanController::class, 'foto'])->name('absensi.foto');
        Route::post('absensi/{absensi}/verifikasi', [AbsensiAtasanController::class, 'verifikasi'])->name('absensi.verifikasi');
        Route::post('absensi/pegawai/{pegawai}/lembur', [AbsensiAtasanController::class, 'aktifkanLembur'])->name('absensi.lembur');
        Route::get('absensi/{absensi}', [AbsensiAtasanController::class, 'show'])->name('absensi.show');

        Route::prefix('absensi-saya')->name('absensi-saya.')->group(function () {
            Route::get('/', [AbsensiController::class, 'index'])->name('index');
            Route::post('/', [AbsensiController::class, 'store'])->name('store');
            Route::get('/kalender-kerja', [AbsensiController::class, 'kalender'])->name('kalender-kerja');
            Route::get('/{absensi}', [AbsensiController::class, 'show'])->name('show');
        });

        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::get('/', [ApprovalLaporanController::class, 'index'])->name('index');
            Route::get('/{laporanHarian}/image', [ApprovalLaporanController::class, 'image'])->name('image');
            Route::get('/{laporanHarian}', [ApprovalLaporanController::class, 'show'])->name('show');
            Route::post('/{laporanHarian}/approve', [ApprovalLaporanController::class, 'approve'])->name('approve');
            Route::post('/{laporanHarian}/reject', [ApprovalLaporanController::class, 'reject'])->name('reject');
        });

        Route::prefix('penilaian-kpi')->name('penilaian-kpi.')->group(function () {
            Route::get('/', [PenilaianKpiController::class, 'index'])->name('index');
            Route::get('/{pegawai}', [PenilaianKpiController::class, 'show'])->name('show');
            Route::get('/{pegawai}/edit', [PenilaianKpiController::class, 'edit'])->name('edit');
            Route::get('/{pegawai}/nilai', [PenilaianKpiController::class, 'create'])->name('create');
            Route::post('/{pegawai}', [PenilaianKpiController::class, 'store'])->name('store');
            Route::put('/{pegawai}', [PenilaianKpiController::class, 'update'])->name('update');
        });

        Route::prefix('hasil-penilaian')->name('hasil-penilaian.')->group(function () {
            Route::get('/', [HasilPenilaianController::class, 'index'])->name('index');
            Route::get('/{pegawai}', [HasilPenilaianController::class, 'show'])->name('show');
        });
    });

Route::middleware(['auth', 'role:kepala_bagian', 'module.maintenance'])
    ->prefix('kepala-bagian')
    ->name('kepala_bagian.')
    ->group(function () {
        Route::get('dashboard', [DashboardKepalaBagianController::class, 'index'])->name('dashboard');
        Route::get('riwayat-penilaian', [RiwayatPenilaianController::class, 'index'])->name('riwayat-penilaian.index');
        Route::get('riwayat-penilaian/{hasilPenilaian}', [RiwayatPenilaianController::class, 'show'])->name('riwayat-penilaian.show');
        Route::get('pegawai', [PegawaiTimController::class, 'index'])->name('pegawai.index');
        Route::get('absensi', [AbsensiAtasanController::class, 'index'])->name('absensi.index');
        Route::get('rekap-data/pdf', [RekapDataController::class, 'downloadPdf'])->name('rekap-data.pdf');
        Route::get('rekap-data', [RekapDataController::class, 'index'])->name('rekap-data.index');
        Route::get('absensi/{absensi}/foto', [AbsensiAtasanController::class, 'foto'])->name('absensi.foto');
        Route::post('absensi/{absensi}/verifikasi', [AbsensiAtasanController::class, 'verifikasi'])->name('absensi.verifikasi');
        Route::get('absensi/{absensi}', [AbsensiAtasanController::class, 'show'])->name('absensi.show');

        Route::prefix('laporan-harian')->name('laporan-harian.')->group(function () {
            Route::get('/create', [LaporanHarianController::class, 'create'])->name('create');
            Route::post('/', [LaporanHarianController::class, 'store'])->name('store');
            Route::get('/{laporanHarian}/image', [LaporanHarianController::class, 'image'])->name('image');
            Route::get('/{laporanHarian}', [LaporanHarianController::class, 'show'])->name('show');
            Route::get('/{laporanHarian}/edit', [LaporanHarianController::class, 'edit'])->name('edit');
            Route::put('/{laporanHarian}', [LaporanHarianController::class, 'update'])->name('update');
            Route::delete('/{laporanHarian}', [LaporanHarianController::class, 'destroy'])->name('destroy');
            Route::post('/{laporanHarian}/ajukan', [LaporanHarianController::class, 'ajukan'])->name('ajukan');
        });

        Route::prefix('absensi-saya')->name('absensi-saya.')->group(function () {
            Route::get('/', [AbsensiController::class, 'index'])->name('index');
            Route::post('/', [AbsensiController::class, 'store'])->name('store');
            Route::get('/kalender-kerja', [AbsensiController::class, 'kalender'])->name('kalender-kerja');
            Route::get('/{absensi}', [AbsensiController::class, 'show'])->name('show');
        });

        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::get('/', [ApprovalLaporanController::class, 'index'])->name('index');
            Route::get('/{laporanHarian}/image', [ApprovalLaporanController::class, 'image'])->name('image');
            Route::get('/{laporanHarian}', [ApprovalLaporanController::class, 'show'])->name('show');
            Route::post('/{laporanHarian}/approve', [ApprovalLaporanController::class, 'approve'])->name('approve');
            Route::post('/{laporanHarian}/reject', [ApprovalLaporanController::class, 'reject'])->name('reject');
        });

        Route::prefix('penilaian-atasan')->name('penilaian-atasan.')->group(function () {
            Route::get('/', [PenilaianAtasanController::class, 'index'])->name('index');
            Route::get('/{pegawai}', [PenilaianAtasanController::class, 'show'])->name('show');
            Route::get('/{pegawai}/nilai', [PenilaianAtasanController::class, 'create'])->name('create');
            Route::post('/{pegawai}', [PenilaianAtasanController::class, 'store'])->name('store');
        });
    });

Route::middleware(['auth', 'role:direktur'])
    ->prefix('direktur')
    ->name('direktur.')
    ->group(function () {
        Route::get('dashboard', [DashboardDirekturController::class, 'index'])->name('dashboard');
        Route::get('riwayat-penilaian', [RiwayatPenilaianController::class, 'index'])->name('riwayat-penilaian.index');
        Route::get('riwayat-penilaian/{hasilPenilaian}', [RiwayatPenilaianController::class, 'show'])->name('riwayat-penilaian.show');
        Route::prefix('laporan-harian')->name('laporan-harian.')->group(function () {
            Route::get('/create', [LaporanHarianController::class, 'create'])->name('create');
            Route::post('/', [LaporanHarianController::class, 'store'])->name('store');
            Route::get('/{laporanHarian}/image', [LaporanHarianController::class, 'image'])->name('image');
            Route::get('/{laporanHarian}', [LaporanHarianController::class, 'show'])->name('show');
            Route::get('/{laporanHarian}/edit', [LaporanHarianController::class, 'edit'])->name('edit');
            Route::put('/{laporanHarian}', [LaporanHarianController::class, 'update'])->name('update');
            Route::delete('/{laporanHarian}', [LaporanHarianController::class, 'destroy'])->name('destroy');
            Route::post('/{laporanHarian}/ajukan', [LaporanHarianController::class, 'ajukan'])->name('ajukan');
        });
        Route::prefix('absensi-saya')->name('absensi-saya.')->group(function () {
            Route::get('/', [AbsensiController::class, 'index'])->name('index');
            Route::post('/', [AbsensiController::class, 'store'])->name('store');
            Route::get('/kalender-kerja', [AbsensiController::class, 'kalender'])->name('kalender-kerja');
            Route::get('/{absensi}', [AbsensiController::class, 'show'])->name('show');
        });
        Route::get('absensi', [AbsensiAtasanController::class, 'index'])->name('absensi.index');
        Route::get('absensi/{absensi}/foto', [AbsensiAtasanController::class, 'foto'])->name('absensi.foto');
        Route::post('absensi/{absensi}/verifikasi', [AbsensiAtasanController::class, 'verifikasi'])->name('absensi.verifikasi');
        Route::get('absensi/{absensi}', [AbsensiAtasanController::class, 'show'])->name('absensi.show');
        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::get('/', [ApprovalLaporanController::class, 'index'])->name('index');
            Route::get('/{laporanHarian}/image', [ApprovalLaporanController::class, 'image'])->name('image');
            Route::get('/{laporanHarian}', [ApprovalLaporanController::class, 'show'])->name('show');
            Route::post('/{laporanHarian}/approve', [ApprovalLaporanController::class, 'approve'])->name('approve');
            Route::post('/{laporanHarian}/reject', [ApprovalLaporanController::class, 'reject'])->name('reject');
        });
        Route::get('rekap-data/pdf', [RekapDataController::class, 'downloadPdf'])->name('rekap-data.pdf');
        Route::get('rekap-data', [RekapDataController::class, 'index'])->name('rekap-data.index');

        Route::prefix('penilaian-kepala-bagian')->name('penilaian-kepala-bagian.')->group(function () {
            Route::get('/', [PenilaianKepalaBagianController::class, 'index'])->name('index');
            Route::get('/{pegawai}/pdf', [PenilaianKepalaBagianController::class, 'downloadPdf'])->name('pdf');
            Route::get('/{pegawai}', [PenilaianKepalaBagianController::class, 'show'])->name('show');
            Route::get('/{pegawai}/nilai', [PenilaianKepalaBagianController::class, 'create'])->name('create');
            Route::post('/{pegawai}', [PenilaianKepalaBagianController::class, 'store'])->name('store');
            Route::get('/{pegawai}/edit', [PenilaianKepalaBagianController::class, 'edit'])->name('edit');
        });
    });

Route::middleware(['auth', 'role:pegawai', 'module.maintenance'])
    ->prefix('pegawai')
    ->name('pegawai.')
    ->group(function () {

        Route::get('dashboard', [DashboardPegawaiController::class, 'index'])
            ->name('dashboard');
        Route::get('riwayat-penilaian', [RiwayatPenilaianController::class, 'index'])
            ->name('riwayat-penilaian.index');
        Route::get('riwayat-penilaian/{hasilPenilaian}', [RiwayatPenilaianController::class, 'show'])
            ->name('riwayat-penilaian.show');

        Route::get('jadwal-shift-saya', [JadwalShiftSayaController::class, 'index'])
            ->name('jadwal-shift-saya.index');

        Route::get('notifikasi/{notification}', [PegawaiNotificationController::class, 'open'])
            ->name('notifikasi.open');



        Route::prefix('laporan-harian')
            ->name('laporan-harian.')
            ->group(function () {

                Route::get('/create', [LaporanHarianController::class, 'create'])
                    ->name('create');

                Route::post('/', [LaporanHarianController::class, 'store'])
                    ->name('store');

                Route::get('/{laporanHarian}/image', [LaporanHarianController::class, 'image'])
                    ->name('image');

                Route::get('/{laporanHarian}', [LaporanHarianController::class, 'show'])
                    ->name('show');

                Route::get('/{laporanHarian}/edit', [LaporanHarianController::class, 'edit'])
                    ->name('edit');

                Route::put('/{laporanHarian}', [LaporanHarianController::class, 'update'])
                    ->name('update');

                Route::delete('/{laporanHarian}', [LaporanHarianController::class, 'destroy'])
                    ->name('destroy');

                Route::post('/{laporanHarian}/ajukan', [LaporanHarianController::class, 'ajukan'])
                    ->name('ajukan');
            });

        Route::prefix('absensi')
            ->name('absensi.')
            ->group(function () {

                Route::get('/', [AbsensiController::class, 'index'])
                    ->name('index');

                Route::post('/', [AbsensiController::class, 'store'])
                    ->name('store');

                Route::get('/kalender-kerja', [AbsensiController::class, 'kalender'])
                    ->name('kalender-kerja');

                Route::get('/{absensi}', [AbsensiController::class, 'show'])
                    ->name('show');
            });

        Route::prefix('profile')
            ->name('profile.')
            ->group(function () {

                Route::get('/', [ProfileController::class, 'index'])
                    ->name('index');
                Route::put('/', [ProfileController::class, 'update'])
                    ->name('update');
                Route::put('/foto', [ProfileController::class, 'updateFoto'])
                    ->name('foto');
            });
    });



Route::middleware('auth')->group(function () {
    Route::get('/profil-akun', [\App\Http\Controllers\ProfileAkunController::class, 'index'])
        ->name('profile.index');

    Route::put('/profil-akun', [\App\Http\Controllers\ProfileAkunController::class, 'update'])
        ->name('profile.update');

    Route::post('/profil-akun/foto', [\App\Http\Controllers\ProfileAkunController::class, 'updatePhoto'])
        ->name('profile.photo.update');
});

Route::get('/verifikasi/cuti/{token}', [\App\Http\Controllers\VerifikasiCutiController::class, 'show'])
    ->where('token', '[a-f0-9]{64}')
    ->middleware('throttle:30,1')
    ->name('verifikasi.cuti');

Route::middleware(['auth', 'role:master'])
    ->prefix('master')
    ->name('master.')
    ->group(function () {
        Route::resource('kategori-cuti', \App\Http\Controllers\Master\KategoriCutiController::class)->parameters(['kategori-cuti' => 'kategoriCuti'])->except(['show', 'create', 'edit']);

        Route::resource(
            'jenis-cuti',
            \App\Http\Controllers\Master\JenisCutiController::class
        )->parameters([
            'jenis-cuti' => 'jenisCuti',
        ])->except(['show']);

        Route::patch(
            'jenis-cuti/{jenisCuti}/status',
            [\App\Http\Controllers\Master\JenisCutiController::class, 'status']
        )->name('jenis-cuti.status');

        Route::get(
            'kuota-cuti',
            [\App\Http\Controllers\Master\KuotaCutiController::class, 'index']
        )->name('kuota-cuti.index');

        Route::post(
            'kuota-cuti',
            [\App\Http\Controllers\Master\KuotaCutiController::class, 'store']
        )->name('kuota-cuti.store');

        Route::delete('kuota-cuti/{kuotaCuti}', [\App\Http\Controllers\Master\KuotaCutiController::class, 'destroy'])->name('kuota-cuti.destroy');

        Route::post('kuota-cuti/manual', [\App\Http\Controllers\Master\KuotaCutiController::class, 'manual'])->name('kuota-cuti.manual');

        Route::post(
            'kuota-cuti/{kuotaCuti}/penyesuaian',
            [\App\Http\Controllers\Master\KuotaCutiController::class, 'penyesuaian']
        )->name('kuota-cuti.penyesuaian');

        Route::patch(
            'kuota-cuti/{kuotaCuti}/tutup',
            [\App\Http\Controllers\Master\KuotaCutiController::class, 'tutup']
        )->name('kuota-cuti.tutup');
        Route::resource('riwayat-cuti', \App\Http\Controllers\Master\RiwayatCutiPegawaiController::class)->parameters(['riwayat-cuti' => 'riwayatCuti'])->only(['index', 'store', 'update', 'destroy']);
        Route::resource('template-surat-cuti', \App\Http\Controllers\Master\TemplateSuratCutiController::class)->parameters(['template-surat-cuti' => 'templateSuratCuti'])->except(['show']);
        Route::post('template-surat-cuti/{templateSuratCuti}/versi', [\App\Http\Controllers\Master\TemplateSuratCutiController::class, 'versi'])->name('template-surat-cuti.versi');
        Route::patch('template-surat-cuti/{templateSuratCuti}/status', [\App\Http\Controllers\Master\TemplateSuratCutiController::class, 'status'])->name('template-surat-cuti.status');
        Route::resource('pembatasan-cuti', \App\Http\Controllers\Master\AturanPembatasanCutiController::class)->parameters(['pembatasan-cuti' => 'pembatasanCuti'])->only(['index', 'store', 'update', 'destroy']);
    });


Route::middleware(['auth'])->prefix('tanda-tangan')->name('tanda-tangan.')->group(function () {
    Route::get('/', [\App\Http\Controllers\TandaTanganController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\TandaTanganController::class, 'store'])->name('store');
    Route::patch('/{id}/status', [\App\Http\Controllers\TandaTanganController::class, 'status'])->whereNumber('id')->name('status');
    Route::get('/{id}/gambar', [\App\Http\Controllers\TandaTanganController::class, 'gambar'])->whereNumber('id')->name('gambar');
});

foreach (['pegawai', 'atasan', 'kepala_bagian'] as $role) {
    Route::middleware(['auth', 'role:' . $role])->prefix($role . '/cuti')->name($role . '.cuti.')->controller(\App\Http\Controllers\Pegawai\CutiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}/edit', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
        Route::delete('/{id}', 'destroy')->name('destroy');
        Route::post('/{id}/ajukan', 'ajukan')->name('ajukan');
        Route::post('/{id}/batal', 'batal')->name('batal');
        Route::post('/{id}/konfirmasi', 'konfirmasi')->whereNumber('id')->name('konfirmasi');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::get('/{id}/surat', 'surat')->whereNumber('id')->name('surat');
        Route::get('/{id}/sk', 'sk')->whereNumber('id')->name('sk');
        Route::get('/{id}/lampiran', 'lampiran')->whereNumber('id')->name('lampiran');
    });
}

foreach (['atasan', 'kepala_bagian', 'direktur'] as $role) {
    Route::middleware(['auth', 'role:' . $role])->prefix(str_replace('_', '-', $role) . '/persetujuan-cuti')->name($role . '.persetujuan-cuti.')->controller(\App\Http\Controllers\PersetujuanCutiController::class)->group(function () use ($role) {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::post('/{id}', 'proses')->whereNumber('id')->name('proses');
        if ($role === 'direktur') {
            Route::post('/{id}/terbitkan-sk', 'terbitkanSk')->whereNumber('id')->name('terbitkan-sk');
        }
        Route::get('/{id}/surat', 'surat')->whereNumber('id')->name('surat');
        Route::get('/{id}/sk', 'sk')->whereNumber('id')->name('sk');
        Route::get('/{id}/lampiran', 'lampiran')->whereNumber('id')->name('lampiran');
    });
}
