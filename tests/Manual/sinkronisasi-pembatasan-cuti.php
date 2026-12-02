<?php

use App\Models\AturanPembatasanCuti;
use App\Models\JenisCuti;
use App\Models\KuotaCuti;
use App\Models\MutasiKuotaCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Services\Cuti\PembatasanCutiService;
use App\Services\Cuti\PenghangusanHakCutiService;
use App\Services\Cuti\KuotaCutiService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

if (!app()->environment('local', 'testing')) {
    exit("Pengujian hanya diperbolehkan pada environment local atau testing.\n");
}

if (DB::transactionLevel() !== 0) {
    exit("Transaction level awal harus nol.\n");
}

$pass = 0;
$fail = 0;

function sama(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            'Expected: ' . var_export($expected, true)
                . ' | Actual: ' . var_export($actual, true)
        );
    }
}

function ditolak(callable $callback, string $pesan): void
{
    try {
        $callback();
    } catch (LogicException $e) {
        sama(true, str_contains($e->getMessage(), $pesan));
        return;
    }

    throw new RuntimeException(
        'LogicException tidak terjadi.'
    );
}

function uji(string $nama, callable $callback): void
{
    global $pass, $fail;

    $level = DB::transactionLevel();

    $waktuCarbon = Carbon::getTestNow();
    $waktuImmutable = CarbonImmutable::getTestNow();

    DB::beginTransaction();

    try {
        $callback();

        $pass++;

        echo "[PASS] {$nama}\n";
    } catch (Throwable $e) {
        $fail++;

        echo "[FAIL] {$nama}\n";
        echo '       ' . get_class($e) . "\n";
        echo '       ' . $e->getMessage() . "\n";
    } finally {
        while (DB::transactionLevel() > $level) {
            DB::rollBack();
        }

        Carbon::setTestNow($waktuCarbon);
        CarbonImmutable::setTestNow($waktuImmutable);
    }
}

function keadaanDatabase(): array
{
    $hasil = [];

    foreach (
        [
            'kuota_cuti',
            'mutasi_kuota_cuti',
            'pengajuan_cuti',
            'detail_pengajuan_cuti',
            'aturan_pembatasan_cuti',
            'riwayat_cuti_pegawai',
            'jenis_cuti',
            'pegawais',
        ] as $tabel
    ) {
        $hasil[$tabel] = DB::table($tabel)
            ->orderBy('id')
            ->get()
            ->map(fn($item) => (array) $item)
            ->all();
    }

    return $hasil;
}

function aturWaktu(string $tanggal): void
{
    $waktu = CarbonImmutable::parse(
        $tanggal,
        'Asia/Jakarta'
    );

    Carbon::setTestNow($waktu);
    CarbonImmutable::setTestNow($waktu);
}

echo "\n";
echo "PENGUJIAN SINKRONISASI PEMBATASAN CUTI\n";
echo "========================================\n\n";

$awal = null;

