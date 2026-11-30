<?php

use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\DetailPengajuanCuti;
use App\Models\KuotaCuti;
use App\Models\MutasiKuotaCuti;
use App\Models\PersetujuanCuti;
use App\Models\SuratPermohonanCuti;
use App\Models\SkCuti;
use App\Models\TemplateSuratCuti;
use App\Models\TandaTanganPengguna;
use App\Models\User;
use App\Services\Cuti\PengajuanCutiService;
use App\Services\Cuti\DataSuratPermohonanCutiService;
use App\Services\Cuti\RenderSuratPermohonanCutiService;
use App\Services\Cuti\NomorSuratCutiService;
use App\Services\Cuti\SnapshotSuratPermohonanCutiService;
use App\Services\Cuti\TandaTanganPenggunaService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function models(): array
{
    return [
        JenisCuti::class,
        PengajuanCuti::class,
        DetailPengajuanCuti::class,
        KuotaCuti::class,
        MutasiKuotaCuti::class,
        PersetujuanCuti::class,
        SuratPermohonanCuti::class,
        SkCuti::class,
        TemplateSuratCuti::class,
        TandaTanganPengguna::class,
    ];
}

function data(): array
{
    return array_map(
        fn($model) => $model::count(),
        models()
    );
}

if (
    !app()->environment('local', 'testing')
    || DB::transactionLevel() !== 0
    || array_sum(data()) !== 0
) {
    fwrite(STDERR, "Lingkungan pengujian tidak aman.\n");
    exit(1);
}

$service = app(SnapshotSuratPermohonanCutiService::class);
$pengajuanService = app(PengajuanCutiService::class);
$tandaTanganService = app(TandaTanganPenggunaService::class);

$pass = 0;
$fail = 0;

