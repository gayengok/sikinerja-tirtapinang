<?php

use App\Models\Absensi;
use App\Models\AturanPembatasanCuti;
use App\Models\JenisCuti;
use App\Models\KuotaCuti;
use App\Models\MutasiKuotaCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\SkCuti;
use App\Services\Cuti\FileSuratPermohonanCutiService;
use App\Services\Cuti\PengajuanCutiService;
use App\Services\Cuti\PersetujuanCutiService;
use App\Services\Cuti\SkCutiService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require __DIR__ . '/../../vendor/autoload.php';

putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';

$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (
    !app()->environment('testing')
    || DB::connection()->getDriverName() !== 'mysql'
    || DB::connection()->getDatabaseName() !== 'sikinerja_testing'
    || DB::selectOne('SELECT DATABASE() AS nama')->nama !== 'sikinerja_testing'
    || DB::transactionLevel() !== 0
) {
    fwrite(STDERR, "Lingkungan pengujian tidak aman.\n");
    exit(1);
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

function pastikan(
    bool $kondisi,
    string $pesan = 'Kondisi tidak terpenuhi.'
): void {
    if (!$kondisi) {
        throw new RuntimeException($pesan);
    }
}

function uji(string $nama, callable $aksi): void
{
    global $pass, $fail;

    try {
        $aksi();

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

function saldo(KuotaCuti $kuota): array
{
    $kuota->refresh();

    return [
        'dasar' => (int) $kuota->kuota_dasar,
        'akumulasi' => (int) $kuota->kuota_akumulasi,
        'penyesuaian' => (int) $kuota->kuota_penyesuaian,
        'terpakai' => (int) $kuota->kuota_terpakai,
        'reservasi' => (int) $kuota->kuota_direservasi,
        'hangus' => (int) $kuota->kuota_hangus,
        'sisa' => (int) $kuota->sisa_kuota,
        'aktif' => (bool) $kuota->is_active,
    ];
}

function tanggalPending(PengajuanCuti $pengajuan): array
{
    return $pengajuan->detailPending()
        ->orderBy('tanggal')
        ->get()
        ->map(fn($detail) => $detail->tanggal->toDateString())
        ->all();
}

function approverUserId(PengajuanCuti $pengajuan): int
{
    $pengajuan->refresh();

    pastikan(
        $pengajuan->current_approver_id !== null,
        'Pengajuan tidak memiliki approver aktif.'
    );

    return (int) Pegawai::findOrFail(
        $pengajuan->current_approver_id
    )->user_id;
}

function prosesPersetujuan(
    PengajuanCuti $pengajuan,
    string $statusAwal,
    string $statusAkhir
): PengajuanCuti {
    $pengajuan->refresh();

    sama($statusAwal, $pengajuan->status);

    app(PersetujuanCutiService::class)->proses(
        approverUserId($pengajuan),
        $pengajuan->id,
        tanggalPending($pengajuan)
    );

    $pengajuan->refresh();

    sama($statusAkhir, $pengajuan->status);

    return $pengajuan;
}

function bacaPdf(PengajuanCuti $pengajuan): string
{
    $surat = $pengajuan->suratPermohonanFinal()
        ->firstOrFail();

    $pdf = app(
        FileSuratPermohonanCutiService::class
    )->bacaSurat($surat);

    pastikan(str_starts_with($pdf, '%PDF-'));

    sama(
        'application/pdf',
        (new finfo(FILEINFO_MIME_TYPE))->buffer($pdf)
    );

    return $pdf;
}

function finalisasi(
    PengajuanCuti $pengajuan,
    string $nomorSk
): PengajuanCuti {
    $pengajuan->refresh();

    sama('pending_direktur', $pengajuan->status);

    $pdf = bacaPdf($pengajuan);

    $hasil = app(SkCutiService::class)->finalisasi(
        approverUserId($pengajuan),
        $pengajuan->id,
        tanggalPending($pengajuan),
        $nomorSk,
        now()->toDateString(),
        UploadedFile::fake()->createWithContent(
            'sk-pengujian.pdf',
            $pdf
        )
    );

    return $hasil->refresh();
}

function snapshotPengajuan(
    PengajuanCuti $pengajuan
): array {
    $pengajuan->refresh();

    return [
        'pengajuan' => $pengajuan->getRawOriginal(),
        'details' => $pengajuan->details()
            ->orderBy('id')
            ->get()
            ->map(fn($item) => $item->getRawOriginal())
            ->all(),
        'persetujuan' => $pengajuan->persetujuans()
            ->orderBy('id')
            ->get()
            ->map(fn($item) => $item->getRawOriginal())
            ->all(),
        'sk' => $pengajuan->skCuti()
            ->firstOrFail()
            ->getRawOriginal(),
    ];
}

function tampilkanSaldo(
    string $judul,
    KuotaCuti $kuota
): void {
    $data = saldo($kuota);

    echo "\n{$judul}\n";
    echo "----------------------------------------\n";
    echo "Kuota dasar       : {$data['dasar']}\n";
    echo "Kuota akumulasi   : {$data['akumulasi']}\n";
    echo "Kuota penyesuaian : {$data['penyesuaian']}\n";
    echo "Kuota terpakai    : {$data['terpakai']}\n";
    echo "Kuota reservasi   : {$data['reservasi']}\n";
    echo "Kuota hangus      : {$data['hangus']}\n";
    echo "Sisa kuota        : {$data['sisa']}\n";
    echo 'Status            : '
        . ($data['aktif'] ? 'Aktif' : 'Nonaktif')
        . "\n\n";
}

function buatPngTandaTanganUji(int $geser = 0): string
{
    $gambar = imagecreatetruecolor(600, 250);

    pastikan($gambar !== false);

    imagealphablending($gambar, false);
    imagesavealpha($gambar, true);

    imagefill(
        $gambar,
        0,
        0,
        imagecolorallocatealpha(
            $gambar,
            255,
            255,
            255,
            127
        )
    );

    $hitam = imagecolorallocate(
        $gambar,
        0,
        0,
        0
    );

    imagesetthickness($gambar, 5);

    imageline(
        $gambar,
        50,
        180,
        150,
        50 + $geser,
        $hitam
    );

    imageline(
        $gambar,
        150,
        50 + $geser,
        250,
        180,
        $hitam
    );

    imageline(
        $gambar,
        100,
        200,
        500,
        200,
        $hitam
    );

    ob_start();

    try {
        pastikan(imagepng($gambar));

        return ob_get_contents();
    } finally {
        ob_end_clean();
        imagedestroy($gambar);
    }
}

function siapkanTandaTanganUji(int $userId): void
{
    sama(0, DB::transactionLevel());

    $service = app(
        \App\Services\Cuti\TandaTanganPenggunaService::class
    );

    $service->validasiPengguna($userId);

    $tandaTangan = $service->cariAktif($userId);

    if ($tandaTangan === null) {
        $png = buatPngTandaTanganUji($userId * 5);

        $url = 'data:image/png;base64,'
            . base64_encode($png);

        $tandaTangan = $service->simpanDariCanvas(
            $userId,
            $url
        );

        echo "       Tanda tangan uji dibuat: user {$userId}\n";
    } else {
        echo "       Tanda tangan tersedia: user {$userId}\n";
    }

    sama(
        $userId,
        (int) $tandaTangan->user_id
    );

    sama(
        true,
        (bool) $tandaTangan->is_active
    );

    sama(
        (int) $tandaTangan->id,
        (int) $service->wajibAktif($userId)->id
    );

    pastikan(
        $service->verifikasiIntegritas(
            $userId,
            $tandaTangan->id
        )
    );

    pastikan(
        Storage::disk('local')->exists(
            $tandaTangan->file_path
        )
    );

    sama(0, DB::transactionLevel());
}

function snapshotDatabase(): array
{
    $hasil = [];

    foreach (
        [
            'jenis_cuti',
            'aturan_pembatasan_cuti',
            'tanda_tangan_pengguna',
            'kuota_cuti',
            'mutasi_kuota_cuti',
            'pengajuan_cuti',
            'detail_pengajuan_cuti',
            'persetujuan_cuti',
            'surat_permohonan_cuti',
            'sk_cuti',
            'riwayat_cuti_pegawai',
            'absensis',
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

function setujuiSampaiDirektur(
    PengajuanCuti $pengajuan,
    KuotaCuti $kuota,
    array $saldoAwal
): PengajuanCuti {
    $tahapan = 0;

    while (in_array(
        $pengajuan->refresh()->status,
        ['pending_atasan', 'pending_kepala_bagian'],
        true
    )) {
        pastikan(
            $tahapan < 2,
            'Jumlah tahapan persetujuan tidak valid.'
        );

        app(PersetujuanCutiService::class)->proses(
            approverUserId($pengajuan),
            $pengajuan->id,
            tanggalPending($pengajuan)
        );

        sama($saldoAwal, saldo($kuota));

        $tahapan++;
    }

    sama(
        'pending_direktur',
        $pengajuan->refresh()->status
    );

    return $pengajuan;
}

function ambilKuotaPengajuan(
    PengajuanCuti $pengajuan
): KuotaCuti {
    $ids = $pengajuan->details()
        ->whereNotNull('kuota_cuti_id')
        ->reorder()
        ->distinct()
        ->pluck('kuota_cuti_id');

    sama(1, $ids->count());

    return KuotaCuti::findOrFail(
        $ids->first()
    );
}

function validasiPresensi(
    PengajuanCuti $pengajuan,
    int $jumlah
): void {
    $tanggal = $pengajuan->detailDisetujui()
        ->get()
        ->map(
            fn($detail) =>
            $detail->tanggal->toDateString()
        )
        ->all();

    sama($jumlah, count($tanggal));

    sama(
        $jumlah,
        Absensi::query()
            ->where(
                'pegawai_id',
                $pengajuan->pegawai_id
            )
            ->whereIn('tanggal', $tanggal)
            ->where('status', 'cuti')
            ->where('sumber', 'cuti')
            ->count()
    );
}

function validasiSk(
    PengajuanCuti $pengajuan
): void {
    $sk = $pengajuan->skCuti()
        ->firstOrFail();

    $service = app(SkCutiService::class);

    pastikan(
        $service->verifikasiIntegritas($sk)
    );

    pastikan(
        str_starts_with(
            $service->bacaSk($sk),
            '%PDF-'
        )
    );
}

function jalankanSinkronisasi(): void
{
    $level = DB::transactionLevel();

    $kode = \Illuminate\Support\Facades\Artisan::call(
        'cuti:sinkronisasi'
    );

    echo "\n";
    echo \Illuminate\Support\Facades\Artisan::output();
    echo "\n";

    sama(0, $kode);
    sama($level, DB::transactionLevel());
}

function snapshotMutasiKuota(KuotaCuti $kuota): array
{
    return MutasiKuotaCuti::query()
        ->where('kuota_cuti_id', $kuota->id)
        ->orderBy('id')
        ->get()
        ->map(fn($item) => $item->getRawOriginal())
        ->all();
}

function snapshotFilePengujian(): array
{
    $disk = Storage::disk('local');
    $hasil = [];

    foreach ($disk->allFiles() as $path) {
        $hasil[$path] = hash('sha256', $disk->get($path));
    }

    ksort($hasil);

    return $hasil;
}


function cekSaldo(KuotaCuti $kuota, int $dasar, int $pakai, int $reservasi, int $hangus, bool $aktif = true): void
{
    sama([
        'dasar' => $dasar,
        'akumulasi' => 0,
        'penyesuaian' => 0,
        'terpakai' => $pakai,
        'reservasi' => $reservasi,
        'hangus' => $hangus,
        'sisa' => $dasar - $pakai - $reservasi - $hangus,
        'aktif' => $aktif,
    ], saldo($kuota));
}

function waktuUji(string $tanggal): void
{
    $waktu = CarbonImmutable::parse($tanggal . ' 09:00:00', 'Asia/Jakarta');
    Carbon::setTestNow($waktu);
    CarbonImmutable::setTestNow($waktu);
}

function kuotaTahun(Pegawai $pegawai, JenisCuti $jenis, int $tahun): KuotaCuti
{
    return KuotaCuti::query()->where('pegawai_id', $pegawai->id)
        ->where('jenis_cuti_id', $jenis->id)->where('tahun', $tahun)
        ->where('kode_periode', (string) $tahun)->sole();
}

$storageAsli = config('filesystems.disks.local');
$waktuAsli = Carbon::getTestNow();
$waktuImmutableAsli = CarbonImmutable::getTestNow();
$root = storage_path('framework/testing/reset-ibadah-' . Str::uuid());
$sumberStorage = storage_path('framework/testing/frekuensi-ibadah-3aa40877-6f1c-4864-a0de-111339aea1c9');
$referensi = 'UJI-RESET-' . Str::upper(Str::random(10));

try {
    uji('Baseline bersih dan backup tersedia', function () {
        foreach (['pengajuan_cuti', 'kuota_cuti', 'mutasi_kuota_cuti'] as $tabel) {
            sama(0, DB::table($tabel)->count());
        }
        $backup = base_path('sikinerja-testing-pasca-frekuensi.sql');
        pastikan(is_file($backup) && filesize($backup) > 0);
        sama(1, DB::table('template_surat_cuti')->where('is_active', true)->count());
    });

    uji('Storage terisolasi', function () use ($root, $sumberStorage, $storageAsli) {
        pastikan(is_dir($sumberStorage), 'Storage tanda tangan pengujian sebelumnya tidak ditemukan.');
        File::ensureDirectoryExists($root);
        pastikan(File::copyDirectory($sumberStorage, $root));
        config(['filesystems.disks.local' => array_replace($storageAsli, ['root' => $root])]);
        Storage::forgetDisk('local');
    });

    waktuUji('2026-11-02');
    $skenario = [
        'CH-PDAM' => [2, 45, 'tahunan', '2026-11-16', '2027-02-01'],
        'CU-PDAM' => [3, 15, 'tahunan', '2026-11-16', '2027-02-01'],
        'CIL-PDAM' => [1, 45, 'per_kejadian', '2026-11-16', '2027-02-01'],
    ];
    $jenis = [];
    foreach ($skenario as $kode => [$pegawaiId, $hari, $periode]) {
        $j = JenisCuti::where('kode', $kode)->sole();
        uji("Konfigurasi {$kode}", function () use ($j, $hari, $periode) {
            sama($hari, (int) $j->kuota_hari);
            sama($periode, $j->periode_kuota);
            sama(false, (bool) $j->bisa_akumulasi);
            sama('hari_kalender', $j->metode_hitung_hari);
            sama(null, $j->kebijakan['maksimal_frekuensi'] ?? null);
        });
        DB::table('kategori_cuti')->where('id', $j->kategori_cuti_id)->update(['is_active' => true]);
        $j->update(['is_active' => true]);
        $jenis[$kode] = $j->refresh();
    }
    foreach ([2, 3, 7, 12] as $userId) {
        uji("Tanda tangan user {$userId}", fn() => siapkanTandaTanganUji($userId));
    }
    $service = app(PengajuanCutiService::class);
    $riwayat = app(\App\Services\Cuti\RiwayatCutiService::class);
    $lama = [];
    $historis = [];
    foreach ([2026, 2027] as $tahun) {
        waktuUji($tahun === 2026 ? '2026-11-02' : '2027-01-04');
        uji("Sinkronisasi {$tahun}", fn() => jalankanSinkronisasi());
        foreach ($skenario as $kode => [$pegawaiId, $hari, $periode, $awal2026, $awal2027]) {
            $pegawai = Pegawai::findOrFail($pegawaiId);
            $j = $jenis[$kode];
            $awal = $tahun === 2026 ? $awal2026 : $awal2027;
            $akhir = CarbonImmutable::parse($awal, 'Asia/Jakarta')->addDays($hari - 1)->toDateString();
            $kuota = null;
            if ($periode === 'tahunan') {
                $kuota = kuotaTahun($pegawai, $j, $tahun);
                uji("{$kode} {$tahun}: kuota baru tanpa akumulasi", fn() => cekSaldo($kuota, $hari, 0, 0, 0));
                if ($tahun === 2027) {
                    uji("{$kode}: kuota 2026 ditutup", fn() => cekSaldo($lama[$kode], $hari, $hari, 0, 0, false));
                    pastikan($kuota->id !== $lama[$kode]->id);
                }
            }
            uji("{$kode} {$tahun}: frekuensi diizinkan", function () use ($riwayat, $pegawai, $j, $awal, $tahun) {
                sama($tahun === 2026 ? 0 : 1, $riwayat->hitungRiwayat($pegawai, $j));
                $riwayat->validasiFrekuensi($pegawai, $j, CarbonImmutable::parse($awal, 'Asia/Jakarta'));
            });
            $pengajuan = null;
            uji("{$kode} {$tahun}: draft", function () use ($service, $pegawai, $j, $awal, $akhir, $referensi, $hari, &$pengajuan) {
                $pengajuan = $service->buatDraft($pegawai->user_id, $j->id, $awal, $akhir, $referensi . ' ' . $j->kode);
                sama('draft', $pengajuan->status);
                sama($hari, $pengajuan->details()->where('dihitung_kuota', true)->count());
                sama(0, $pengajuan->details()->whereNotNull('kuota_cuti_id')->count());
            });
            uji("{$kode} {$tahun}: submit dan reservasi", function () use ($service, $pegawai, $pengajuan, $hari, &$kuota) {
                $service->ajukanDraft($pegawai->user_id, $pengajuan->id);
                $terhubung = ambilKuotaPengajuan($pengajuan);
                if ($kuota !== null) {
                    sama($kuota->id, $terhubung->id);
                }
                $kuota = $terhubung;
                cekSaldo($kuota, $hari, 0, $hari, 0);
                bacaPdf($pengajuan);
            });
            if ($periode === 'per_kejadian' && $tahun === 2027) {
                uji('Ibadah kedua memiliki kuota kejadian berbeda', function () use ($kuota, $lama, $kode) {
                    pastikan($kuota->id !== $lama[$kode]->id);
                    pastikan($kuota->kode_periode !== $lama[$kode]->kode_periode);
                });
            }
            uji("{$kode} {$tahun}: persetujuan dan SK", function () use (&$pengajuan, $kuota, $referensi, $kode, $tahun, $hari) {
                $pengajuan = setujuiSampaiDirektur($pengajuan, $kuota, saldo($kuota));
                $pengajuan = finalisasi($pengajuan, $referensi . '/' . $kode . '/' . $tahun);
                sama('approved', $pengajuan->status);
                cekSaldo($kuota, $hari, $hari, 0, 0);
                validasiSk($pengajuan);
                validasiPresensi($pengajuan, $hari);
            });
            uji("{$kode} {$tahun}: riwayat tercatat", fn() => sama($tahun === 2026 ? 1 : 2, $riwayat->hitungRiwayat($pegawai, $j)));
            if ($tahun === 2026) {
                $lama[$kode] = $kuota;
                $historis[$kode] = [$pengajuan, snapshotPengajuan($pengajuan)];
            }
        }
    }
    foreach ($historis as $kode => [$pengajuan, $snapshot]) {
        uji("{$kode}: pengajuan 2026 tetap utuh", function () use ($pengajuan, $snapshot) {
            sama($snapshot, snapshotPengajuan($pengajuan));
            validasiSk($pengajuan);
        });
    }
    $db = snapshotDatabase();
    $file = snapshotFilePengujian();
    for ($i = 1; $i <= 2; $i++) {
        uji("Sinkronisasi ulang {$i} idempotent", function () use ($db, $file) {
            jalankanSinkronisasi();
            sama($db, snapshotDatabase());
            sama($file, snapshotFilePengujian());
        });
    }
} catch (Throwable $e) {
    if ($fail === 0) {
        $fail++;
        echo '[FAIL] ' . $e->getMessage() . "\n";
    }
    if ($e instanceof \Illuminate\Validation\ValidationException) {
        echo json_encode($e->errors(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    }
} finally {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
    Carbon::setTestNow($waktuAsli);
    CarbonImmutable::setTestNow($waktuImmutableAsli);
    config(['filesystems.disks.local' => $storageAsli]);
    Storage::forgetDisk('local');
}
echo "\nPASS: {$pass} | FAIL: {$fail}\n";
echo "Storage pengujian: {$root}\n";
exit($fail === 0 ? 0 : 1);