try {
    $awal = keadaanDatabase();

    $tahunan = JenisCuti::query()
        ->where('kode', 'CT-PDAM')
        ->firstOrFail();

    $haji = JenisCuti::query()
        ->where('kode', 'CH-PDAM')
        ->firstOrFail();

    $aturan = AturanPembatasanCuti::query()
        ->where('jenis_cuti_pemicu_id', $haji->id)
        ->where('jenis_cuti_target_id', $tahunan->id)
        ->where('periode', 'tahun_berjalan')
        ->where('tindakan', 'hilangkan_hak')
        ->where('is_active', true)
        ->firstOrFail();

    $master = User::query()
        ->where('role', 'master')
        ->firstOrFail();

    $tahun = (int) now('Asia/Jakarta')->year;

    $kuotas = KuotaCuti::query()
        ->where('jenis_cuti_id', $tahunan->id)
        ->where('tahun', $tahun)
        ->where('is_active', true)
        ->where('kuota_dasar', 12)
        ->where('kuota_akumulasi', 0)
        ->where('kuota_penyesuaian', 0)
        ->where('kuota_terpakai', 0)
        ->where('kuota_direservasi', 0)
        ->where('kuota_hangus', 0)
        ->whereNull('dihapus_manual_pada')
        ->whereNotIn(
            'pegawai_id',
            PengajuanCuti::query()
                ->select('pegawai_id')
                ->whereNotIn('status', [
                    'draft',
                    'rejected',
                    'cancelled',
                ])
        )
        ->whereNotIn(
            'pegawai_id',
            DB::table('riwayat_cuti_pegawai')
                ->select('pegawai_id')
        )
        ->whereNotIn(
            'pegawai_id',
            KuotaCuti::query()
                ->select('pegawai_id')
                ->where('jenis_cuti_id', $tahunan->id)
                ->where('tahun', '>', $tahun)
        )
        ->orderBy('id')
        ->get()
        ->unique('pegawai_id')
        ->values();

    if ($kuotas->count() < 2) {
        throw new RuntimeException(
            'Diperlukan minimal dua pegawai dengan kuota tahunan bersih.'
        );
    }

    $kuota = $kuotas[0];

    $kuotaLain = $kuotas[1];

    $pegawai = Pegawai::findOrFail(
        $kuota->pegawai_id
    );

    $pegawaiLain = Pegawai::findOrFail(
        $kuotaLain->pegawai_id
    );

    $service = app(KuotaCutiService::class);

    $pembatasan = app(
        PembatasanCutiService::class
    );

    $penghangusan = app(
        PenghangusanHakCutiService::class
    );

    $tanggal = CarbonImmutable::create(
        $tahun,
        12,
        20,
        0,
        0,
        0,
        'Asia/Jakarta'
    );

    echo "Pegawai pengujian : {$pegawai->nama}\n";
    echo "Pegawai pembanding: {$pegawaiLain->nama}\n";
    echo "ID kuota tahunan  : {$kuota->id}\n";
    echo "Tahun pengujian   : {$tahun}\n";
    echo "Aturan pembatasan : {$aturan->id}\n\n";

    $buatPengajuan = function (
        string $status = 'approved'
    ) use (
        $pegawai,
        $haji,
        $tanggal
    ): PengajuanCuti {
        $statusDetail = match ($status) {
            'approved' => 'approved',
            'rejected' => 'rejected',
            'cancelled' => 'cancelled',
            default => 'pending',
        };

        $item = new PengajuanCuti();

        $item->forceFill([
            'pegawai_id' => $pegawai->id,
            'jenis_cuti_id' => $haji->id,
            'role_pemohon' => 'pegawai',
            'tanggal_mulai' => $tanggal->toDateString(),
            'tanggal_selesai' => $tanggal->toDateString(),
            'jumlah_hari_diajukan' => 1,
            'jumlah_hari_disetujui' =>
            $status === 'approved' ? 1 : 0,
            'alasan' => 'Pengujian sinkronisasi pembatasan cuti',
            'status' => $status,
            'kebijakan_snapshot' => [],
            'pemohon_snapshot' => [],
        ]);

        $item->saveOrFail();

        $item->details()->create([
            'tanggal' => $tanggal->toDateString(),
            'is_hari_kerja' => true,
            'dihitung_kuota' => true,
            'status' => $statusDetail,
        ]);

        return $item->fresh();
    };

    $hanguskan = function () use (
        $buatPengajuan,
        $penghangusan,
        $tanggal,
        $master,
        $kuota
    ): PengajuanCuti {
        $pengajuan = $buatPengajuan();

        $penghangusan->proses(
            $pengajuan,
            [$tanggal->toDateString()],
            $master->id
        );

        sama(
            0,
            (int) $kuota->fresh()->sisa_kuota
        );

        sama(
            false,
            (bool) $kuota->fresh()->is_active
        );

        return $pengajuan;
    };

    $jumlahKuota = function (
        int $pegawaiId,
        int $periode
    ) use ($tahunan): int {
        return KuotaCuti::query()
            ->where('pegawai_id', $pegawaiId)
            ->where('jenis_cuti_id', $tahunan->id)
            ->where('tahun', $periode)
            ->count();
    };

    $jumlahMutasi = function () use ($kuota): int {
        return MutasiKuotaCuti::query()
            ->where('kuota_cuti_id', $kuota->id)
            ->count();
    };

    $terbitkan = function (
        ?int $periode = null,
        ?int $pegawaiId = null
    ) use (
        $service,
        $pegawai,
        $tahunan,
        $tahun,
        $master
    ): KuotaCuti {
        return $service->berikanKuotaTahunan(
            $pegawaiId ?? $pegawai->id,
            $tahunan->id,
            $periode ?? $tahun,
            $master->id
        );
    };

    uji('Kuota tahunan normal dapat diperoleh kembali', function () use (
        $terbitkan,
        $kuota
    ) {
        $hasil = $terbitkan();

        sama($kuota->id, $hasil->id);
        sama(12, (int) $hasil->sisa_kuota);
        sama(true, (bool) $hasil->is_active);
    });

    uji('Penerbitan ulang kuota normal tidak menggandakan data', function () use (
        $terbitkan,
        $jumlahKuota,
        $jumlahMutasi,
        $pegawai,
        $tahun
    ) {
        $jumlahAwal = $jumlahKuota(
            $pegawai->id,
            $tahun
        );

        $mutasiAwal = $jumlahMutasi();

        $terbitkan();
        $terbitkan();

        sama(
            $jumlahAwal,
            $jumlahKuota($pegawai->id, $tahun)
        );

        sama($mutasiAwal, $jumlahMutasi());
    });

    uji('Draft Haji tidak menghalangi pemberian kuota tahunan', function () use (
        $buatPengajuan,
        $terbitkan,
        $kuota
    ) {
        $buatPengajuan('draft');

        $hasil = $terbitkan();

        sama($kuota->id, $hasil->id);
        sama(12, (int) $hasil->sisa_kuota);
    });

    uji('Haji pending menghalangi pemberian kuota tahunan', function () use (
        $buatPengajuan,
        $terbitkan,
        $kuota
    ) {
        $buatPengajuan('pending_atasan');

        $sebelum = $kuota->fresh()->snapshotSaldo();

        ditolak(
            fn() => $terbitkan(),
            'Hak cuti tahunan dibatasi'
        );

        sama(
            $sebelum,
            $kuota->fresh()->snapshotSaldo()
        );
    });

    uji('Haji ditolak tidak menghalangi pemberian kuota tahunan', function () use (
        $buatPengajuan,
        $terbitkan
    ) {
        $buatPengajuan('rejected');

        sama(
            12,
            (int) $terbitkan()->sisa_kuota
        );
    });

    uji('Haji dibatalkan tidak menghalangi pemberian kuota tahunan', function () use (
        $buatPengajuan,
        $terbitkan
    ) {
        $buatPengajuan('cancelled');

        sama(
            12,
            (int) $terbitkan()->sisa_kuota
        );
    });

    uji('Kuota yang dihanguskan memiliki saldo nol', function () use (
        $hanguskan,
        $kuota
    ) {
        $hanguskan();

        $hasil = $kuota->fresh();

        sama(12, (int) $hasil->kuota_dasar);
        sama(12, (int) $hasil->kuota_hangus);
        sama(0, (int) $hasil->sisa_kuota);
        sama(false, (bool) $hasil->is_active);
    });

    uji('Penerbitan ulang kuota yang dihanguskan ditolak', function () use (
        $hanguskan,
        $terbitkan
    ) {
        $hanguskan();

        ditolak(
            fn() => $terbitkan(),
            'Hak cuti tahunan dibatasi'
        );
    });

    uji('Percobaan penerbitan ulang tidak mengubah saldo', function () use (
        $hanguskan,
        $terbitkan,
        $kuota
    ) {
        $hanguskan();

        $sebelum = $kuota->fresh()->snapshotSaldo();

        ditolak(
            fn() => $terbitkan(),
            'Hak cuti tahunan dibatasi'
        );

        sama(
            $sebelum,
            $kuota->fresh()->snapshotSaldo()
        );
    });

    uji('Percobaan penerbitan ulang tidak membuat kuota baru', function () use (
        $hanguskan,
        $terbitkan,
        $jumlahKuota,
        $pegawai,
        $tahun
    ) {
        $hanguskan();

        $sebelum = $jumlahKuota(
            $pegawai->id,
            $tahun
        );

        ditolak(
            fn() => $terbitkan(),
            'Hak cuti tahunan dibatasi'
        );

        sama(
            $sebelum,
            $jumlahKuota($pegawai->id, $tahun)
        );
    });

    uji('Percobaan penerbitan ulang tidak menambah mutasi', function () use (
        $hanguskan,
        $terbitkan,
        $jumlahMutasi
    ) {
        $hanguskan();

        $sebelum = $jumlahMutasi();

        ditolak(
            fn() => $terbitkan(),
            'Hak cuti tahunan dibatasi'
        );

        sama($sebelum, $jumlahMutasi());
    });

    uji('Penambahan kuota setelah penghangusan ditolak', function () use (
        $hanguskan,
        $service,
        $kuota,
        $master
    ) {
        $hanguskan();

        ditolak(
            fn() => $service->penambahanKuota(
                $kuota->id,
                3,
                'Pengujian penambahan setelah penghangusan',
                (string) Str::uuid(),
                $master->id
            ),
            'Periode kuota tidak aktif'
        );
    });

    uji('Penambahan yang ditolak tidak mengubah saldo dan mutasi', function () use (
        $hanguskan,
        $service,
        $kuota,
        $master,
        $jumlahMutasi
    ) {
        $hanguskan();

        $saldoAwal = $kuota->fresh()->snapshotSaldo();

        $mutasiAwal = $jumlahMutasi();

        ditolak(
            fn() => $service->penambahanKuota(
                $kuota->id,
                5,
                'Pengujian perlindungan saldo',
                (string) Str::uuid(),
                $master->id
            ),
            'Periode kuota tidak aktif'
        );

        sama(
            $saldoAwal,
            $kuota->fresh()->snapshotSaldo()
        );

        sama($mutasiAwal, $jumlahMutasi());
    });

    uji('Penghangusan tidak memengaruhi saldo pegawai lain', function () use (
        $hanguskan,
        $kuotaLain
    ) {
        $sebelum = $kuotaLain->fresh()->snapshotSaldo();

        $hanguskan();

        sama(
            $sebelum,
            $kuotaLain->fresh()->snapshotSaldo()
        );
    });

    uji('Pegawai lain tetap dapat memperoleh kuota tahunan', function () use (
        $hanguskan,
        $terbitkan,
        $pegawaiLain,
        $kuotaLain,
        $tahun
    ) {
        $hanguskan();

        $hasil = $terbitkan(
            $tahun,
            $pegawaiLain->id
        );

        sama($kuotaLain->id, $hasil->id);
        sama(12, (int) $hasil->sisa_kuota);
        sama(true, (bool) $hasil->is_active);
    });

    uji('Pembatasan final tidak berlaku pada pegawai lain', function () use (
        $hanguskan,
        $pembatasan,
        $pegawaiLain,
        $tahunan,
        $tahun
    ) {
        $hanguskan();

        sama(
            false,
            $pembatasan->hakDibatasi(
                $pegawaiLain,
                $tahunan,
                $tahun,
                false
            )
        );
    });

    uji('Pembatasan final tetap berlaku pada tahun penghangusan', function () use (
        $hanguskan,
        $pembatasan,
        $pegawai,
        $tahunan,
        $tahun
    ) {
        $hanguskan();

        sama(
            true,
            $pembatasan->hakDibatasi(
                $pegawai,
                $tahunan,
                $tahun,
                false
            )
        );
    });

    uji('Pembatasan tidak berlaku pada tahun berikutnya', function () use (
        $hanguskan,
        $pembatasan,
        $pegawai,
        $tahunan,
        $tahun
    ) {
        $hanguskan();

        sama(
            false,
            $pembatasan->hakDibatasi(
                $pegawai,
                $tahunan,
                $tahun + 1,
                false
            )
        );
    });

    uji('Kuota tahun berikutnya dapat diterbitkan', function () use (
        $hanguskan,
        $terbitkan,
        $tahun
    ) {
        $hanguskan();

        aturWaktu(
            ($tahun + 1) . '-01-02 08:00:00'
        );

        $hasil = $terbitkan($tahun + 1);

        sama(
            $tahun + 1,
            (int) $hasil->tahun
        );

        sama(
            true,
            (bool) $hasil->is_active
        );
    });

    uji('Kuota tahun berikutnya kembali menjadi 12 hari', function () use (
        $hanguskan,
        $terbitkan,
        $tahun
    ) {
        $hanguskan();

        aturWaktu(
            ($tahun + 1) . '-01-02 08:00:00'
        );

        $hasil = $terbitkan($tahun + 1);

        sama(12, (int) $hasil->kuota_dasar);
        sama(0, (int) $hasil->kuota_akumulasi);
        sama(0, (int) $hasil->kuota_terpakai);
        sama(0, (int) $hasil->kuota_direservasi);
        sama(0, (int) $hasil->kuota_hangus);
        sama(12, (int) $hasil->sisa_kuota);
    });

    uji('Penerbitan tahun berikutnya tidak mengubah kuota lama', function () use (
        $hanguskan,
        $terbitkan,
        $kuota,
        $tahun
    ) {
        $hanguskan();

        $sebelum = $kuota->fresh()->getAttributes();

        aturWaktu(
            ($tahun + 1) . '-01-02 08:00:00'
        );

        $terbitkan($tahun + 1);

        sama(
            $sebelum,
            $kuota->fresh()->getAttributes()
        );
    });

    uji('Penerbitan ulang tahun berikutnya tidak menggandakan kuota', function () use (
        $hanguskan,
        $terbitkan,
        $jumlahKuota,
        $pegawai,
        $tahun
    ) {
        $hanguskan();

        aturWaktu(
            ($tahun + 1) . '-01-02 08:00:00'
        );

        $pertama = $terbitkan($tahun + 1);

        $kedua = $terbitkan($tahun + 1);

        sama($pertama->id, $kedua->id);

        sama(
            1,
            $jumlahKuota(
                $pegawai->id,
                $tahun + 1
            )
        );
    });

    uji('Penerbitan tahun berikutnya memiliki mutasi pemberian kuota', function () use (
        $hanguskan,
        $terbitkan,
        $tahun
    ) {
        $hanguskan();

        aturWaktu(
            ($tahun + 1) . '-01-02 08:00:00'
        );

        $hasil = $terbitkan($tahun + 1);

        $mutasi = MutasiKuotaCuti::query()
            ->where('kuota_cuti_id', $hasil->id)
            ->where(
                'jenis_mutasi',
                MutasiKuotaCuti::JENIS_PEMBERIAN_KUOTA
            )
            ->get();

        sama(1, $mutasi->count());

        sama(
            12,
            (int) $mutasi->first()->jumlah_hari
        );
    });

    uji('Kuota lama tetap dibatasi setelah memasuki tahun baru', function () use (
        $hanguskan,
        $terbitkan,
        $tahun
    ) {
        $hanguskan();

        aturWaktu(
            ($tahun + 1) . '-01-02 08:00:00'
        );

        $terbitkan($tahun + 1);

        ditolak(
            fn() => $terbitkan($tahun),
            'Hak cuti tahunan dibatasi'
        );
    });
} catch (Throwable $e) {
    $fail++;

    echo "[FAIL] Persiapan pengujian\n";
    echo '       ' . get_class($e) . "\n";
    echo '       ' . $e->getMessage() . "\n";
} finally {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    Carbon::setTestNow();
    CarbonImmutable::setTestNow();
}

if ($awal !== null) {
    uji('Data database kembali seperti semula', function () use (
        $awal
    ) {
        sama($awal, keadaanDatabase());
    });
}

if (DB::transactionLevel() === 0) {
    $pass++;

    echo "[PASS] Transaction level kembali nol\n";
} else {
    $fail++;

    echo "[FAIL] Transaction level tidak nol\n";
}

if (
    Carbon::getTestNow() === null
    && CarbonImmutable::getTestNow() === null
) {
    $pass++;

    echo "[PASS] Waktu simulasi kembali normal\n";
} else {
    $fail++;

    echo "[FAIL] Waktu simulasi belum kembali normal\n";
}

echo "\n";
echo "========================================\n";
echo 'Total pengujian : ' . ($pass + $fail) . "\n";
echo "PASS            : {$pass}\n";
echo "FAIL            : {$fail}\n";
echo "========================================\n";

exit($fail === 0 ? 0 : 1);