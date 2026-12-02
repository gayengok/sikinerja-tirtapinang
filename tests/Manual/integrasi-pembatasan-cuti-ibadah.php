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

$storageAsli = config('filesystems.disks.local');

$root = storage_path(
    'framework/testing/pembatasan-ibadah-' . Str::uuid()
);

$waktuAsli = Carbon::getTestNow();
$waktuImmutableAsli = CarbonImmutable::getTestNow();

$referensi = 'UJI-IBADAH-' . Str::upper(Str::random(10));


echo "\nPENGUJIAN INTEGRASI PEMBATASAN CUTI IBADAH\n";
echo "========================================\n\n";

echo 'Environment : ' . app()->environment() . "\n";
echo 'Database    : ' . DB::connection()->getDatabaseName() . "\n";
echo "Referensi   : {$referensi}\n\n";

try {
    uji('Database pengujian terisolasi', function () {
        sama('testing', app()->environment());
        sama('sikinerja_testing', DB::connection()->getDatabaseName());
        sama(0, DB::transactionLevel());
    });

    uji('Storage pengujian terisolasi', function () use (
        $root,
        $storageAsli
    ) {
        File::ensureDirectoryExists($root);

        pastikan(is_dir($storageAsli['root']));

        pastikan(
            File::copyDirectory(
                $storageAsli['root'],
                $root
            )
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
    });


    $waktu = CarbonImmutable::parse(
        '2026-11-02 09:00:00',
        'Asia/Jakarta'
    );

    Carbon::setTestNow($waktu);
    CarbonImmutable::setTestNow($waktu);

    uji('Ekstensi GD tersedia', function () {
        pastikan(extension_loaded('gd'));
    });

    foreach ([2, 3, 7, 12] as $userId) {
        uji(
            "Persiapan tanda tangan user {$userId}",
            function () use ($userId) {
                siapkanTandaTanganUji($userId);
            }
        );
    }

    $tahun = 2026;

    $tahunan = JenisCuti::query()
        ->where('kode', 'CT-PDAM')
        ->where('is_active', true)
        ->firstOrFail();

    $umroh = JenisCuti::query()
        ->where('kode', 'CU-PDAM')
        ->firstOrFail();

    $ibadah = JenisCuti::query()
        ->where('kode', 'CIL-PDAM')
        ->firstOrFail();

    $pembatasan = app(
        \App\Services\Cuti\PembatasanCutiService::class
    );

    $pengajuanService = app(
        PengajuanCutiService::class
    );

    $kuotaPembanding = KuotaCuti::findOrFail(16);

    $saldoPembanding = saldo(
        $kuotaPembanding
    );

    $skenarios = [
        [
            'jenis' => $umroh,
            'pegawai_id' => 3,
            'kuota_id' => 15,
            'jumlah' => 15,
            'periode' => 'seumur_kerja',
            'mulai' => '2026-11-16',
            'selesai' => '2026-11-30',
            'kode' => 'UMROH',
        ],
        [
            'jenis' => $ibadah,
            'pegawai_id' => 1,
            'kuota_id' => 13,
            'jumlah' => 45,
            'periode' => 'per_kejadian',
            'mulai' => '2026-11-16',
            'selesai' => '2026-12-30',
            'kode' => 'IBADAH',
        ],
    ];

    $hasilPengujian = [];

    foreach ($skenarios as $skenario) {
        uji(
            "{$skenario['kode']}: kesiapan hierarki persetujuan",
            function () use ($skenario) {
                $hierarki = app(
                    \App\Services\Cuti\HierarkiCutiService::class
                )->tentukanHierarki(
                    $skenario['pegawai_id']
                );

                $role = $hierarki['role_pemohon'];

                $alur = match ($role) {
                    'pegawai' => [
                        'atasan',
                        'kepala_bagian',
                        'direktur',
                    ],
                    'atasan' => [
                        'kepala_bagian',
                        'direktur',
                    ],
                    'kepala_bagian' => [
                        'direktur',
                    ],
                    default => throw new RuntimeException(
                        'Role pemohon tidak valid.'
                    ),
                };

                sama(
                    count($alur),
                    $hierarki['jumlah_tahapan']
                );

                sama(
                    $alur,
                    array_column(
                        $hierarki['hierarki'],
                        'role_approver'
                    )
                );

                $service = app(
                    \App\Services\Cuti\TandaTanganPenggunaService::class
                );

                foreach ($hierarki['hierarki'] as $approver) {
                    $userId = (int) $approver['user_id'];

                    $tandaTangan = $service->wajibAktif(
                        $userId
                    );

                    pastikan(
                        $service->verifikasiIntegritas(
                            $userId,
                            $tandaTangan->id
                        )
                    );
                }
            }
        );
    }

    foreach ($skenarios as $skenario) {
        $jenis = $skenario['jenis'];

        $pegawai = Pegawai::findOrFail(
            $skenario['pegawai_id']
        );

        $kuota = KuotaCuti::findOrFail(
            $skenario['kuota_id']
        );

        $userId = (int) $pegawai->user_id;
        $jumlah = $skenario['jumlah'];
        $kode = $skenario['kode'];

        echo "\n========================================\n";
        echo "SKENARIO {$kode}\n";
        echo "========================================\n\n";

        echo "Pegawai : {$pegawai->nama}\n";
        echo "Jenis   : {$jenis->nama}\n";
        echo "Kuota   : {$kuota->id}\n\n";

        uji("{$kode}: baseline valid", function () use (
            $jenis,
            $pegawai,
            $kuota,
            $tahunan,
            $skenario,
            $jumlah
        ) {
            sama(false, (bool) $jenis->is_active);

            sama(
                $skenario['periode'],
                $jenis->periode_kuota
            );

            sama($jumlah, (int) $jenis->kuota_hari);

            sama('aktif', $pegawai->status);
            sama('tetap', $pegawai->status_kepegawaian);

            sama(
                (int) $pegawai->id,
                (int) $kuota->pegawai_id
            );

            sama(
                (int) $tahunan->id,
                (int) $kuota->jenis_cuti_id
            );

            sama(2026, (int) $kuota->tahun);

            sama([
                'dasar' => 12,
                'akumulasi' => 0,
                'penyesuaian' => 0,
                'terpakai' => 0,
                'reservasi' => 0,
                'hangus' => 0,
                'sisa' => 12,
                'aktif' => true,
            ], saldo($kuota));

            sama(
                0,
                PengajuanCuti::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->count()
            );

            sama(
                0,
                AturanPembatasanCuti::query()
                    ->where(
                        'jenis_cuti_pemicu_id',
                        $jenis->id
                    )
                    ->where(
                        'jenis_cuti_target_id',
                        $tahunan->id
                    )
                    ->count()
            );
        });

        $aturan = null;

        uji("{$kode}: aktivasi jenis dan aturan", function () use (
            $jenis,
            $tahunan,
            $pembatasan,
            &$aturan
        ) {
            $jenis->is_active = true;
            $jenis->saveOrFail();

            $aturan = AturanPembatasanCuti::create([
                'jenis_cuti_pemicu_id' => $jenis->id,
                'jenis_cuti_target_id' => $tahunan->id,
                'periode' => 'tahun_berjalan',
                'tindakan' => 'hilangkan_hak',
                'is_active' => true,
            ]);

            sama(true, (bool) $jenis->fresh()->is_active);
            sama(true, (bool) $aturan->is_active);

            sama(
                1,
                $pembatasan->ambilAturanPemicu($jenis)
                    ->count()
            );
        });

        uji("{$kode}: hak tahunan belum dibatasi", function () use (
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
                    $tahun
                )
            );
        });

        $saldoAwal = saldo($kuota);

        $pengajuanTahunan = null;

        uji("{$kode}: draft tahunan 4 hari", function () use (
            $pengajuanService,
            $userId,
            $tahunan,
            $referensi,
            $kode,
            &$pengajuanTahunan
        ) {
            $pengajuanTahunan = $pengajuanService->buatDraft(
                $userId,
                $tahunan->id,
                '2026-11-09',
                '2026-11-12',
                $referensi . '-' . $kode . '-CT'
            );

            sama('draft', $pengajuanTahunan->status);

            sama(
                4,
                (int) $pengajuanTahunan->jumlah_hari_diajukan
            );
        });

        uji("{$kode}: draft tidak mengubah saldo tahunan", function () use (
            $kuota,
            $saldoAwal
        ) {
            sama($saldoAwal, saldo($kuota));
        });

        uji("{$kode}: pengiriman tahunan", function () use (
            $pengajuanService,
            $userId,
            $kuota,
            &$pengajuanTahunan
        ) {
            $pengajuanTahunan = $pengajuanService->ajukanDraft(
                $userId,
                $pengajuanTahunan->id
            );

            pastikan(
                in_array(
                    $pengajuanTahunan->status,
                    [
                        'pending_atasan',
                        'pending_kepala_bagian',
                        'pending_direktur',
                    ],
                    true
                )
            );

            $data = saldo($kuota);

            sama(4, $data['reservasi']);
            sama(0, $data['terpakai']);
            sama(0, $data['hangus']);
            sama(8, $data['sisa']);
        });

        $saldoReservasi = saldo($kuota);

        uji("{$kode}: persetujuan tahunan", function () use (
            $kuota,
            $saldoReservasi,
            &$pengajuanTahunan
        ) {
            $pengajuanTahunan = setujuiSampaiDirektur(
                $pengajuanTahunan,
                $kuota,
                $saldoReservasi
            );
        });

        uji("{$kode}: finalisasi SK tahunan", function () use (
            $referensi,
            $kode,
            &$pengajuanTahunan
        ) {
            $pengajuanTahunan = finalisasi(
                $pengajuanTahunan,
                $referensi . '-' . $kode . '-CT'
            );

            sama('approved', $pengajuanTahunan->status);

            sama(
                4,
                (int) $pengajuanTahunan->jumlah_hari_disetujui
            );

            validasiSk($pengajuanTahunan);
        });

        uji("{$kode}: saldo tahunan tersisa 8 hari", function () use (
            $kuota
        ) {
            sama([
                'dasar' => 12,
                'akumulasi' => 0,
                'penyesuaian' => 0,
                'terpakai' => 4,
                'reservasi' => 0,
                'hangus' => 0,
                'sisa' => 8,
                'aktif' => true,
            ], saldo($kuota));
        });

        $saldoSetelahTahunan = saldo($kuota);

        $riwayatTahunan = snapshotPengajuan(
            $pengajuanTahunan
        );

        $lampiran = 'cuti/lampiran/'
            . Str::uuid()
            . '.pdf';

        pastikan(
            Storage::disk('local')->put(
                $lampiran,
                bacaPdf($pengajuanTahunan)
            )
        );

        $pengajuanIbadah = null;

        uji("{$kode}: draft cuti ibadah", function () use (
            $pengajuanService,
            $userId,
            $jenis,
            $skenario,
            $referensi,
            $lampiran,
            $jumlah,
            $kode,
            &$pengajuanIbadah
        ) {
            $pengajuanIbadah = $pengajuanService->buatDraft(
                $userId,
                $jenis->id,
                $skenario['mulai'],
                $skenario['selesai'],
                $referensi . '-' . $kode,
                $lampiran
            );

            sama('draft', $pengajuanIbadah->status);

            sama(
                $jumlah,
                (int) $pengajuanIbadah->jumlah_hari_diajukan
            );

            sama(
                0,
                $pengajuanIbadah->details()
                    ->whereNotNull('kuota_cuti_id')
                    ->count()
            );
        });

        uji("{$kode}: draft belum membatasi hak tahunan", function () use (
            $pembatasan,
            $pegawai,
            $tahunan,
            $tahun,
            $kuota,
            $saldoSetelahTahunan
        ) {
            sama(
                false,
                $pembatasan->hakDibatasi(
                    $pegawai,
                    $tahunan,
                    $tahun
                )
            );

            sama(
                $saldoSetelahTahunan,
                saldo($kuota)
            );
        });

        $kuotaIbadah = null;

        uji("{$kode}: pengiriman dan pemetaan kuota", function () use (
            $pengajuanService,
            $userId,
            $pegawai,
            $jenis,
            $jumlah,
            $skenario,
            &$pengajuanIbadah,
            &$kuotaIbadah
        ) {
            $pengajuanIbadah = $pengajuanService->ajukanDraft(
                $userId,
                $pengajuanIbadah->id
            );

            pastikan(
                in_array(
                    $pengajuanIbadah->status,
                    [
                        'pending_atasan',
                        'pending_kepala_bagian',
                        'pending_direktur',
                    ],
                    true
                )
            );

            $kuotaIbadah = ambilKuotaPengajuan(
                $pengajuanIbadah
            );

            sama(
                (int) $pegawai->id,
                (int) $kuotaIbadah->pegawai_id
            );

            sama(
                (int) $jenis->id,
                (int) $kuotaIbadah->jenis_cuti_id
            );

            sama(
                $skenario['periode'],
                data_get(
                    $kuotaIbadah->kebijakan_snapshot,
                    'periode_kuota'
                )
            );

            if ($skenario['periode'] === 'seumur_kerja') {
                sama(
                    'SEUMUR-KERJA',
                    $kuotaIbadah->kode_periode
                );
            } else {
                pastikan(
                    !empty($kuotaIbadah->kode_periode)
                );

                pastikan(
                    !in_array(
                        $kuotaIbadah->kode_periode,
                        ['SEUMUR-KERJA', 'TANPA-BATAS'],
                        true
                    )
                );
            }

            sama(
                $jumlah,
                (int) $kuotaIbadah->kuota_dasar
            );
        });

        uji("{$kode}: kuota ibadah berhasil direservasi", function () use (
            $kuotaIbadah,
            $jumlah
        ) {
            $data = saldo($kuotaIbadah);

            sama($jumlah, $data['reservasi']);
            sama(0, $data['terpakai']);
            sama(0, $data['sisa']);
        });

        uji("{$kode}: pending membatasi tetapi belum menghanguskan", function () use (
            $pembatasan,
            $pegawai,
            $tahunan,
            $tahun,
            $kuota,
            $saldoSetelahTahunan
        ) {
            sama(
                true,
                $pembatasan->hakDibatasi(
                    $pegawai,
                    $tahunan,
                    $tahun
                )
            );

            sama(
                false,
                $pembatasan->hakDibatasi(
                    $pegawai,
                    $tahunan,
                    $tahun,
                    false
                )
            );

            sama(
                $saldoSetelahTahunan,
                saldo($kuota)
            );
        });

        uji("{$kode}: persetujuan sebelum direktur", function () use (
            $kuota,
            $saldoSetelahTahunan,
            &$pengajuanIbadah
        ) {
            $pengajuanIbadah = setujuiSampaiDirektur(
                $pengajuanIbadah,
                $kuota,
                $saldoSetelahTahunan
            );

            sama(
                $saldoSetelahTahunan,
                saldo($kuota)
            );
        });

        $jumlahMutasiSebelum = MutasiKuotaCuti::query()
            ->where('kuota_cuti_id', $kuota->id)
            ->count();

        uji("{$kode}: finalisasi SK ibadah", function () use (
            $referensi,
            $kode,
            $jumlah,
            &$pengajuanIbadah
        ) {
            $pengajuanIbadah = finalisasi(
                $pengajuanIbadah,
                $referensi . '-' . $kode
            );

            sama('approved', $pengajuanIbadah->status);

            sama(
                $jumlah,
                (int) $pengajuanIbadah->jumlah_hari_disetujui
            );

            validasiSk($pengajuanIbadah);
        });

        uji("{$kode}: sisa tahunan dihanguskan 8 hari", function () use (
            $kuota
        ) {
            sama([
                'dasar' => 12,
                'akumulasi' => 0,
                'penyesuaian' => 0,
                'terpakai' => 4,
                'reservasi' => 0,
                'hangus' => 8,
                'sisa' => 0,
                'aktif' => false,
            ], saldo($kuota));
        });

        uji("{$kode}: hanya satu mutasi penghangusan baru", function () use (
            $kuota,
            $jumlahMutasiSebelum
        ) {
            sama(
                $jumlahMutasiSebelum + 1,
                MutasiKuotaCuti::query()
                    ->where('kuota_cuti_id', $kuota->id)
                    ->count()
            );
        });

        uji("{$kode}: metadata mutasi valid", function () use (
            $kuota,
            $pengajuanIbadah,
            $aturan,
            $jenis,
            $tahunan,
            $tahun
        ) {
            $mutasi = MutasiKuotaCuti::query()
                ->where('kuota_cuti_id', $kuota->id)
                ->latest('id')
                ->firstOrFail();

            sama(
                MutasiKuotaCuti::JENIS_KEDALUWARSA,
                $mutasi->jenis_mutasi
            );

            sama(8, (int) $mutasi->jumlah_hari);
            sama(-8, (int) $mutasi->perubahan_sisa);

            sama(null, $mutasi->pengajuan_cuti_id);
            sama(null, $mutasi->persetujuan_cuti_id);

            sama(
                'hilangkan_hak',
                data_get($mutasi->metadata, 'alasan')
            );

            foreach (
                [
                    'pengajuan_pemicu_id' => $pengajuanIbadah->id,
                    'aturan_id' => $aturan->id,
                    'tahun' => $tahun,
                    'jenis_cuti_pemicu_id' => $jenis->id,
                    'jenis_cuti_target_id' => $tahunan->id,
                    'kuota_terpakai' => 4,
                    'jumlah_dihanguskan' => 8,
                ] as $key => $expected
            ) {
                sama(
                    (int) $expected,
                    (int) data_get($mutasi->metadata, $key)
                );
            }
        });

        uji("{$kode}: kuota ibadah telah digunakan", function () use (
            $kuotaIbadah,
            $jumlah
        ) {
            $data = saldo($kuotaIbadah);

            sama($jumlah, $data['terpakai']);
            sama(0, $data['reservasi']);
            sama(0, $data['sisa']);
        });

        uji("{$kode}: seluruh detail ibadah disetujui", function () use (
            $pengajuanIbadah,
            $jumlah
        ) {
            sama(
                $jumlah,
                $pengajuanIbadah->detailDisetujui()->count()
            );

            sama(
                0,
                $pengajuanIbadah->detailPending()->count()
            );
        });

        uji("{$kode}: riwayat tahunan tidak berubah", function () use (
            $pengajuanTahunan,
            $riwayatTahunan
        ) {
            sama(
                $riwayatTahunan,
                snapshotPengajuan($pengajuanTahunan)
            );

            validasiSk($pengajuanTahunan);
        });

        uji("{$kode}: presensi tahunan dan ibadah valid", function () use (
            $pengajuanTahunan,
            $pengajuanIbadah,
            $jumlah
        ) {
            validasiPresensi($pengajuanTahunan, 4);
            validasiPresensi($pengajuanIbadah, $jumlah);
        });

        uji("{$kode}: pembatasan final berlaku", function () use (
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
                    $tahun,
                    false
                )
            );
        });

        uji("{$kode}: pembatasan tidak berlaku tahun berikutnya", function () use (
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

        uji("{$kode}: pegawai pembanding tidak terpengaruh", function () use (
            $kuotaPembanding,
            $saldoPembanding
        ) {
            sama(
                $saldoPembanding,
                saldo($kuotaPembanding)
            );
        });

        $hasilPengujian[] = [
            'kode' => $kode,
            'pegawai' => $pegawai,
            'kuota' => $kuota,
            'atribut' => $kuota->fresh()->getAttributes(),
            'mutasi' => MutasiKuotaCuti::query()
                ->where('kuota_cuti_id', $kuota->id)
                ->orderBy('id')
                ->get()
                ->map(fn($item) => $item->getRawOriginal())
                ->all(),
            'pengajuan_tahunan' => $pengajuanTahunan,
            'pengajuan_ibadah' => $pengajuanIbadah,
        ];

        tampilkanSaldo(
            "SALDO AKHIR {$kode}",
            $kuota
        );
    }

    uji('Sinkronisasi setelah kedua cuti ibadah berhasil', function () {
        jalankanSinkronisasi();
    });

    foreach ($hasilPengujian as $hasil) {
        $kode = $hasil['kode'];

        uji("{$kode}: sinkronisasi tidak mengubah kuota lama", function () use (
            $hasil,
            $tahunan,
            $tahun
        ) {
            sama(
                $hasil['atribut'],
                $hasil['kuota']->fresh()->getAttributes()
            );

            sama(
                1,
                KuotaCuti::query()
                    ->where('pegawai_id', $hasil['pegawai']->id)
                    ->where('jenis_cuti_id', $tahunan->id)
                    ->where('tahun', $tahun)
                    ->count()
            );
        });

        uji("{$kode}: sinkronisasi tidak menambah mutasi", function () use (
            $hasil
        ) {
            sama(
                $hasil['mutasi'],
                MutasiKuotaCuti::query()
                    ->where('kuota_cuti_id', $hasil['kuota']->id)
                    ->orderBy('id')
                    ->get()
                    ->map(fn($item) => $item->getRawOriginal())
                    ->all()
            );
        });
    }

    $setelahSinkronisasi = snapshotDatabase();

    uji('Sinkronisasi ulang berhasil', function () {
        jalankanSinkronisasi();
    });

    uji('Sinkronisasi ulang bersifat idempotent', function () use (
        $setelahSinkronisasi
    ) {
        sama(
            $setelahSinkronisasi,
            snapshotDatabase()
        );
    });

    $waktuBaru = CarbonImmutable::parse(
        '2027-01-02 09:00:00',
        'Asia/Jakarta'
    );

    Carbon::setTestNow($waktuBaru);
    CarbonImmutable::setTestNow($waktuBaru);

    uji('Sinkronisasi tahun 2027 berhasil', function () {
        jalankanSinkronisasi();
    });

    foreach ($hasilPengujian as $hasil) {
        $kode = $hasil['kode'];

        uji("{$kode}: hak tahunan 2027 kembali 12 hari", function () use (
            $hasil,
            $tahunan
        ) {
            $kuotaBaru = KuotaCuti::query()
                ->where('pegawai_id', $hasil['pegawai']->id)
                ->where('jenis_cuti_id', $tahunan->id)
                ->where('tahun', 2027)
                ->firstOrFail();

            sama([
                'dasar' => 12,
                'akumulasi' => 0,
                'penyesuaian' => 0,
                'terpakai' => 0,
                'reservasi' => 0,
                'hangus' => 0,
                'sisa' => 12,
                'aktif' => true,
            ], saldo($kuotaBaru));
        });

        uji("{$kode}: kuota lama tetap utuh pada 2027", function () use (
            $hasil
        ) {
            sama(
                $hasil['atribut'],
                $hasil['kuota']->fresh()->getAttributes()
            );

            validasiSk($hasil['pengajuan_tahunan']);
            validasiSk($hasil['pengajuan_ibadah']);
        });
    }

    uji('Transaction level pengujian tetap terjaga', function () {
        sama(0, DB::transactionLevel());
    });
} catch (Throwable $e) {
    if ($fail === 0) {
        $fail++;

        echo "[FAIL] Persiapan pengujian\n";
        echo '       ' . get_class($e) . "\n";
        echo '       ' . $e->getMessage() . "\n";
    }

    if ($e instanceof \Illuminate\Validation\ValidationException) {
        echo json_encode(
            $e->errors(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        ) . "\n";
    }

    echo "\nPengujian dihentikan.\n";
} finally {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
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

    uji('Konfigurasi storage kembali seperti semula', function () use (
        $storageAsli
    ) {
        sama(
            $storageAsli,
            config('filesystems.disks.local')
        );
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
echo "Storage pengujian  : {$root}\n";
echo "Data pengujian dipertahankan untuk pemeriksaan.\n";
echo "Pemulihan database dilakukan melalui backup SQL.\n";

exit($fail === 0 ? 0 : 1);