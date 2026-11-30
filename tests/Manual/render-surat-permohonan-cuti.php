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

function prosesSubmitUntukPengujian(PengajuanCutiService $service, int $userId, int $pengajuanId): PengajuanCuti
{
    if (!app()->environment('local', 'testing') || DB::transactionLevel() < 1) {
        throw new LogicException('Fixture submit membutuhkan transaksi pengujian lokal.');
    }

    return DB::transaction(function () use ($service, $userId, $pengajuanId) {
        $method = new ReflectionMethod(PengajuanCutiService::class, 'prosesSubmitDraft');

        return $method->invoke($service, $userId, $pengajuanId);
    });
}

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

    return prosesSubmitUntukPengujian($pengajuanService, userId($pengajuan),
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

function snapshot(PengajuanCuti $pengajuan): array
{
    global $service;

    return $service->buatSnapshot(
        $pengajuan->id,
        userId($pengajuan)
    );
}

function fixture(
    int $pegawaiId = 2
): PengajuanCuti {
    template();

    return submit(draft($pegawaiId));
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

function buatSurat(
    array $snapshot,
    array $attributes = []
): SuratPermohonanCuti {
    return SuratPermohonanCuti::create(array_replace(
        $snapshot,
        [
            'nomor_surat' => nomor($snapshot),
            'versi' => 1,
            'status_dokumen' => SuratPermohonanCuti::STATUS_FINAL,
            'token_verifikasi' => bin2hex(random_bytes(32)),
            'is_latest' => true,
            'diterbitkan_pada' => now(),
        ],
        $attributes
    ));
}

function nomor(array $snapshot): string
{
    return app(NomorSuratCutiService::class)->renderNomor(
        $snapshot['template_snapshot'],
        $snapshot['pengajuan_snapshot']
    );
}

function render(array $snapshot): array
{
    return app(DataSuratPermohonanCutiService::class)->siapkanData($snapshot, nomor($snapshot));
}

function persetujuanPertama(
    PengajuanCuti $pengajuan
): PersetujuanCuti {
    return $pengajuan->persetujuans()
        ->firstOrFail();
}

function detailPertama(
    PengajuanCuti $pengajuan
): DetailPengajuanCuti {
    return $pengajuan->details()
        ->where('dihitung_kuota', true)
        ->firstOrFail();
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

echo "\nPENGUJIAN RENDER PDF SURAT PERMOHONAN CUTI\n\n";

try {
    foreach ([2, 1, 10] as $pegawaiId) {
        $pegawai = Pegawai::findOrFail($pegawaiId);

        $ttd = $tandaTanganService->simpanDariCanvas(
            $pegawai->user_id,
            urlPng()
        );

        $idsTandaTangan[] = $ttd->id;
    }

    $renderer = app(RenderSuratPermohonanCutiService::class);

    foreach ([2, 1, 10] as $pegawaiId) {
        uji("Render snapshot pegawai $pegawaiId", function () use ($renderer, $pegawaiId) {
            $s = snapshot(fixture($pegawaiId));
            periksaPdf($renderer->renderSnapshot($s, nomor($s)));
        });
    }

    uji('Render surat tersimpan', function () use ($renderer) {
        $s = snapshot(fixture());
        periksaPdf($renderer->renderSurat(buatSurat($s)->fresh()));
    });

    uji('Surat belum tersimpan ditolak', function () use ($renderer) {
        ditolak(fn() => $renderer->renderSurat(new SuratPermohonanCuti()), RuntimeException::class);
    });

    uji('Nomor snapshot salah ditolak', function () use ($renderer) {
        $s = snapshot(fixture());
        ditolak(fn() => $renderer->renderSnapshot($s, 'SALAH'), RuntimeException::class);
    });

    foreach (['A4' => [595.28, 841.89], 'A5' => [419.53, 595.28], 'F4' => [595.28, 935.43], 'Letter' => [612, 792], 'Legal' => [612, 1008]] as $kertas => $dimensi) {
        foreach (['portrait', 'landscape'] as $orientasi) {
            uji("Kertas $kertas $orientasi", function () use ($renderer, $kertas, $dimensi, $orientasi) {
                $d = render(snapshot(fixture()));
                $d['pengaturan']['ukuran_kertas'] = $kertas;
                $d['pengaturan']['orientasi'] = $orientasi;
                $pdf = $renderer->renderData($d);
                periksaPdf($pdf);
                $target = $orientasi === 'portrait' ? $dimensi : array_reverse($dimensi);
                pastikan(preg_match_all('~/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([\d.]+)\s+([\d.]+)\s*\]~', $pdf, $m, PREG_SET_ORDER) > 0);
                foreach ($m as $box) {
                    pastikan(abs((float) $box[1] - $target[0]) < 0.1);
                    pastikan(abs((float) $box[2] - $target[1]) < 0.1);
                }
            });
        }
    }

    foreach (['DejaVu Sans', 'DejaVu Serif', 'Helvetica', 'Times', 'Courier'] as $font) {
        uji("Font $font", function () use ($renderer, $font) {
            $d = render(snapshot(fixture()));
            $d['pengaturan']['font_family'] = $font;
            periksaPdf($renderer->renderData($d));
        });
    }

    foreach ([true, false] as $logo) {
        uji('Logo ' . (int) $logo, function () use ($renderer, $logo) {
            $d = render(snapshot(fixture()));
            $d['perusahaan']['logo_data_uri'] = $logo ? urlPng(10) : null;
            periksaPdf($renderer->renderData($d));
        });
    }

    foreach ([true, false] as $aktif) {
        foreach ([true, false] as $tersedia) {
            uji('QR aktif=' . (int) $aktif . ' tersedia=' . (int) $tersedia, function () use ($renderer, $aktif, $tersedia) {
                $d = render(snapshot(fixture()));
                $d['pengaturan']['tampilkan_qr_code'] = $aktif;
                $d['verifikasi'] = ['qr_code_data_uri' => $tersedia ? urlPng(15) : null, 'url' => 'https://example.com/verifikasi'];
                periksaPdf($renderer->renderData($d));
            });
        }
    }

    foreach (['surat', 'perusahaan', 'pemohon', 'pengajuan', 'detail', 'tanda_tangan', 'pengaturan', 'verifikasi'] as $field) {
        uji("Field $field hilang", function () use ($renderer, $field) {
            $d = render(snapshot(fixture()));
            unset($d[$field]);
            ditolak(fn() => $renderer->renderData($d), RuntimeException::class, null, 'tidak lengkap');
        });
        uji("Field $field bukan array", function () use ($renderer, $field) {
            $d = render(snapshot(fixture()));
            $d[$field] = null;
            ditolak(fn() => $renderer->renderData($d), RuntimeException::class, null, 'tidak valid');
        });
    }

    foreach (['perusahaan.logo_data_uri', 'tanda_tangan.data_uri', 'verifikasi.qr_code_data_uri'] as $field) {
        uji("Resource $field hilang", function () use ($renderer, $field) {
            $d = render(snapshot(fixture()));
            [$bagian, $key] = explode('.', $field);
            unset($d[$bagian][$key]);
            ditolak(fn() => $renderer->renderData($d), RuntimeException::class, null, 'resource gambar');
        });
        foreach (['URL eksternal' => 'https://example.com/logo.png', 'path lokal' => 'file:///tmp/logo.png', 'base64 rusak' => 'data:image/png;base64,!!!!', 'base64 kosong' => 'data:image/png;base64,', 'bukan PNG' => 'data:image/png;base64,' . base64_encode('bukan gambar'), 'terlalu besar' => 'data:image/png;base64,' . base64_encode(str_repeat('x', 2097153))] as $nama => $nilai) {
            uji("$field menolak $nama", function () use ($renderer, $field, $nilai) {
                $d = render(snapshot(fixture()));
                data_set($d, $field, $nilai);
                ditolak(fn() => $renderer->renderData($d), RuntimeException::class, null, 'PDF tidak valid');
            });
        }
    }

    uji('Tanda tangan null ditolak', function () use ($renderer) {
        $d = render(snapshot(fixture()));
        $d['tanda_tangan']['data_uri'] = null;
        ditolak(fn() => $renderer->renderData($d), RuntimeException::class);
    });

    uji('Dimensi gambar melebihi batas', function () use ($renderer) {
        $d = render(snapshot(fixture()));
        $im = imagecreatetruecolor(2001, 10);
        ob_start();
        try {
            imagepng($im);
            $d['perusahaan']['logo_data_uri'] = 'data:image/png;base64,' . base64_encode(ob_get_contents());
        } finally {
            ob_end_clean();
            imagedestroy($im);
        }
        ditolak(fn() => $renderer->renderData($d), RuntimeException::class, null, 'Format gambar');
    });

    foreach (['ukuran_kertas' => 'B9', 'orientasi' => 'diagonal', 'font_family' => 'Tidak dikenal'] as $field => $nilai) {
        uji("Pengaturan $field ditolak", function () use ($renderer, $field, $nilai) {
            $d = render(snapshot(fixture()));
            $d['pengaturan'][$field] = $nilai;
            ditolak(fn() => $renderer->renderData($d), ValidationException::class);
        });
    }

    uji('Rendering historis tanpa query dan perubahan data', function () use ($renderer, $disk) {
        $p = fixture();
        $s = snapshot($p);
        $surat = buatSurat($s);
        $dataService = app(DataSuratPermohonanCutiService::class);
        $awal = $dataService->dariSurat($surat);
        $p->update(['alasan' => 'Alasan baru']);
        Pegawai::findOrFail($p->pegawai_id)->update(['nama' => 'Nama baru', 'status' => 'nonaktif']);
        TemplateSuratCuti::findOrFail($s['template_surat_cuti_id'])->update(['nama_perusahaan' => 'Perusahaan baru', 'is_active' => false]);
        TandaTanganPengguna::findOrFail($s['tanda_tangan_pemohon_id'])->update(['is_active' => false]);
        $surat = $surat->fresh();
        sama($awal, $dataService->dariSurat($surat));
        $db = keadaanDatabase();
        $files = keadaanStorage($disk);
        $connection = DB::connection();
        $logging = $connection->logging();
        $connection->flushQueryLog();
        $connection->enableQueryLog();
        try {
            periksaPdf($renderer->renderSurat($surat));
            periksaPdf($renderer->renderSnapshot($s, nomor($s)));
            periksaPdf($renderer->renderData($awal));
            sama(0, count($connection->getQueryLog()));
        } finally {
            $connection->flushQueryLog();
            if (!$logging) $connection->disableQueryLog();
        }
        sama($db, keadaanDatabase());
        sama($files, keadaanStorage($disk));
    });

    uji('A4 normal dan sampel visual', function () use ($renderer) {
        $d = render(snapshot(fixture()));
        $d['perusahaan']['logo_data_uri'] = urlPng(10);
        $pdf = $renderer->renderData($d);
        periksaPdf($pdf);
        $path = storage_path('framework/testing/render-visual-surat-cuti.pdf');
        sama(strlen($pdf), file_put_contents($path, $pdf));
        sama(hash('sha256', $pdf), hash_file('sha256', $path));
        echo "       Sampel visual: $path\n";
        sama(1, jumlahHalaman($pdf));
    });

    uji('Narasi panjang mendukung beberapa halaman', function () use ($renderer) {
        $d = render(snapshot(fixture()));
        $d['surat']['isi_pembuka'] = str_repeat("Paragraf pengujian surat permohonan cuti.\n", 100);
        $pdf = $renderer->renderData($d);
        periksaPdf($pdf);
        pastikan(jumlahHalaman($pdf) > 1);
    });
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
        $awal
    ) {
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