function sama(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            'Expected: ' . var_export($expected, true)
                . ' Actual: ' . var_export($actual, true)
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

function ditolak(
    callable $aksi,
    string $kelas,
    ?string $field = null,
    ?string $pesan = null
): void {
    try {
        $aksi();
    } catch (Throwable $e) {
        if (!$e instanceof $kelas) {
            throw $e;
        }

        if (
            $field !== null
            && $e instanceof ValidationException
        ) {
            pastikan(
                isset($e->errors()[$field]),
                'Field validasi tidak sesuai: ' . $field
            );
        }

        if ($pesan !== null) {
            pastikan(
                str_contains($e->getMessage(), $pesan),
                $e->getMessage()
            );
        }

        return;
    }

    throw new RuntimeException(
        'Exception yang diharapkan tidak terjadi.'
    );
}

function uji(
    string $nama,
    callable $aksi,
    bool $transaksi = true
): void {
    global $pass, $fail;

    $level = DB::transactionLevel();

    try {
        if ($transaksi) {
            DB::beginTransaction();
        }

        $aksi();

        $pass++;
        echo "[PASS] $nama\n";
    } catch (Throwable $e) {
        $fail++;
        echo "[FAIL] $nama\n";
        echo "       " . get_class($e) . "\n";
        echo "       " . $e->getMessage() . "\n";
    } finally {
        if (DB::transactionLevel() > $level) {
            DB::rollBack($level);
        }
    }
}

function buatPng(int $geser = 0): string
{
    $gambar = imagecreatetruecolor(600, 250);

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
        50,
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

function urlPng(int $geser = 0): string
{
    return 'data:image/png;base64,'
        . base64_encode(buatPng($geser));
}

function jenis(array $attributes = []): JenisCuti
{
    return JenisCuti::create(array_replace([
        'kode' => 'T-' . Str::upper(Str::random(6)),
        'nama' => 'Cuti Pengujian Snapshot Surat',
        'deskripsi' => 'Data pengujian sementara',
        'kuota_hari' => 12,
        'periode_kuota' => 'tahunan',
        'minimal_hari_pengajuan' => 0,
        'maksimal_hari_pengajuan' => null,
        'boleh_hari_h' => true,
        'metode_hitung_hari' => 'hari_kerja',
        'minimal_masa_kerja_bulan' => 0,
        'bisa_akumulasi' => false,
        'tambahan_akumulasi_hari' => 0,
        'maksimal_tahun_akumulasi' => 0,
        'tahun_awal_siklus' => null,
        'wajib_lampiran' => false,
        'is_active' => true,
    ], $attributes));
}

function draft(
    int $pegawaiId = 2,
    array $attributes = [],
    string $mulai = '2026-11-30',
    string $selesai = '2026-12-06'
): PengajuanCuti {
    global $pengajuanService;

    $pegawai = Pegawai::findOrFail($pegawaiId);

    $pegawai->update([
        'tanggal_masuk' => '2020-01-01',
    ]);

    return $pengajuanService->buatDraft(
        $pegawai->user_id,
        jenis($attributes)->id,
        $mulai,
        $selesai,
        'Pengujian snapshot surat permohonan cuti'
    );
}

function submit(
    PengajuanCuti $pengajuan
): PengajuanCuti {
    global $pengajuanService;

    return $pengajuanService->ajukanDraft(
        userId($pengajuan),
        $pengajuan->id
    );
}

function userId(PengajuanCuti $pengajuan): int
{
    return (int) Pegawai::findOrFail(
        $pengajuan->pegawai_id
    )->user_id;
}

function template(
    array $attributes = []
): TemplateSuratCuti {
    $master = User::where(
        'role',
        'master'
    )->firstOrFail();

    return TemplateSuratCuti::create(array_replace([
        'kode_template' => TemplateSuratCuti::KODE_PERMOHONAN_CUTI,
        'nama_template' => 'Template Pengujian Snapshot Surat',
        'versi' => 1,
        'nama_perusahaan' => 'PDAM Tirta Pinang',
        'judul_surat' => 'SURAT PERMOHONAN CUTI',
        'format_nomor_surat' => '{nomor_urut}/CUTI/{bulan_romawi}/{tahun}',
        'isi_pembuka' => 'Dengan hormat',
        'isi_penutup' => 'Demikian surat permohonan ini.',
        'tempat_terbit' => 'Pangkalpinang',
        'footer_surat' => 'PDAM Tirta Pinang',
        'logo_path' => null,
        'pengaturan_tampilan' => [],
        'is_active' => true,
        'dibuat_oleh' => $master->id,
        'diaktifkan_pada' => now(),
    ], $attributes));
}

function keadaanDatabase(): array
{
    $hasil = [];

    foreach (models() as $model) {
        $hasil[$model] = $model::orderBy('id')
            ->get()
            ->map(fn($record) => $record->getAttributes())
            ->all();
    }

    return $hasil;
}

function keadaanStorage($disk): array
{
    $hasil = [];

    foreach ($disk->allFiles() as $path) {
        $hasil[$path] = hash(
            'sha256',
            $disk->get($path)
        );
    }

    ksort($hasil);

    return $hasil;
}

function jumlahHalaman(string $pdf): int
{
    return preg_match_all('~/Type\s*/Page\b~', $pdf);
}

function periksaPdf(string $pdf): void
{
    pastikan(str_starts_with($pdf, '%PDF-'));
    pastikan(str_ends_with(rtrim($pdf), '%%EOF'));
    sama('application/pdf', (new finfo(FILEINFO_MIME_TYPE))->buffer($pdf));
    pastikan(jumlahHalaman($pdf) > 0);
}

$awal = data();
$asli = config('filesystems.disks.local');

$root = storage_path(
    'framework/testing/render-pdf-' . Str::uuid()
);

config([
    'filesystems.disks.local' => [
        'driver' => 'local',
        'root' => $root,
        'throw' => false,
    ],
]);

Storage::forgetDisk('local');

$disk = Storage::disk('local');

$waktu = CarbonImmutable::parse(
    '2026-11-23 09:00:00',
    'Asia/Jakarta'
);

Carbon::setTestNow($waktu);
CarbonImmutable::setTestNow($waktu);

$idsTandaTangan = [];
$pegawaiAwal = Pegawai::findOrFail(2)->getRawOriginal();

echo "\nPENGUJIAN INTEGRASI PERSETUJUAN CUTI\n\n";

try {
    foreach ([2, 1, 10] as $pegawaiId) {
        $pegawai = Pegawai::findOrFail($pegawaiId);

        $ttd = $tandaTanganService->simpanDariCanvas(
            $pegawai->user_id,
            urlPng()
        );

        $idsTandaTangan[] = $ttd->id;
    }


    template();
    $pengajuan = submit(draft());
    $id = $pengajuan->id;
    $service = app(\App\Services\Cuti\PersetujuanCutiService::class);
    $atasan = (int) Pegawai::findOrFail(1)->user_id;
    $kabag = (int) Pegawai::findOrFail(10)->user_id;
    $direktur = (int) Pegawai::findOrFail(11)->user_id;
    $tanggal = $pengajuan->detailPending()->get()->map(fn($d) => $d->tanggal->toDateString())->all();
    $surat = $pengajuan->suratPermohonanFinal()->firstOrFail();
    $files = keadaanStorage($disk);
    uji('Approver salah ditolak', function () use ($service, $kabag, $id, $tanggal) {
        $db = keadaanDatabase();
        ditolak(fn() => $service->proses($kabag, $id, $tanggal), ValidationException::class);
        sama($db, keadaanDatabase());
    }, false);
    uji('Tanggal di luar pengajuan dan duplikat ditolak', function () use ($service, $atasan, $id, $tanggal) {
        $db = keadaanDatabase();
        ditolak(fn() => $service->proses($atasan, $id, ['2026-12-25']), ValidationException::class);
        ditolak(fn() => $service->proses($atasan, $id, [$tanggal[0], $tanggal[0]]), ValidationException::class);
        sama($db, keadaanDatabase());
    }, false);
    uji('Penolakan tanpa catatan ditolak', function () use ($service, $atasan, $id) {
        $db = keadaanDatabase();
        ditolak(fn() => $service->proses($atasan, $id, []), ValidationException::class);
        sama($db, keadaanDatabase());
    }, false);
    uji('Atasan menyetujui sebagian', function () use ($service, $atasan, $id, $tanggal) {
        $hasil = $service->proses($atasan, $id, array_slice($tanggal, 0, 4), 'Satu hari ditolak');
        sama('pending_kepala_bagian', $hasil->status);
        sama(4, $hasil->detailPending()->count());
        sama(1, $hasil->detailDitolak()->count());
        sama(4, (int) KuotaCuti::sum('kuota_direservasi'));
        sama(0, (int) KuotaCuti::sum('kuota_terpakai'));
        $p = $hasil->persetujuanAtasan()->firstOrFail();
        sama('partially_approved', $p->status);
        pastikan($service->verifikasiKeputusan($p));
        $p->catatan = 'Diubah';
        sama(false, $service->verifikasiKeputusan($p));
    }, false);
    uji('Atasan tidak dapat memproses ulang', function () use ($service, $atasan, $id, $tanggal) {
        $db = keadaanDatabase();
        ditolak(fn() => $service->proses($atasan, $id, array_slice($tanggal, 0, 4)), ValidationException::class);
        sama($db, keadaanDatabase());
    }, false);
    uji('Kepala bagian menyetujui seluruh tanggal tersisa', function () use ($service, $kabag, $id, $tanggal) {
        $hasil = $service->proses($kabag, $id, array_slice($tanggal, 0, 4));
        sama('pending_direktur', $hasil->status);
        sama(4, $hasil->detailPending()->count());
        sama(4, (int) KuotaCuti::sum('kuota_direservasi'));
        pastikan($service->verifikasiKeputusan($hasil->persetujuanKepalaBagian()->firstOrFail()));
    }, false);
    uji('Direktur tidak dapat menyetujui tanpa SK', function () use ($service, $direktur, $id, $tanggal) {
        $db = keadaanDatabase();
        ditolak(fn() => $service->proses($direktur, $id, array_slice($tanggal, 0, 4)), ValidationException::class, 'sk_cuti');
        sama($db, keadaanDatabase());
    }, false);
    uji('Direktur menolak seluruh tanggal tersisa', function () use ($service, $direktur, $id) {
        $hasil = $service->tolakSeluruh($direktur, $id, 'Ditolak untuk pengujian');
        sama('rejected', $hasil->status);
        sama(null, $hasil->current_approver_id);
        sama(5, $hasil->detailDitolak()->count());
        sama(0, (int) KuotaCuti::sum('kuota_direservasi'));
        sama(0, (int) KuotaCuti::sum('kuota_terpakai'));
        pastikan($service->verifikasiKeputusan($hasil->persetujuanDirektur()->firstOrFail()));
    }, false);
    uji('Surat asli dan storage tidak berubah', function () use ($surat, $files, $disk) {
        sama($surat->getAttributes(), $surat->fresh()->getAttributes());
        sama($files, keadaanStorage($disk));
    }, false);
    uji('Penolakan atasan melewati seluruh tahap berikutnya', function () use ($service, $atasan) {
        $p = submit(draft());
        $hasil = $service->tolakSeluruh($atasan, $p->id, 'Ditolak');
        sama('rejected', $hasil->status);
        sama(2, $hasil->persetujuans()->where('status', 'skipped')->count());
        sama(0, (int) KuotaCuti::sum('kuota_direservasi'));
    }, false);
} catch (Throwable $e) {
    uji('Persiapan pengujian', function () use ($e) {
        throw $e;
    }, false);
} finally {
    if (DB::transactionLevel() > 0) {
        DB::rollBack(0);
    }

    Carbon::setTestNow();
    CarbonImmutable::setTestNow();

    uji('Pembersihan seluruh data pengujian', function () use (
        $idsTandaTangan,
        $awal,
        $pegawaiAwal
    ) {
        DB::transaction(function () use ($pegawaiAwal) {
            foreach ([SkCuti::class, SuratPermohonanCuti::class, MutasiKuotaCuti::class, DetailPengajuanCuti::class, PersetujuanCuti::class, PengajuanCuti::class, KuotaCuti::class, TemplateSuratCuti::class, JenisCuti::class] as $model) {
                $model::query()->delete();
            }
            DB::table((new Pegawai())->getTable())->where('id', 2)->update(['tanggal_masuk' => $pegawaiAwal['tanggal_masuk'], 'updated_at' => $pegawaiAwal['updated_at']]);
        });
        TandaTanganPengguna::whereIn(
            'id',
            $idsTandaTangan
        )->delete();

        sama($awal, data());
    }, false);

    uji('Pembersihan storage sementara', function () use (
        $disk,
        $root
    ) {
        if ($disk->exists('cuti')) {
            pastikan(
                $disk->deleteDirectory('cuti')
            );
        }

        sama([], $disk->allFiles());

        if (is_dir($root)) {
            pastikan(rmdir($root));
        }

        pastikan(!is_dir($root));
    }, false);

    config([
        'filesystems.disks.local' => $asli,
    ]);

    Storage::forgetDisk('local');
}

uji('Transaction level kembali nol', function () {
    sama(0, DB::transactionLevel());
}, false);

uji('Konfigurasi storage utama kembali seperti semula', function () use ($asli) {
    sama(
        $asli,
        config('filesystems.disks.local')
    );
}, false);

echo "\n========================================\n";
echo 'Total pengujian : ' . ($pass + $fail) . "\n";
echo "PASS            : $pass\n";
echo "FAIL            : $fail\n";
echo "========================================\n";

exit($fail === 0 ? 0 : 1);
