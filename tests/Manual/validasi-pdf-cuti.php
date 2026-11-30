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
use App\Services\Cuti\ValidasiPdfCutiService;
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
    'framework/testing/validasi-pdf-' . Str::uuid()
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

echo "\nPENGUJIAN VALIDASI PDF CUTI\n\n";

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

    $validator = app(ValidasiPdfCutiService::class);
    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml('<html><body>Pengujian PDF</body></html>');
    $dompdf->render();
    $pdf = $dompdf->output();
    $hash = hash('sha256', $pdf);
    $size = strlen($pdf);

    uji('Binary DomPDF valid', function () use ($validator, $pdf) {
        $validator->validasiBinary($pdf);
    });

    uji('Metadata tepat', function () use ($validator, $pdf, $hash, $size) {
        sama(['file_hash' => $hash, 'mime_type' => 'application/pdf', 'ukuran_file' => $size], $validator->metadata($pdf));
    });

    uji('Integritas valid', function () use ($validator, $pdf, $hash, $size) {
        $validator->verifikasiIntegritas($pdf, $hash, $size);
    });

    foreach (['1.0', '1.1', '1.2', '1.3', '1.4', '1.5', '1.6', '1.7', '2.0'] as $versi) {
        uji("Header $versi", function () use ($validator, $pdf, $versi) {
            $validator->validasiBinary(substr_replace($pdf, $versi, 5, 3));
        });
    }

    foreach (['1.8', '2.1', '3.0', 'abc'] as $versi) {
        uji("Header $versi ditolak", function () use ($validator, $pdf, $versi) {
            ditolak(fn() => $validator->validasiBinary(substr_replace($pdf, $versi, 5, 3)), RuntimeException::class, null, 'Header file PDF tidak valid.');
        });
    }

    foreach (["\n", "\r", "\r\n"] as $i => $ending) {
        uji("Line ending header $i", function () use ($validator, $pdf, $ending) {
            $validator->validasiBinary(substr_replace($pdf, $ending, 8, 1));
        });
    }

    foreach (['' => 'Binary PDF tidak boleh kosong.', 'Bukan PDF' => 'Header file PDF tidak valid.', ' ' . $pdf => 'Header file PDF tidak valid.', substr_replace($pdf, 'X', 8, 1) => 'Header file PDF tidak valid.', str_replace('%%EOF', '%%END', $pdf) => 'Penanda akhir file PDF tidak valid.', $pdf . 'X' => 'Penanda akhir file PDF tidak valid.'] as $input => $pesan) {
        uji('Binary ditolak: ' . $pesan, function () use ($validator, $input, $pesan) {
            ditolak(fn() => $validator->validasiBinary($input), RuntimeException::class, null, $pesan);
        });
    }

    foreach (['', " \t\r\n", "\r", "\n"] as $i => $ending) {
        uji("EOF whitespace $i", function () use ($validator, $pdf, $ending) {
            $validator->validasiBinary(rtrim($pdf) . $ending);
        });
    }

    uji('Batas tepat 10 MiB', function () use ($validator, $pdf) {
        $padded = $pdf . str_repeat(' ', $validator::MAKSIMAL_BYTE - strlen($pdf));
        sama($validator::MAKSIMAL_BYTE, $validator->metadata($padded)['ukuran_file']);
    });

    uji('Melebihi batas satu byte', function () use ($validator, $pdf) {
        $padded = $pdf . str_repeat(' ', $validator::MAKSIMAL_BYTE - strlen($pdf) + 1);
        ditolak(fn() => $validator->validasiBinary($padded), RuntimeException::class, null, 'Ukuran file PDF melebihi batas');
    });

    foreach (['', str_repeat('a', 63), str_repeat('a', 65), str_repeat('A', 64), str_repeat('g', 64)] as $i => $invalid) {
        uji("Format hash ditolak $i", function () use ($validator, $pdf, $invalid, $size) {
            ditolak(fn() => $validator->verifikasiIntegritas($pdf, $invalid, $size), RuntimeException::class, null, 'Hash file PDF tidak valid.');
        });
    }

    foreach ([0, -1, $validator::MAKSIMAL_BYTE + 1] as $invalid) {
        uji("Ukuran metadata ditolak $invalid", function () use ($validator, $pdf, $hash, $invalid) {
            ditolak(fn() => $validator->verifikasiIntegritas($pdf, $hash, $invalid), RuntimeException::class, null, 'Ukuran metadata file PDF tidak valid.');
        });
    }

    foreach ([$size - 1, $size + 1] as $invalid) {
        uji("Ukuran berbeda $invalid", function () use ($validator, $pdf, $hash, $invalid) {
            ditolak(fn() => $validator->verifikasiIntegritas($pdf, $hash, $invalid), RuntimeException::class, null, 'Ukuran file PDF tidak sesuai dengan metadata.');
        });
    }

    uji('Perubahan satu byte terdeteksi', function () use ($validator, $pdf, $hash, $size) {
        $changed = substr_replace($pdf, '6', 7, 1);
        sama($size, strlen($changed));
        ditolak(fn() => $validator->verifikasiIntegritas($changed, $hash, $size), RuntimeException::class, null, 'Integritas file PDF tidak sesuai dengan metadata.');
    });

    uji('Hash benar tidak meloloskan binary salah', function () use ($validator) {
        $invalid = 'Bukan PDF';
        ditolak(fn() => $validator->verifikasiIntegritas($invalid, hash('sha256', $invalid), strlen($invalid)), RuntimeException::class, null, 'Header file PDF tidak valid.');
    });

    foreach ([2, 1, 10] as $pegawaiId) {
        uji("Metadata snapshot pegawai $pegawaiId", function () use ($renderer, $validator, $pegawaiId, $disk) {
            $s = snapshot(fixture($pegawaiId));
            $binary = $renderer->renderSnapshot($s, nomor($s));
            $db = keadaanDatabase();
            $files = keadaanStorage($disk);
            DB::enableQueryLog();
            DB::flushQueryLog();
            try {
                $m = $validator->metadata($binary);
                $validator->validasiBinary($binary);
                $validator->verifikasiIntegritas($binary, $m['file_hash'], $m['ukuran_file']);
                sama([], DB::getQueryLog());
            } finally {
                DB::disableQueryLog();
                DB::flushQueryLog();
            }
            sama($db, keadaanDatabase());
            sama($files, keadaanStorage($disk));
        });
    }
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
