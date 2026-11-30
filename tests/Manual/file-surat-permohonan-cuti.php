<?php

use App\Models\SuratPermohonanCuti;
use App\Services\Cuti\FileSuratPermohonanCutiService;
use App\Services\Cuti\ValidasiPdfCutiService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

if (!app()->environment(['local', 'testing'])) {
    throw new RuntimeException(
        'Pengujian hanya diperbolehkan pada environment local atau testing.'
    );
}

if (DB::transactionLevel() !== 0) {
    throw new RuntimeException(
        'Terdapat transaksi database yang masih aktif.'
    );
}

$pass = 0;
$fail = 0;

function sama(mixed $aktual, mixed $harapan): void
{
    if ($aktual !== $harapan) {
        throw new RuntimeException(
            'Hasil aktual tidak sesuai dengan hasil yang diharapkan.'
        );
    }
}

function ditolak(callable $callback, string $pesan): void
{
    try {
        $callback();
    } catch (RuntimeException $e) {
        sama($e->getMessage(), $pesan);

        return;
    }

    throw new RuntimeException(
        'Operasi seharusnya ditolak.'
    );
}

function uji(string $nama, callable $callback): void
{
    global $pass, $fail;

    try {
        $callback();

        $pass++;

        echo "[PASS] {$nama}" . PHP_EOL;
    } catch (Throwable $e) {
        $fail++;

        echo "[FAIL] {$nama}" . PHP_EOL;
        echo '       ' . $e->getMessage() . PHP_EOL;
    }
}

function keadaanDatabase(): array
{
    $tabel = [
        'jenis_cuti',
        'pengajuan_cuti',
        'detail_pengajuan_cuti',
        'kuota_cuti',
        'mutasi_kuota_cuti',
        'persetujuan_cuti',
        'surat_permohonan_cuti',
        'sk_cuti',
        'template_surat_cuti',
        'tanda_tangan_pengguna',
    ];

    $hasil = [];

    foreach ($tabel as $nama) {
        $hasil[$nama] = DB::table($nama)
            ->orderBy('id')
            ->get()
            ->toJson();
    }

    return $hasil;
}

function buatPdf(): string
{
    $dompdf = new \Dompdf\Dompdf();

    $dompdf->setPaper('a4', 'portrait');

    $dompdf->loadHtml(
        '<html><body><h1>Pengujian File Surat Permohonan Cuti</h1></body></html>',
        'UTF-8'
    );

    $dompdf->render();

    return $dompdf->output();
}

function buatModel(
    array $metadata,
    array $atribut = []
): SuratPermohonanCuti {
    $surat = new SuratPermohonanCuti();

    $surat->forceFill(array_replace([
        'id' => 999999,
        'pengajuan_cuti_id' => 999999,
        'versi' => 1,
        'status_dokumen' => SuratPermohonanCuti::STATUS_FINAL,
        'file_path' => $metadata['file_path'],
        'file_hash' => $metadata['file_hash'],
        'ukuran_file' => $metadata['ukuran_file'],
        'is_latest' => true,
        'diterbitkan_pada' => now(),
    ], $atribut));

    $surat->exists = true;

    return $surat;
}

$service = app(FileSuratPermohonanCutiService::class);

$databaseAwal = keadaanDatabase();

$asli = config('filesystems.disks.local');

$root = storage_path(
    'framework/testing/file-surat-' . Str::uuid()
);

$storageAwal = Storage::disk('local')
    ->exists(FileSuratPermohonanCutiService::DIREKTORI);

