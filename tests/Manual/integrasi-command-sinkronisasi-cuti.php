<?php

use App\Models\JenisCuti;
use App\Models\KuotaCuti;
use App\Models\MutasiKuotaCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Services\Cuti\PembatasanCutiService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

putenv('APP_ENV=testing');

$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

if (
    !app()->environment('testing')
    || DB::connection()->getDriverName() !== 'mysql'
    || DB::connection()->getDatabaseName() !== 'sikinerja_testing'
    || DB::selectOne('SELECT DATABASE() AS nama')->nama !== 'sikinerja_testing'
    || DB::transactionLevel() !== 0
) {
    exit("Database pengujian tidak memenuhi persyaratan.\n");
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

function pastikan(bool $kondisi, string $pesan): void
{
    if (!$kondisi) {
        throw new RuntimeException($pesan);
    }
}

function uji(string $nama, callable $callback): void
{
    global $pass, $fail;

    try {
        $callback();

        $pass++;

        echo "[PASS] {$nama}\n";
    } catch (Throwable $e) {
        $fail++;

        echo "[FAIL] {$nama}\n";
        echo '       ' . get_class($e) . "\n";
        echo '       ' . $e->getMessage() . "\n";

        throw $e;
    }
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

function snapshotTabel(string $tabel): array
{
    return DB::table($tabel)
        ->orderBy('id')
        ->get()
        ->map(fn($item) => (array) $item)
        ->all();
}

function snapshotDatabase(): array
{
    $hasil = [];

    foreach (
        [
            'kuota_cuti',
            'mutasi_kuota_cuti',
            'pengajuan_cuti',
            'detail_pengajuan_cuti',
            'persetujuan_cuti',
            'surat_permohonan_cuti',
            'sk_cuti',
            'riwayat_cuti_pegawai',
            'aturan_pembatasan_cuti',
            'jenis_cuti',
            'pegawais',
            'absensis',
        ] as $tabel
    ) {
        $hasil[$tabel] = snapshotTabel($tabel);
    }

    return $hasil;
}

function snapshotRiwayat(): array
{
    $hasil = [];

    foreach (
        [
            'pengajuan_cuti',
            'detail_pengajuan_cuti',
            'persetujuan_cuti',
            'surat_permohonan_cuti',
            'sk_cuti',
            'riwayat_cuti_pegawai',
            'absensis',
        ] as $tabel
    ) {
        $hasil[$tabel] = snapshotTabel($tabel);
    }

    return $hasil;
}

function jalankanCommand(): void
{
    $level = DB::transactionLevel();

    $kode = Artisan::call('cuti:sinkronisasi');

    echo "\n";
    echo Artisan::output();
    echo "\n";

    sama(0, $kode);
    sama($level, DB::transactionLevel());
}

function jumlahKuota(
    int $pegawaiId,
    int $jenisCutiId,
    int $tahun
): int {
    return KuotaCuti::query()
        ->where('pegawai_id', $pegawaiId)
        ->where('jenis_cuti_id', $jenisCutiId)
        ->where('tahun', $tahun)
        ->count();
}

function snapshotMutasi(int $kuotaId): array
{
    return DB::table('mutasi_kuota_cuti')
        ->where('kuota_cuti_id', $kuotaId)
        ->orderBy('id')
        ->get()
        ->map(fn($item) => (array) $item)
        ->all();
}

echo "\n";
echo "PENGUJIAN INTEGRASI COMMAND SINKRONISASI CUTI\n";
echo "========================================\n\n";

echo 'Environment : ' . app()->environment() . "\n";
echo 'Database    : ' . DB::connection()->getDatabaseName() . "\n\n";

$waktuAsli = Carbon::getTestNow();
$waktuImmutableAsli = CarbonImmutable::getTestNow();

$awal = null;

try {
    $awal = snapshotDatabase();

    DB::beginTransaction();

    aturWaktu('2026-12-02 09:00:00');

    $tahun = 2026;

    $pegawai = Pegawai::findOrFail(2);

    $tahunan = JenisCuti::query()
        ->where('nama', 'Cuti Tahunan')
        ->where('is_active', true)
        ->firstOrFail();

    $haji = JenisCuti::query()
        ->where('nama', 'Cuti Haji')
        ->where('is_active', true)
        ->firstOrFail();

    $kuotaTahunan = KuotaCuti::query()
        ->where('pegawai_id', $pegawai->id)
        ->where('jenis_cuti_id', $tahunan->id)
        ->where('tahun', $tahun)
        ->firstOrFail();

    $kuotaHaji = KuotaCuti::query()
        ->where('pegawai_id', $pegawai->id)
        ->where('jenis_cuti_id', $haji->id)
        ->where('tahun', $tahun)
        ->firstOrFail();

    $pengajuanHaji = PengajuanCuti::query()
        ->where('pegawai_id', $pegawai->id)
        ->where('jenis_cuti_id', $haji->id)
        ->where('status', 'approved')
        ->firstOrFail();

    $pembatasan = app(PembatasanCutiService::class);

    echo "Pegawai          : {$pegawai->nama}\n";
    echo "ID kuota tahunan : {$kuotaTahunan->id}\n";
    echo "ID kuota Haji    : {$kuotaHaji->id}\n";
    echo "ID pengajuan Haji: {$pengajuanHaji->id}\n\n";

    uji('Database pengujian terisolasi', function () {
        sama('testing', app()->environment());
        sama('sikinerja_testing', DB::connection()->getDatabaseName());
    });

    uji('Baseline kuota tahunan telah dihanguskan', function () use (
        $kuotaTahunan
    ) {
        sama(12, (int) $kuotaTahunan->kuota_dasar);
        sama(4, (int) $kuotaTahunan->kuota_terpakai);
        sama(0, (int) $kuotaTahunan->kuota_direservasi);
        sama(8, (int) $kuotaTahunan->kuota_hangus);
        sama(0, (int) $kuotaTahunan->sisa_kuota);
        sama(false, (bool) $kuotaTahunan->is_active);
    });

    uji('Baseline kuota Haji telah digunakan', function () use (
        $kuotaHaji
    ) {
        sama(45, (int) $kuotaHaji->kuota_terpakai);
        sama(0, (int) $kuotaHaji->kuota_direservasi);
    });

    uji('Baseline pengajuan Haji telah memiliki SK', function () use (
        $pengajuanHaji
    ) {
        sama('approved', $pengajuanHaji->status);
        sama(true, $pengajuanHaji->skCuti()->exists());
    });

    uji('Pembatasan tahunan masih berlaku', function () use (
        $pembatasan,
        $pegawai,
        $tahunan,
        $tahun
    ) {
        sama(
            true,
            $pembatasan->hakDibatasi(
                $pegawai,
                $tahunan,
                $tahun
            )
        );
    });

    $tahunanAwal = $kuotaTahunan->getAttributes();
    $hajiAwal = $kuotaHaji->getAttributes();

    $mutasiTahunanAwal = snapshotMutasi(
        $kuotaTahunan->id
    );

    $mutasiHajiAwal = snapshotMutasi(
        $kuotaHaji->id
    );

    $riwayatAwal = snapshotRiwayat();

    $jumlahTahunanAwal = jumlahKuota(
        $pegawai->id,
        $tahunan->id,
        $tahun
    );

    $jumlahHajiAwal = jumlahKuota(
        $pegawai->id,
        $haji->id,
        $tahun
    );

    uji('Baseline memiliki satu mutasi penghangusan', function () use (
        $kuotaTahunan
    ) {
        sama(
            1,
            MutasiKuotaCuti::query()
                ->where('kuota_cuti_id', $kuotaTahunan->id)
                ->where(
                    'jenis_mutasi',
                    MutasiKuotaCuti::JENIS_KEDALUWARSA
                )
                ->count()
        );
    });

    uji('Command sinkronisasi pertama berhasil', function () {
        jalankanCommand();
    });

    uji('Kuota tahunan tidak diaktifkan kembali', function () use (
        $kuotaTahunan
    ) {
        sama(false, (bool) $kuotaTahunan->fresh()->is_active);
    });

    uji('Kuota tahunan tidak dibuat ulang', function () use (
        $pegawai,
        $tahunan,
        $tahun,
        $jumlahTahunanAwal
    ) {
        sama(
            $jumlahTahunanAwal,
            jumlahKuota(
                $pegawai->id,
                $tahunan->id,
                $tahun
            )
        );
    });

    uji('Kuota tahunan terpakai tetap 4 hari', function () use (
        $kuotaTahunan
    ) {
        sama(4, (int) $kuotaTahunan->fresh()->kuota_terpakai);
    });

    uji('Kuota tahunan hangus tetap 8 hari', function () use (
        $kuotaTahunan
    ) {
        sama(8, (int) $kuotaTahunan->fresh()->kuota_hangus);
    });

    uji('Sisa kuota tahunan tetap nol', function () use (
        $kuotaTahunan
    ) {
        sama(0, (int) $kuotaTahunan->fresh()->sisa_kuota);
    });

    uji('Seluruh atribut kuota tahunan tidak berubah', function () use (
        $kuotaTahunan,
        $tahunanAwal
    ) {
        sama(
            $tahunanAwal,
            $kuotaTahunan->fresh()->getAttributes()
        );
    });

    uji('Mutasi tahunan tidak berubah atau bertambah', function () use (
        $kuotaTahunan,
        $mutasiTahunanAwal
    ) {
        sama(
            $mutasiTahunanAwal,
            snapshotMutasi($kuotaTahunan->id)
        );
    });

    uji('Kuota Haji tidak dibuat ulang', function () use (
        $pegawai,
        $haji,
        $tahun,
        $jumlahHajiAwal
    ) {
        sama(
            $jumlahHajiAwal,
            jumlahKuota(
                $pegawai->id,
                $haji->id,
                $tahun
            )
        );
    });

    uji('Kuota Haji terpakai tetap 45 hari', function () use (
        $kuotaHaji
    ) {
        sama(45, (int) $kuotaHaji->fresh()->kuota_terpakai);
    });

    uji('Seluruh atribut kuota Haji tidak berubah', function () use (
        $kuotaHaji,
        $hajiAwal
    ) {
        sama(
            $hajiAwal,
            $kuotaHaji->fresh()->getAttributes()
        );
    });

    uji('Mutasi Haji tidak berubah atau bertambah', function () use (
        $kuotaHaji,
        $mutasiHajiAwal
    ) {
        sama(
            $mutasiHajiAwal,
            snapshotMutasi($kuotaHaji->id)
        );
    });

    uji('Riwayat cuti dan presensi tidak berubah', function () use (
        $riwayatAwal
    ) {
        sama($riwayatAwal, snapshotRiwayat());
    });

    $setelahPertama = snapshotDatabase();

    uji('Command sinkronisasi kedua berhasil', function () {
        jalankanCommand();
    });

    uji('Sinkronisasi kedua bersifat idempotent', function () use (
        $setelahPertama
    ) {
        sama($setelahPertama, snapshotDatabase());
    });

    uji('Command sinkronisasi ketiga berhasil', function () {
        jalankanCommand();
    });

    uji('Sinkronisasi ketiga tidak mengubah database', function () use (
        $setelahPertama
    ) {
        sama($setelahPertama, snapshotDatabase());
    });

    uji('Pembatasan tetap berlaku setelah sinkronisasi berulang', function () use (
        $pembatasan,
        $pegawai,
        $tahunan,
        $tahun
    ) {
        sama(
            true,
            $pembatasan->hakDibatasi(
                $pegawai,
                $tahunan,
                $tahun
            )
        );
    });

    uji('Pembatasan tidak berlaku pada tahun berikutnya', function () use (
        $pembatasan,
        $pegawai,
        $tahunan,
        $tahun
    ) {
        sama(
            false,
            $pembatasan->hakDibatasi(
                $pegawai,
                $tahunan,
                $tahun + 1
            )
        );
    });

    aturWaktu('2027-01-02 09:00:00');

    uji('Command sinkronisasi tahun berikutnya berhasil', function () {
        jalankanCommand();
    });

    $kuotaBaru = KuotaCuti::query()
        ->where('pegawai_id', $pegawai->id)
        ->where('jenis_cuti_id', $tahunan->id)
        ->where('tahun', 2027)
        ->firstOrFail();

    uji('Kuota tahunan 2027 berhasil diterbitkan', function () use (
        $kuotaBaru
    ) {
        sama(2027, (int) $kuotaBaru->tahun);
        sama(true, (bool) $kuotaBaru->is_active);
    });

    uji('Kuota tahunan 2027 kembali menjadi 12 hari', function () use (
        $kuotaBaru
    ) {
        sama(12, (int) $kuotaBaru->kuota_dasar);
        sama(0, (int) $kuotaBaru->kuota_akumulasi);
        sama(0, (int) $kuotaBaru->kuota_penyesuaian);
        sama(0, (int) $kuotaBaru->kuota_terpakai);
        sama(0, (int) $kuotaBaru->kuota_direservasi);
        sama(0, (int) $kuotaBaru->kuota_hangus);
        sama(12, (int) $kuotaBaru->sisa_kuota);
    });

    uji('Kuota tahunan 2026 tetap utuh', function () use (
        $kuotaTahunan,
        $tahunanAwal
    ) {
        sama(
            $tahunanAwal,
            $kuotaTahunan->fresh()->getAttributes()
        );
    });

    uji('Mutasi penghangusan 2026 tetap utuh', function () use (
        $kuotaTahunan,
        $mutasiTahunanAwal
    ) {
        sama(
            $mutasiTahunanAwal,
            snapshotMutasi($kuotaTahunan->id)
        );
    });

    uji('Kuota 2027 memiliki satu mutasi pemberian', function () use (
        $kuotaBaru
    ) {
        $mutasi = MutasiKuotaCuti::query()
            ->where('kuota_cuti_id', $kuotaBaru->id)
            ->where(
                'jenis_mutasi',
                MutasiKuotaCuti::JENIS_PEMBERIAN_KUOTA
            )
            ->get();

        sama(1, $mutasi->count());
        sama(12, (int) $mutasi->first()->jumlah_hari);
    });

    uji('Riwayat cuti tetap utuh setelah pergantian tahun', function () use (
        $riwayatAwal
    ) {
        sama($riwayatAwal, snapshotRiwayat());
    });

    $setelahTahunBaru = snapshotDatabase();

    uji('Sinkronisasi ulang tahun 2027 berhasil', function () {
        jalankanCommand();
    });

    uji('Sinkronisasi tahun 2027 bersifat idempotent', function () use (
        $setelahTahunBaru
    ) {
        sama($setelahTahunBaru, snapshotDatabase());
    });

    uji('Kuota tahun 2027 tidak terduplikasi', function () use (
        $pegawai,
        $tahunan
    ) {
        sama(
            1,
            jumlahKuota(
                $pegawai->id,
                $tahunan->id,
                2027
            )
        );
    });

    uji('Transaction level pengujian tetap terjaga', function () {
        sama(1, DB::transactionLevel());
    });
} catch (Throwable $e) {
    if ($fail === 0) {
        $fail++;

        echo "[FAIL] Persiapan pengujian\n";
        echo '       ' . get_class($e) . "\n";
        echo '       ' . $e->getMessage() . "\n";
    }

    echo "\nPengujian dihentikan.\n";
} finally {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    Carbon::setTestNow($waktuAsli);
    CarbonImmutable::setTestNow($waktuImmutableAsli);
}

try {
    if ($awal !== null) {
        uji('Data database kembali seperti semula', function () use (
            $awal
        ) {
            sama($awal, snapshotDatabase());
        });
    }

    uji('Transaction level kembali nol', function () {
        sama(0, DB::transactionLevel());
    });

    uji('Waktu simulasi kembali seperti semula', function () use (
        $waktuAsli,
        $waktuImmutableAsli
    ) {
        sama($waktuAsli, Carbon::getTestNow());
        sama($waktuImmutableAsli, CarbonImmutable::getTestNow());
    });
} catch (Throwable $e) {
}

echo "\n========================================\n";
echo 'Total pengujian : ' . ($pass + $fail) . "\n";
echo "PASS            : {$pass}\n";
echo "FAIL            : {$fail}\n";
echo "========================================\n";

echo "\nDatabase pengujian : sikinerja_testing\n";

exit($fail === 0 ? 0 : 1);