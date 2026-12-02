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

$storageAsli = config('filesystems.disks.local');

$root = storage_path(
    'framework/testing/pembatasan-cuti-' . Str::uuid()
);

$waktuAsli = Carbon::getTestNow();
$waktuImmutableAsli = CarbonImmutable::getTestNow();

$referensi = 'UJI-HAJI-' . Str::upper(Str::random(10));

echo "\nPENGUJIAN INTEGRASI PEMBATASAN CUTI\n";
echo "========================================\n\n";

echo 'Environment : ' . app()->environment() . "\n";
echo 'Database    : '
    . DB::connection()->getDatabaseName()
    . "\n";
echo "Referensi   : {$referensi}\n\n";

try {
    uji('Database pengujian terisolasi', function () {
        sama('testing', app()->environment());

        sama(
            'sikinerja_testing',
            DB::connection()->getDatabaseName()
        );

        sama(0, DB::transactionLevel());
    });

    uji(
        'Storage pengujian terisolasi',
        function () use ($root, $storageAsli) {
            File::ensureDirectoryExists($root);

            $sumber = $storageAsli['root'];

            pastikan(
                is_dir($sumber),
                'Direktori storage asli tidak ditemukan.'
            );

            pastikan(
                File::copyDirectory($sumber, $root),
                'Gagal menyalin storage pengujian.'
            );

            config([
                'filesystems.disks.local' => array_replace(
                    $storageAsli,
                    ['root' => $root]
                ),
            ]);

            Storage::forgetDisk('local');

            sama(
                $root,
                config('filesystems.disks.local.root')
            );
        }
    );

    $waktu = CarbonImmutable::parse(
        '2026-11-02 09:00:00',
        'Asia/Jakarta'
    );

    Carbon::setTestNow($waktu);
    CarbonImmutable::setTestNow($waktu);

    $haji = JenisCuti::query()
        ->where('nama', 'Cuti Haji')
        ->where('is_active', true)
        ->firstOrFail();

    $aturan = AturanPembatasanCuti::query()
        ->where('jenis_cuti_pemicu_id', $haji->id)
        ->where('is_active', true)
        ->firstOrFail();

    $tahunan = JenisCuti::findOrFail(
        $aturan->jenis_cuti_target_id
    );

    $pegawai = Pegawai::findOrFail(2);

    $userId = (int) $pegawai->user_id;

    $kuota = KuotaCuti::query()
        ->where('pegawai_id', $pegawai->id)
        ->where('jenis_cuti_id', $tahunan->id)
        ->where('tahun', 2026)
        ->where('is_active', true)
        ->firstOrFail();

    echo "Pegawai       : {$pegawai->nama}\n";
    echo "Cuti pemicu   : {$haji->nama}\n";
    echo "Cuti target   : {$tahunan->nama}\n";
    echo "ID kuota      : {$kuota->id}\n";
    echo "Waktu uji     : {$waktu->toDateTimeString()}\n\n";

    uji(
        'Aturan Haji terhadap Tahunan aktif',
        function () use ($aturan, $tahunan, $haji) {
            sama(true, (bool) $aturan->is_active);
            sama(true, (bool) $tahunan->is_active);
            sama(true, (bool) $haji->is_active);

            sama(
                (int) $haji->id,
                (int) $aturan->jenis_cuti_pemicu_id
            );

            sama(
                (int) $tahunan->id,
                (int) $aturan->jenis_cuti_target_id
            );
        }
    );

    uji(
        'Pegawai belum memiliki transaksi cuti',
        function () use ($pegawai) {
            sama(
                0,
                PengajuanCuti::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->count()
            );
        }
    );

    $saldoAwal = saldo($kuota);

    uji(
        'Kuota tahunan awal 12 hari',
        function () use ($saldoAwal) {
            sama(12, $saldoAwal['dasar']);
            sama(0, $saldoAwal['akumulasi']);
            sama(0, $saldoAwal['penyesuaian']);
            sama(0, $saldoAwal['terpakai']);
            sama(0, $saldoAwal['reservasi']);
            sama(0, $saldoAwal['hangus']);
            sama(12, $saldoAwal['sisa']);
            sama(true, $saldoAwal['aktif']);
        }
    );

    tampilkanSaldo('SALDO AWAL TAHUNAN', $kuota);

    $pengajuanService = app(
        PengajuanCutiService::class
    );

    $pengajuanTahunan = null;

    uji(
        'Pembuatan draft Cuti Tahunan 4 hari',
        function () use (
            $pengajuanService,
            $userId,
            $tahunan,
            $referensi,
            &$pengajuanTahunan
        ) {
            $pengajuanTahunan = $pengajuanService->buatDraft(
                $userId,
                $tahunan->id,
                '2026-11-09',
                '2026-11-12',
                $referensi . ' Cuti Tahunan'
            );

            sama('draft', $pengajuanTahunan->status);

            sama(
                4,
                (int) $pengajuanTahunan->jumlah_hari_diajukan
            );
        }
    );

    uji(
        'Draft tahunan tidak mengubah kuota',
        function () use ($kuota, $saldoAwal) {
            sama($saldoAwal, saldo($kuota));
        }
    );

    uji(
        'Pengiriman Cuti Tahunan berhasil',
        function () use (
            $pengajuanService,
            $userId,
            &$pengajuanTahunan
        ) {
            $pengajuanTahunan = $pengajuanService->ajukanDraft(
                $userId,
                $pengajuanTahunan->id
            );

            sama(
                'pending_atasan',
                $pengajuanTahunan->status
            );
        }
    );

    uji(
        'Reservasi tahunan sebanyak 4 hari',
        function () use ($kuota) {
            $data = saldo($kuota);

            sama(0, $data['terpakai']);
            sama(4, $data['reservasi']);
            sama(0, $data['hangus']);
            sama(8, $data['sisa']);
        }
    );

    uji(
        'Atasan menyetujui Cuti Tahunan',
        function () use (&$pengajuanTahunan) {
            $pengajuanTahunan = prosesPersetujuan(
                $pengajuanTahunan,
                'pending_atasan',
                'pending_kepala_bagian'
            );
        }
    );

    uji(
        'Kepala bagian menyetujui Cuti Tahunan',
        function () use (&$pengajuanTahunan) {
            $pengajuanTahunan = prosesPersetujuan(
                $pengajuanTahunan,
                'pending_kepala_bagian',
                'pending_direktur'
            );
        }
    );

    uji(
        'Direktur menerbitkan SK Cuti Tahunan',
        function () use (
            &$pengajuanTahunan,
            $referensi
        ) {
            $pengajuanTahunan = finalisasi(
                $pengajuanTahunan,
                $referensi . '-CT'
            );

            sama('approved', $pengajuanTahunan->status);

            sama(
                4,
                (int) $pengajuanTahunan->jumlah_hari_disetujui
            );

            pastikan(
                $pengajuanTahunan->skCuti()->exists()
            );
        }
    );

    uji(
        'Kuota tahunan terpakai 4 dan tersisa 8',
        function () use ($kuota) {
            $data = saldo($kuota);

            sama(12, $data['dasar']);
            sama(4, $data['terpakai']);
            sama(0, $data['reservasi']);
            sama(0, $data['hangus']);
            sama(8, $data['sisa']);
            sama(true, $data['aktif']);
        }
    );

    $saldoSetelahTahunan = saldo($kuota);

    $riwayatTahunan = snapshotPengajuan(
        $pengajuanTahunan
    );

    tampilkanSaldo(
        'SALDO SETELAH CUTI TAHUNAN',
        $kuota
    );

    $lampiran = 'cuti/lampiran/'
        . Str::uuid()
        . '.pdf';

    pastikan(
        Storage::disk('local')->put(
            $lampiran,
            bacaPdf($pengajuanTahunan)
        ),
        'Gagal membuat lampiran pengujian Haji.'
    );

    $pengajuanHaji = null;

    uji(
        'Draft Haji dapat dibuat setelah tahunan digunakan',
        function () use (
            $pengajuanService,
            $userId,
            $haji,
            $referensi,
            $lampiran,
            &$pengajuanHaji
        ) {
            $pengajuanHaji = $pengajuanService->buatDraft(
                $userId,
                $haji->id,
                '2026-11-16',
                '2026-12-30',
                $referensi . ' Cuti Haji',
                $lampiran
            );

            sama('draft', $pengajuanHaji->status);

            sama(
                45,
                (int) $pengajuanHaji->jumlah_hari_diajukan
            );
        }
    );

    uji(
        'Draft Haji tidak menghanguskan kuota tahunan',
        function () use (
            $kuota,
            $saldoSetelahTahunan
        ) {
            sama(
                $saldoSetelahTahunan,
                saldo($kuota)
            );
        }
    );

    uji(
        'Haji dapat diajukan setelah tahunan digunakan',
        function () use (
            $pengajuanService,
            $userId,
            &$pengajuanHaji
        ) {
            $pengajuanHaji = $pengajuanService->ajukanDraft(
                $userId,
                $pengajuanHaji->id
            );

            sama(
                'pending_atasan',
                $pengajuanHaji->status
            );
        }
    );

    uji(
        'Haji pending tidak menghanguskan tahunan',
        function () use (
            $kuota,
            $saldoSetelahTahunan
        ) {
            sama(
                $saldoSetelahTahunan,
                saldo($kuota)
            );
        }
    );

    uji(
        'Atasan menyetujui Cuti Haji',
        function () use (&$pengajuanHaji) {
            $pengajuanHaji = prosesPersetujuan(
                $pengajuanHaji,
                'pending_atasan',
                'pending_kepala_bagian'
            );
        }
    );

    uji(
        'Persetujuan atasan belum menghanguskan tahunan',
        function () use (
            $kuota,
            $saldoSetelahTahunan
        ) {
            sama(
                $saldoSetelahTahunan,
                saldo($kuota)
            );
        }
    );

    uji(
        'Kepala bagian menyetujui Cuti Haji',
        function () use (&$pengajuanHaji) {
            $pengajuanHaji = prosesPersetujuan(
                $pengajuanHaji,
                'pending_kepala_bagian',
                'pending_direktur'
            );
        }
    );

    uji(
        'Pending direktur belum menghanguskan tahunan',
        function () use (
            $kuota,
            $saldoSetelahTahunan
        ) {
            sama(
                $saldoSetelahTahunan,
                saldo($kuota)
            );
        }
    );

    $jumlahMutasiSebelum = MutasiKuotaCuti::query()
        ->where('kuota_cuti_id', $kuota->id)
        ->count();

    uji(
        'Direktur menerbitkan SK Cuti Haji',
        function () use (
            &$pengajuanHaji,
            $referensi
        ) {
            $pengajuanHaji = finalisasi(
                $pengajuanHaji,
                $referensi . '-HAJI'
            );

            sama('approved', $pengajuanHaji->status);

            sama(
                45,
                (int) $pengajuanHaji->jumlah_hari_disetujui
            );

            pastikan(
                $pengajuanHaji->skCuti()->exists()
            );
        }
    );

    uji(
        'Sisa kuota tahunan otomatis dihanguskan',
        function () use ($kuota) {
            $data = saldo($kuota);

            sama(12, $data['dasar']);
            sama(4, $data['terpakai']);
            sama(0, $data['reservasi']);
            sama(8, $data['hangus']);
            sama(0, $data['sisa']);
            sama(false, $data['aktif']);
        }
    );

    uji(
        'Penghangusan menghasilkan satu mutasi',
        function () use (
            $kuota,
            $jumlahMutasiSebelum
        ) {
            sama(
                $jumlahMutasiSebelum + 1,
                MutasiKuotaCuti::query()
                    ->where('kuota_cuti_id', $kuota->id)
                    ->count()
            );
        }
    );

    uji(
        'Mutasi penghangusan terhubung dengan Cuti Haji',
        function () use (
            $kuota,
            $pengajuanHaji
        ) {
            $mutasi = MutasiKuotaCuti::query()
                ->where('kuota_cuti_id', $kuota->id)
                ->latest('id')
                ->firstOrFail();

            sama(
                (int) $pengajuanHaji->id,
                (int) data_get(
                    $mutasi->metadata,
                    'pengajuan_pemicu_id'
                )
            );

            sama(null, $mutasi->pengajuan_cuti_id);

            sama(null, $mutasi->persetujuan_cuti_id);

            sama(
                'hilangkan_hak',
                data_get($mutasi->metadata, 'alasan')
            );

            sama(
                MutasiKuotaCuti::JENIS_KEDALUWARSA,
                $mutasi->jenis_mutasi
            );

            sama(8, (int) $mutasi->jumlah_hari);
            sama(-8, (int) $mutasi->perubahan_sisa);
        }
    );

    uji(
        'Riwayat Cuti Tahunan tidak berubah',
        function () use (
            $pengajuanTahunan,
            $riwayatTahunan
        ) {
            sama(
                $riwayatTahunan,
                snapshotPengajuan($pengajuanTahunan)
            );
        }
    );

    uji(
        'Kuota Haji terpakai 45 hari',
        function () use ($pengajuanHaji, $haji) {
            $idsKuota = $pengajuanHaji->details()
                ->where('status', 'approved')
                ->whereNotNull('kuota_cuti_id')
                ->reorder()
                ->distinct()
                ->pluck('kuota_cuti_id');

            pastikan($idsKuota->isNotEmpty());

            $query = KuotaCuti::query()
                ->whereIn('id', $idsKuota)
                ->where('jenis_cuti_id', $haji->id);

            sama(
                45,
                (int) (clone $query)->sum('kuota_terpakai')
            );

            sama(
                0,
                (int) (clone $query)->sum('kuota_direservasi')
            );
        }
    );

    uji(
        'Seluruh detail Cuti Haji disetujui',
        function () use ($pengajuanHaji) {
            sama(
                45,
                $pengajuanHaji->detailDisetujui()->count()
            );

            sama(
                0,
                $pengajuanHaji->detailPending()->count()
            );
        }
    );

    uji(
        'SK Tahunan dan Haji tetap tersedia',
        function () use (
            $pengajuanTahunan,
            $pengajuanHaji
        ) {
            sama(
                2,
                SkCuti::query()
                    ->whereIn('pengajuan_cuti_id', [
                        $pengajuanTahunan->id,
                        $pengajuanHaji->id,
                    ])
                    ->count()
            );
        }
    );

    uji(
        'Integritas file kedua SK valid',
        function () use (
            $pengajuanTahunan,
            $pengajuanHaji
        ) {
            $service = app(SkCutiService::class);

            foreach (
                [
                    $pengajuanTahunan,
                    $pengajuanHaji,
                ] as $pengajuan
            ) {
                $sk = $pengajuan->skCuti()
                    ->firstOrFail();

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
        }
    );

    uji(
        'Presensi Cuti Tahunan tetap tersimpan',
        function () use ($pengajuanTahunan) {
            $tanggal = $pengajuanTahunan
                ->detailDisetujui()
                ->get()
                ->map(
                    fn($detail) =>
                    $detail->tanggal->toDateString()
                )
                ->all();

            sama(
                4,
                Absensi::query()
                    ->where(
                        'pegawai_id',
                        $pengajuanTahunan->pegawai_id
                    )
                    ->whereIn('tanggal', $tanggal)
                    ->where('status', 'cuti')
                    ->where('sumber', 'cuti')
                    ->count()
            );
        }
    );

    uji(
        'Presensi Cuti Haji berhasil disinkronkan',
        function () use ($pengajuanHaji) {
            $tanggal = $pengajuanHaji
                ->detailDisetujui()
                ->get()
                ->map(
                    fn($detail) =>
                    $detail->tanggal->toDateString()
                )
                ->all();

            sama(
                45,
                Absensi::query()
                    ->where(
                        'pegawai_id',
                        $pengajuanHaji->pegawai_id
                    )
                    ->whereIn('tanggal', $tanggal)
                    ->where('status', 'cuti')
                    ->where('sumber', 'cuti')
                    ->count()
            );
        }
    );

    tampilkanSaldo(
        'SALDO AKHIR SETELAH CUTI HAJI',
        $kuota
    );
} catch (Throwable $e) {
    if ($fail === 0) {
        $fail++;

        echo "[FAIL] Persiapan pengujian\n";
        echo '       ' . get_class($e) . "\n";
        echo '       ' . $e->getMessage() . "\n";
    }

    echo "\nPengujian dihentikan.\n";
} finally {
    if (DB::transactionLevel() > 0) {
        DB::rollBack(0);
    }

    Carbon::setTestNow($waktuAsli);
    CarbonImmutable::setTestNow($waktuImmutableAsli);

    config([
        'filesystems.disks.local' => $storageAsli,
    ]);

    Storage::forgetDisk('local');
}

try {
    uji('Transaction level kembali nol', function () {
        sama(0, DB::transactionLevel());
    });

    uji(
        'Konfigurasi storage kembali seperti semula',
        function () use ($storageAsli) {
            sama(
                $storageAsli,
                config('filesystems.disks.local')
            );
        }
    );
} catch (Throwable $e) {
}

echo "\n========================================\n";
echo 'Total pengujian : ' . ($pass + $fail) . "\n";
echo "PASS            : {$pass}\n";
echo "FAIL            : {$fail}\n";
echo "========================================\n";

echo "\nDatabase pengujian : sikinerja_testing\n";
echo "Storage pengujian  : {$root}\n";
echo "Data pengujian dipertahankan untuk pemeriksaan.\n";

exit($fail === 0 ? 0 : 1);