try {
    config([
        'filesystems.disks.local' => array_replace(
            $asli,
            ['root' => $root]
        ),
    ]);

    Storage::forgetDisk('local');

    $disk = Storage::disk('local');

    $binary = buatPdf();

    $metadata = $service->simpan(
        999999,
        1,
        $binary
    );

    $path = $metadata['file_path'];
    $hash = $metadata['file_hash'];
    $ukuran = $metadata['ukuran_file'];

    $baca = fn() => $service->bacaFile(
        $path,
        999999,
        1,
        $hash,
        $ukuran
    );

    uji('Metadata penyimpanan lengkap', function () use ($metadata) {
        sama(array_keys($metadata), [
            'file_path',
            'file_hash',
            'mime_type',
            'ukuran_file',
        ]);
    });

    uji('File PDF tersedia', function () use ($disk, $path) {
        sama($disk->fileExists($path), true);
    });

    uji('Hash penyimpanan sesuai binary', function () use ($hash, $binary) {
        sama($hash, hash('sha256', $binary));
    });

    uji('Ukuran penyimpanan sesuai binary', function () use ($ukuran, $binary) {
        sama($ukuran, strlen($binary));
    });

    uji('MIME type PDF valid', function () use ($metadata) {
        sama($metadata['mime_type'], 'application/pdf');
    });

    uji('Path penyimpanan valid', function () use ($service, $path) {
        $service->validasiPath($path, 999999, 1);
    });

    uji('Pembacaan menghasilkan binary identik', function () use ($baca, $binary) {
        sama($baca(), $binary);
    });

    uji('Penyimpanan kedua tidak menimpa file pertama', function () use (
        $service,
        $disk,
        $binary,
        $path
    ) {
        $kedua = $service->simpan(999999, 1, $binary);

        sama($kedua['file_path'] !== $path, true);
        sama($disk->get($path), $binary);
        sama($disk->get($kedua['file_path']), $binary);
    });

    uji('Penyimpanan versi kedua valid', function () use ($service, $binary) {
        $hasil = $service->simpan(999999, 2, $binary);

        $service->validasiPath(
            $hasil['file_path'],
            999999,
            2
        );
    });

    uji('Penyimpanan untuk pengajuan berbeda valid', function () use ($service, $binary) {
        $hasil = $service->simpan(999998, 1, $binary);

        $service->validasiPath(
            $hasil['file_path'],
            999998,
            1
        );
    });

    uji('Versi maksimum diterima', function () use ($service, $binary) {
        $versi = FileSuratPermohonanCutiService::MAKSIMAL_VERSI;

        $hasil = $service->simpan(999999, $versi, $binary);

        $service->validasiPath(
            $hasil['file_path'],
            999999,
            $versi
        );
    });

    foreach ([0, -1] as $id) {
        uji("ID pengajuan {$id} ditolak", function () use ($service, $binary, $id) {
            ditolak(
                fn() => $service->simpan($id, 1, $binary),
                'ID pengajuan cuti tidak valid.'
            );
        });
    }

    foreach ([0, -1, 4294967296] as $versi) {
        uji("Versi {$versi} ditolak", function () use ($service, $binary, $versi) {
            ditolak(
                fn() => $service->simpan(999999, $versi, $binary),
                'Versi surat permohonan cuti tidak valid.'
            );
        });
    }

    uji('ID pengajuan berbeda ditolak', function () use ($service, $path) {
        ditolak(
            fn() => $service->validasiPath($path, 999998, 1),
            'Path file surat permohonan cuti tidak valid.'
        );
    });

    uji('Versi berbeda ditolak', function () use ($service, $path) {
        ditolak(
            fn() => $service->validasiPath($path, 999999, 2),
            'Path file surat permohonan cuti tidak valid.'
        );
    });

    $uuid = '550e8400-e29b-41d4-a716-446655440000';

    $pathTidakValid = [
        'Path kosong' => '',
        'Path traversal' => "../{$path}",
        'Path traversal internal' => "cuti/surat-permohonan/999999/../999999/v1-{$uuid}.pdf",
        'Absolute path Unix' => "/{$path}",
        'Absolute path Windows' => "D:/{$path}",
        'Pemisah backslash' => str_replace('/', '\\', $path),
        'Ekstensi salah' => str_replace('.pdf', '.png', $path),
        'Ekstensi huruf besar' => str_replace('.pdf', '.PDF', $path),
        'UUID tidak valid' => 'cuti/surat-permohonan/999999/v1-invalid.pdf',
        'UUID bukan versi empat' => 'cuti/surat-permohonan/999999/v1-550e8400-e29b-11d4-a716-446655440000.pdf',
        'UUID variant tidak valid' => 'cuti/surat-permohonan/999999/v1-550e8400-e29b-41d4-0716-446655440000.pdf',
        'UUID huruf besar' => "cuti/surat-permohonan/999999/v1-" . strtoupper($uuid) . '.pdf',
        'ID dengan nol di depan' => "cuti/surat-permohonan/0999999/v1-{$uuid}.pdf",
        'Versi dengan nol di depan' => "cuti/surat-permohonan/999999/v01-{$uuid}.pdf",
        'Path dengan query string' => "{$path}?download=1",
        'Path dengan newline' => "{$path}\n",
    ];

    foreach ($pathTidakValid as $nama => $nilai) {
        uji("{$nama} ditolak", function () use ($service, $nilai) {
            ditolak(
                fn() => $service->validasiPath($nilai, 999999, 1),
                'Path file surat permohonan cuti tidak valid.'
            );
        });
    }

    uji('Binary kosong ditolak', function () use ($service) {
        ditolak(
            fn() => $service->simpan(999999, 1, ''),
            'Binary PDF tidak boleh kosong.'
        );
    });

    uji('Binary bukan PDF ditolak', function () use ($service) {
        ditolak(
            fn() => $service->simpan(999999, 1, 'Bukan PDF'),
            'Header file PDF tidak valid.'
        );
    });

    uji('Binary melebihi batas ditolak', function () use ($service, $binary) {
        $besar = str_pad(
            $binary,
            ValidasiPdfCutiService::MAKSIMAL_BYTE + 1,
            ' '
        );

        ditolak(
            fn() => $service->simpan(999999, 1, $besar),
            'Ukuran file PDF melebihi batas maksimal 10 MiB.'
        );
    });

    uji('Penyimpanan tepat batas 10 MiB berhasil', function () use ($service, $binary) {
        $besar = str_pad(
            $binary,
            ValidasiPdfCutiService::MAKSIMAL_BYTE,
            ' '
        );

        $hasil = $service->simpan(999999, 3, $besar);

        sama(
            $hasil['ukuran_file'],
            ValidasiPdfCutiService::MAKSIMAL_BYTE
        );

        sama(
            $service->bacaFile(
                $hasil['file_path'],
                999999,
                3,
                $hasil['file_hash'],
                $hasil['ukuran_file']
            ),
            $besar
        );
    });

    uji('Binary tidak valid tidak menambah file', function () use ($service, $disk) {
        $awal = $disk->allFiles(
            FileSuratPermohonanCutiService::DIREKTORI
        );

        ditolak(
            fn() => $service->simpan(999999, 1, 'Invalid'),
            'Header file PDF tidak valid.'
        );

        $akhir = $disk->allFiles(
            FileSuratPermohonanCutiService::DIREKTORI
        );

        sort($awal);
        sort($akhir);

        sama($akhir, $awal);
    });

    foreach (
        [
            'Hash kosong' => '',
            'Hash terlalu pendek' => str_repeat('a', 63),
            'Hash terlalu panjang' => str_repeat('a', 65),
            'Hash bukan hexadecimal' => str_repeat('z', 64),
            'Hash huruf besar' => str_repeat('A', 64),
        ] as $nama => $hashSalah
    ) {
        uji("{$nama} ditolak", function () use (
            $service,
            $path,
            $ukuran,
            $hashSalah
        ) {
            ditolak(
                fn() => $service->bacaFile(
                    $path,
                    999999,
                    1,
                    $hashSalah,
                    $ukuran
                ),
                'Hash file surat permohonan cuti tidak valid.'
            );
        });
    }

    foreach ([0, -1, 10485761] as $ukuranSalah) {
        uji("Metadata ukuran {$ukuranSalah} ditolak", function () use (
            $service,
            $path,
            $hash,
            $ukuranSalah
        ) {
            ditolak(
                fn() => $service->bacaFile(
                    $path,
                    999999,
                    1,
                    $hash,
                    $ukuranSalah
                ),
                'Ukuran metadata surat permohonan cuti tidak valid.'
            );
        });
    }

    uji('Metadata ukuran berbeda ditolak', function () use (
        $service,
        $path,
        $hash,
        $ukuran
    ) {
        ditolak(
            fn() => $service->bacaFile(
                $path,
                999999,
                1,
                $hash,
                $ukuran + 1
            ),
            'Ukuran file surat permohonan cuti tidak sesuai dengan metadata.'
        );
    });

    uji('Hash valid tetapi berbeda ditolak', function () use (
        $service,
        $path,
        $ukuran
    ) {
        ditolak(
            fn() => $service->bacaFile(
                $path,
                999999,
                1,
                str_repeat('0', 64),
                $ukuran
            ),
            'Integritas file PDF tidak sesuai dengan metadata.'
        );
    });

    uji('File tidak ditemukan ditolak', function () use (
        $service,
        $hash,
        $ukuran
    ) {
        $hilang = sprintf(
            'cuti/surat-permohonan/999999/v1-%s.pdf',
            Str::uuid()
        );

        ditolak(
            fn() => $service->bacaFile(
                $hilang,
                999999,
                1,
                $hash,
                $ukuran
            ),
            'File surat permohonan cuti tidak ditemukan.'
        );
    });

    uji('File kosong ditolak', function () use (
        $disk,
        $path,
        $binary,
        $baca
    ) {
        try {
            sama($disk->put($path, ''), true);

            ditolak(
                $baca,
                'Ukuran file surat permohonan cuti tersimpan tidak valid.'
            );
        } finally {
            sama($disk->put($path, $binary), true);
        }
    });

    uji('File tersimpan melebihi batas ditolak', function () use (
        $disk,
        $path,
        $binary,
        $baca
    ) {
        try {
            $besar = str_repeat(
                'x',
                ValidasiPdfCutiService::MAKSIMAL_BYTE + 1
            );

            sama($disk->put($path, $besar), true);

            ditolak(
                $baca,
                'Ukuran file surat permohonan cuti tersimpan tidak valid.'
            );
        } finally {
            sama($disk->put($path, $binary), true);
        }
    });

    uji('File terpotong ditolak', function () use (
        $disk,
        $path,
        $binary,
        $baca
    ) {
        try {
            sama(
                $disk->put($path, substr($binary, 0, -1)),
                true
            );

            ditolak(
                $baca,
                'Ukuran file surat permohonan cuti tidak sesuai dengan metadata.'
            );
        } finally {
            sama($disk->put($path, $binary), true);
        }
    });

    uji('File bertambah ukuran ditolak', function () use (
        $disk,
        $path,
        $binary,
        $baca
    ) {
        try {
            sama($disk->put($path, $binary . ' '), true);

            ditolak(
                $baca,
                'Ukuran file surat permohonan cuti tidak sesuai dengan metadata.'
            );
        } finally {
            sama($disk->put($path, $binary), true);
        }
    });

    uji('Perubahan binary dengan ukuran sama ditolak', function () use (
        $disk,
        $path,
        $binary,
        $baca
    ) {
        try {
            $rusak = $binary;

            $rusak[20] = chr(
                ord($rusak[20]) ^ 1
            );

            sama(strlen($rusak), strlen($binary));

            sama($disk->put($path, $rusak), true);

            ditolak(
                $baca,
                'Integritas file PDF tidak sesuai dengan metadata.'
            );
        } finally {
            sama($disk->put($path, $binary), true);
        }
    });

    uji('Binary rusak dengan hash sesuai tetap ditolak', function () use (
        $service,
        $disk,
        $path,
        $binary
    ) {
        try {
            $rusak = str_repeat('x', strlen($binary));

            sama($disk->put($path, $rusak), true);

            ditolak(
                fn() => $service->bacaFile(
                    $path,
                    999999,
                    1,
                    hash('sha256', $rusak),
                    strlen($rusak)
                ),
                'Header file PDF tidak valid.'
            );
        } finally {
            sama($disk->put($path, $binary), true);
        }
    });

    uji('Verifikasi integritas benar menghasilkan true', function () use (
        $service,
        $path,
        $hash,
        $ukuran
    ) {
        sama(
            $service->verifikasiIntegritas(
                $path,
                999999,
                1,
                $hash,
                $ukuran
            ),
            true
        );
    });

    uji('Verifikasi hash salah menghasilkan false', function () use (
        $service,
        $path,
        $ukuran
    ) {
        sama(
            $service->verifikasiIntegritas(
                $path,
                999999,
                1,
                str_repeat('0', 64),
                $ukuran
            ),
            false
        );
    });

    uji('Verifikasi path salah menghasilkan false', function () use (
        $service,
        $path,
        $hash,
        $ukuran
    ) {
        sama(
            $service->verifikasiIntegritas(
                $path,
                999998,
                1,
                $hash,
                $ukuran
            ),
            false
        );
    });

    uji('Verifikasi ukuran salah menghasilkan false', function () use (
        $service,
        $path,
        $hash,
        $ukuran
    ) {
        sama(
            $service->verifikasiIntegritas(
                $path,
                999999,
                1,
                $hash,
                $ukuran + 1
            ),
            false
        );
    });

    uji('Verifikasi file hilang menghasilkan false', function () use (
        $service,
        $hash,
        $ukuran
    ) {
        $hilang = sprintf(
            'cuti/surat-permohonan/999999/v1-%s.pdf',
            Str::uuid()
        );

        sama(
            $service->verifikasiIntegritas(
                $hilang,
                999999,
                1,
                $hash,
                $ukuran
            ),
            false
        );
    });

    uji('Pembacaan model surat final berhasil', function () use (
        $service,
        $metadata,
        $binary
    ) {
        sama(
            $service->bacaSurat(buatModel($metadata)),
            $binary
        );
    });

    uji('Pembacaan model surat historis berhasil', function () use (
        $service,
        $metadata,
        $binary
    ) {
        $surat = buatModel($metadata, [
            'status_dokumen' => SuratPermohonanCuti::STATUS_SUPERSEDED,
            'is_latest' => false,
        ]);

        sama($service->bacaSurat($surat), $binary);
    });

    uji('Pembacaan model preview dengan file berhasil', function () use (
        $service,
        $metadata,
        $binary
    ) {
        $surat = buatModel($metadata, [
            'status_dokumen' => SuratPermohonanCuti::STATUS_PREVIEW,
            'is_latest' => false,
            'diterbitkan_pada' => null,
        ]);

        sama($service->bacaSurat($surat), $binary);
    });

    uji('Model belum tersimpan ditolak', function () use ($service, $metadata) {
        $surat = buatModel($metadata);

        $surat->exists = false;

        ditolak(
            fn() => $service->bacaSurat($surat),
            'Record surat permohonan cuti belum tersimpan.'
        );
    });

    uji('Model tanpa primary key ditolak', function () use ($service, $metadata) {
        $surat = buatModel($metadata, ['id' => null]);

        ditolak(
            fn() => $service->bacaSurat($surat),
            'Record surat permohonan cuti belum tersimpan.'
        );
    });

    foreach (
        [
            'file_path' => null,
            'file_hash' => null,
            'ukuran_file' => null,
        ] as $field => $nilai
    ) {
        uji("Model tanpa {$field} ditolak", function () use (
            $service,
            $metadata,
            $field,
            $nilai
        ) {
            $surat = buatModel(
                $metadata,
                [$field => $nilai]
            );

            ditolak(
                fn() => $service->bacaSurat($surat),
                'Metadata file surat permohonan cuti belum lengkap.'
            );
        });
    }

    uji('Model dengan ID pengajuan berbeda ditolak', function () use (
        $service,
        $metadata
    ) {
        $surat = buatModel($metadata, [
            'pengajuan_cuti_id' => 999998,
        ]);

        ditolak(
            fn() => $service->bacaSurat($surat),
            'Path file surat permohonan cuti tidak valid.'
        );
    });

    uji('Model dengan versi berbeda ditolak', function () use (
        $service,
        $metadata
    ) {
        $surat = buatModel($metadata, ['versi' => 2]);

        ditolak(
            fn() => $service->bacaSurat($surat),
            'Path file surat permohonan cuti tidak valid.'
        );
    });

    uji('Pembacaan model tidak menjalankan query database', function () use (
        $service,
        $metadata,
        $binary
    ) {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            sama(
                $service->bacaSurat(buatModel($metadata)),
                $binary
            );

            sama(count(DB::getQueryLog()), 0);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    });

    uji('File asli tetap dapat dibaca setelah pengujian', function () use (
        $baca,
        $binary
    ) {
        sama($baca(), $binary);
    });

    uji('Database tidak mengalami perubahan', function () use ($databaseAwal) {
        sama(keadaanDatabase(), $databaseAwal);
    });

    uji('Tidak terdapat transaksi database aktif', function () {
        sama(DB::transactionLevel(), 0);
    });
} catch (Throwable $e) {
    $fail++;

    echo '[FAIL] Persiapan atau pelaksanaan pengujian' . PHP_EOL;
    echo '       ' . $e->getMessage() . PHP_EOL;
} finally {
    uji('Direktori pengujian berhasil dibersihkan', function () use ($root) {
        if (is_dir($root)) {
            sama(File::deleteDirectory($root), true);
        }

        sama(is_dir($root), false);
    });

    config(['filesystems.disks.local' => $asli]);

    Storage::forgetDisk('local');

    uji('Konfigurasi filesystem berhasil dikembalikan', function () use ($asli) {
        sama(config('filesystems.disks.local'), $asli);
    });

    uji('Private storage utama tidak berubah keberadaannya', function () use ($storageAwal) {
        sama(
            Storage::disk('local')->exists(
                FileSuratPermohonanCutiService::DIREKTORI
            ),
            $storageAwal
        );
    });

    uji('Database tetap tidak berubah setelah pembersihan', function () use ($databaseAwal) {
        sama(keadaanDatabase(), $databaseAwal);
    });

    uji('Transaction level akhir tetap nol', function () {
        sama(DB::transactionLevel(), 0);
    });
}

echo PHP_EOL;
echo str_repeat('=', 60) . PHP_EOL;
echo 'HASIL PENGUJIAN FILE SURAT PERMOHONAN CUTI' . PHP_EOL;
echo str_repeat('=', 60) . PHP_EOL;
echo 'Total pengujian : ' . ($pass + $fail) . PHP_EOL;
echo 'PASS            : ' . $pass . PHP_EOL;
echo 'FAIL            : ' . $fail . PHP_EOL;

exit($fail === 0 ? 0 : 1);