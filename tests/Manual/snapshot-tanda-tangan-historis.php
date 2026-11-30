<?php

use App\Models\Pegawai;
use App\Models\TandaTanganPengguna;
use App\Services\Cuti\SnapshotTandaTanganCutiService;
use App\Services\Cuti\TandaTanganPenggunaService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

if (!app()->environment(['local', 'testing'])) {
    throw new RuntimeException(
        'Pengujian hanya boleh dijalankan pada lingkungan local atau testing.'
    );
}

if (DB::transactionLevel() !== 0) {
    throw new RuntimeException(
        'Pengujian membutuhkan transaction level nol.'
    );
}

if (TandaTanganPengguna::count() !== 0) {
    throw new RuntimeException(
        'Tabel tanda tangan pengguna harus kosong sebelum pengujian.'
    );
}

$pegawai = Pegawai::query()->findOrFail(2);

$userId = (int) $pegawai->user_id;

$statusAwal = $pegawai->status;

if ($statusAwal !== 'aktif') {
    throw new RuntimeException(
        'Pegawai pengujian harus berstatus aktif.'
    );
}

$service = app(SnapshotTandaTanganCutiService::class);

$tandaTanganService = app(TandaTanganPenggunaService::class);

$configAwal = config('filesystems.disks.local');

$rootSementara = storage_path(
    'framework/testing/tanda-tangan-historis-' . Str::uuid()
);

$total = 0;
$pass = 0;
$fail = 0;

function sama(mixed $aktual, mixed $diharapkan): void
{
    if ($aktual !== $diharapkan) {
        throw new RuntimeException(
            'Nilai aktual tidak sesuai dengan nilai yang diharapkan.'
        );
    }
}

function pastikan(bool $kondisi): void
{
    if (!$kondisi) {
        throw new RuntimeException(
            'Kondisi pengujian tidak terpenuhi.'
        );
    }
}

function ditolak(
    callable $callback,
    string $pesan
): void {
    try {
        $callback();
    } catch (RuntimeException $e) {
        if (!str_contains($e->getMessage(), $pesan)) {
            throw new RuntimeException(
                'Pesan exception tidak sesuai: ' . $e->getMessage()
            );
        }

        return;
    }

    throw new RuntimeException(
        'Operasi seharusnya ditolak.'
    );
}

function uji(
    string $nama,
    callable $callback
): void {
    global $total, $pass, $fail;

    $total++;

    try {
        $callback();

        $pass++;

        echo "[PASS] {$nama}" . PHP_EOL;
    } catch (Throwable $e) {
        $fail++;

        echo "[FAIL] {$nama}" . PHP_EOL;
        echo '       ' . get_class($e) . ': '
            . $e->getMessage() . PHP_EOL;
    }
}

function buatPng(
    int $variasi = 1,
    int $lebar = 600,
    int $tinggi = 250
): string {
    $gambar = imagecreatetruecolor(
        $lebar,
        $tinggi
    );

    if ($gambar === false) {
        throw new RuntimeException(
            'Gagal membuat gambar pengujian.'
        );
    }

    imagealphablending($gambar, false);
    imagesavealpha($gambar, true);

    $transparan = imagecolorallocatealpha(
        $gambar,
        255,
        255,
        255,
        127
    );

    imagefill($gambar, 0, 0, $transparan);

    imagealphablending($gambar, true);

    $hitam = imagecolorallocate(
        $gambar,
        0,
        0,
        0
    );

    imagesetthickness($gambar, 4);

    imageline(
        $gambar,
        20,
        30,
        $lebar - 20,
        $tinggi - 30,
        $hitam
    );

    imageline(
        $gambar,
        20,
        $tinggi - 30,
        $lebar - 20,
        30 + $variasi * 10,
        $hitam
    );

    ob_start();

    try {
        $berhasil = imagepng(
            $gambar,
            null,
            6
        );

        $bytes = ob_get_contents();
    } finally {
        ob_end_clean();

        imagedestroy($gambar);
    }

    if (
        !$berhasil
        || !is_string($bytes)
        || $bytes === ''
    ) {
        throw new RuntimeException(
            'Gagal menghasilkan PNG pengujian.'
        );
    }

    return $bytes;
}

function urlPng(string $bytes): string
{
    return 'data:image/png;base64,'
        . base64_encode($bytes);
}

function ubah(
    array $snapshot,
    array $perubahan
): array {
    return array_replace(
        $snapshot,
        $perubahan
    );
}

function keadaanDatabase(): array
{
    return [
        'tanda_tangan' => TandaTanganPengguna::query()
            ->orderBy('id')
            ->get()
            ->map(fn($model) => $model->getAttributes())
            ->all(),

        'pegawai' => Pegawai::query()
            ->orderBy('id')
            ->get()
            ->map(fn($model) => $model->getAttributes())
            ->all(),
    ];
}

function keadaanStorage(): array
{
    $disk = Storage::disk('local');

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

function denganFileSementara(
    array $snapshot,
    string $bytes,
    callable $callback
): void {
    $disk = Storage::disk('local');

    $path = $snapshot['file_path'];

    $asli = $disk->get($path);

    pastikan(is_string($asli));

    try {
        pastikan($disk->put($path, $bytes));

        $callback();
    } finally {
        pastikan($disk->put($path, $asli));
    }
}

echo PHP_EOL;
echo 'PENGUJIAN SNAPSHOT TANDA TANGAN HISTORIS';
echo PHP_EOL . PHP_EOL;

try {
    config([
        'filesystems.disks.local' => array_replace(
            $configAwal,
            ['root' => $rootSementara]
        ),
    ]);

    Storage::forgetDisk('local');

    $disk = Storage::disk('local');

    $tandaTangan1 = $tandaTanganService
        ->simpanDariCanvas(
            $userId,
            urlPng(buatPng(1))
        );

    $id1 = (int) $tandaTangan1->getKey();

    $snapshot1 = $tandaTanganService
        ->buatSnapshot($userId, $id1);

    $bytes1 = $disk->get(
        $snapshot1['file_path']
    );

    pastikan(is_string($bytes1));

    uji('Snapshot aktif memiliki metadata valid', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        $service->validasiSnapshot(
            $snapshot1,
            $userId,
            $id1
        );
    });

    uji('Pembacaan tanda tangan aktif sesuai binary asli', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1,
        $bytes1
    ) {
        sama(
            $service->bacaFileSnapshot(
                $snapshot1,
                $userId,
                $id1
            ),
            $bytes1
        );
    });

    uji('Data URI tanda tangan aktif sesuai binary asli', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1,
        $bytes1
    ) {
        sama(
            $service->dataUriSnapshot(
                $snapshot1,
                $userId,
                $id1
            ),
            urlPng($bytes1)
        );
    });

    $tandaTangan2 = $tandaTanganService
        ->gantiDariCanvas(
            $userId,
            urlPng(buatPng(2))
        );

    $id2 = (int) $tandaTangan2->getKey();

    $snapshot2 = $tandaTanganService
        ->buatSnapshot($userId, $id2);

    $bytes2 = $disk->get(
        $snapshot2['file_path']
    );

    pastikan(is_string($bytes2));

    uji('Penggantian menghasilkan versi tanda tangan baru', function () use (
        $snapshot1,
        $snapshot2,
        $id1,
        $id2
    ) {
        sama(
            $snapshot2['versi'],
            $snapshot1['versi'] + 1
        );

        pastikan($id1 !== $id2);

        pastikan(
            $snapshot1['file_path']
                !== $snapshot2['file_path']
        );

        pastikan(
            $snapshot1['file_hash']
                !== $snapshot2['file_hash']
        );
    });

    uji('Tanda tangan versi lama sudah nonaktif', function () use (
        $id1
    ) {
        sama(
            TandaTanganPengguna::findOrFail($id1)
                ->is_active,
            false
        );
    });

    uji('Tanda tangan historis tetap dapat dibaca setelah penggantian', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1,
        $bytes1
    ) {
        sama(
            $service->bacaFileSnapshot(
                $snapshot1,
                $userId,
                $id1
            ),
            $bytes1
        );
    });

    uji('Versi tanda tangan terbaru dapat dibaca', function () use (
        $service,
        $snapshot2,
        $userId,
        $id2,
        $bytes2
    ) {
        sama(
            $service->bacaFileSnapshot(
                $snapshot2,
                $userId,
                $id2
            ),
            $bytes2
        );
    });

    uji('Data URI versi lama tetap menggunakan binary asli', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1,
        $bytes1
    ) {
        sama(
            $service->dataUriSnapshot(
                $snapshot1,
                $userId,
                $id1
            ),
            urlPng($bytes1)
        );
    });

    uji('Snapshot lama tidak berubah setelah penggantian tanda tangan', function () use (
        $snapshot1,
        $bytes1,
        $disk
    ) {
        sama(
            $disk->get($snapshot1['file_path']),
            $bytes1
        );

        sama(
            hash('sha256', $bytes1),
            $snapshot1['file_hash']
        );
    });

    uji('Tanda tangan historis dapat dibaca saat pegawai nonaktif', function () use (
        $pegawai,
        $service,
        $snapshot1,
        $userId,
        $id1,
        $bytes1
    ) {
        DB::beginTransaction();

        try {
            pastikan(
                $pegawai->update([
                    'status' => 'nonaktif',
                ])
            );

            sama(
                $pegawai->fresh()->status,
                'nonaktif'
            );

            sama(
                $service->bacaFileSnapshot(
                    $snapshot1,
                    $userId,
                    $id1
                ),
                $bytes1
            );
        } finally {
            DB::rollBack();

            $pegawai->refresh();
        }
    });

    uji('Data URI tetap tersedia saat pegawai nonaktif', function () use (
        $pegawai,
        $service,
        $snapshot1,
        $userId,
        $id1,
        $bytes1
    ) {
        DB::beginTransaction();

        try {
            pastikan(
                $pegawai->update([
                    'status' => 'nonaktif',
                ])
            );

            sama(
                $service->dataUriSnapshot(
                    $snapshot1,
                    $userId,
                    $id1
                ),
                urlPng($bytes1)
            );
        } finally {
            DB::rollBack();

            $pegawai->refresh();
        }
    });

    uji('Pembacaan snapshot tidak memerlukan transaksi', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        sama(DB::transactionLevel(), 0);

        $service->bacaFileSnapshot(
            $snapshot1,
            $userId,
            $id1
        );

        sama(DB::transactionLevel(), 0);
    });

    uji('Pembacaan snapshot tidak melakukan query database', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        $connection = DB::connection();

        $loggingAwal = $connection->logging();

        $connection->flushQueryLog();

        $connection->enableQueryLog();

        try {
            $service->bacaFileSnapshot(
                $snapshot1,
                $userId,
                $id1
            );

            $service->dataUriSnapshot(
                $snapshot1,
                $userId,
                $id1
            );

            sama(
                count($connection->getQueryLog()),
                0
            );
        } finally {
            $connection->flushQueryLog();

            if (!$loggingAwal) {
                $connection->disableQueryLog();
            }
        }
    });

    uji('Pembacaan tidak mengubah database dan storage', function () use (
        $service,
        $snapshot1,
        $snapshot2,
        $userId,
        $id1,
        $id2
    ) {
        $databaseAwal = keadaanDatabase();

        $storageAwal = keadaanStorage();

        $service->validasiSnapshot(
            $snapshot1,
            $userId,
            $id1
        );

        $service->bacaFileSnapshot(
            $snapshot1,
            $userId,
            $id1
        );

        $service->dataUriSnapshot(
            $snapshot2,
            $userId,
            $id2
        );

        sama(
            keadaanDatabase(),
            $databaseAwal
        );

        sama(
            keadaanStorage(),
            $storageAwal
        );
    });

    foreach (array_keys($snapshot1) as $field) {
        uji(
            "Snapshot tanpa field {$field} ditolak",
            function () use (
                $service,
                $snapshot1,
                $userId,
                $id1,
                $field
            ) {
                $invalid = $snapshot1;

                unset($invalid[$field]);

                ditolak(
                    fn() => $service->validasiSnapshot(
                        $invalid,
                        $userId,
                        $id1
                    ),
                    'tidak lengkap'
                );
            }
        );
    }

    $kasusMetadata = [
        [
            'User ID snapshot berupa string ditolak',
            ['user_id' => (string) $userId],
            'Identitas snapshot',
        ],
        [
            'ID tanda tangan berupa string ditolak',
            ['tanda_tangan_id' => (string) $id1],
            'Identitas snapshot',
        ],
        [
            'Versi nol ditolak',
            ['versi' => 0],
            'Versi snapshot',
        ],
        [
            'Versi negatif ditolak',
            ['versi' => -1],
            'Versi snapshot',
        ],
        [
            'Versi berupa string ditolak',
            ['versi' => '1'],
            'Versi snapshot',
        ],
        [
            'Versi melebihi batas unsigned integer ditolak',
            ['versi' => 4294967296],
            'Versi snapshot',
        ],
        [
            'Metode tidak dikenal ditolak',
            ['metode' => 'lainnya'],
            'Metode snapshot',
        ],
        [
            'MIME metadata JPEG ditolak',
            ['mime_type' => 'image/jpeg'],
            'MIME type snapshot',
        ],
        [
            'Hash terlalu pendek ditolak',
            ['file_hash' => str_repeat('a', 63)],
            'Hash snapshot',
        ],
        [
            'Hash terlalu panjang ditolak',
            ['file_hash' => str_repeat('a', 65)],
            'Hash snapshot',
        ],
        [
            'Hash karakter nonheksadesimal ditolak',
            ['file_hash' => str_repeat('z', 64)],
            'Hash snapshot',
        ],
        [
            'Hash huruf kapital ditolak',
            ['file_hash' => str_repeat('A', 64)],
            'Hash snapshot',
        ],
        [
            'Ukuran nol ditolak',
            ['ukuran_file' => 0],
            'Ukuran snapshot',
        ],
        [
            'Ukuran negatif ditolak',
            ['ukuran_file' => -1],
            'Ukuran snapshot',
        ],
        [
            'Ukuran berupa string ditolak',
            ['ukuran_file' => '1024'],
            'Ukuran snapshot',
        ],
        [
            'Ukuran melebihi 2 MB ditolak',
            ['ukuran_file' => 2097153],
            'Ukuran snapshot',
        ],
        [
            'Lebar di bawah batas ditolak',
            ['lebar' => 99],
            'Dimensi snapshot',
        ],
        [
            'Tinggi di bawah batas ditolak',
            ['tinggi' => 49],
            'Dimensi snapshot',
        ],
        [
            'Lebar melebihi batas ditolak',
            ['lebar' => 2001],
            'Dimensi snapshot',
        ],
        [
            'Tinggi melebihi batas ditolak',
            ['tinggi' => 2001],
            'Dimensi snapshot',
        ],
        [
            'Dimensi berupa string ditolak',
            ['lebar' => '600'],
            'Dimensi snapshot',
        ],
        [
            'Waktu snapshot kosong ditolak',
            ['snapshot_pada' => ''],
            'Waktu snapshot',
        ],
        [
            'Waktu snapshot null ditolak',
            ['snapshot_pada' => null],
            'Waktu snapshot',
        ],
    ];

    foreach (
        $kasusMetadata as [
            $nama,
            $perubahan,
            $pesan
        ]
    ) {
        uji($nama, function () use (
            $service,
            $snapshot1,
            $userId,
            $id1,
            $perubahan,
            $pesan
        ) {
            ditolak(
                fn() => $service->validasiSnapshot(
                    ubah($snapshot1, $perubahan),
                    $userId,
                    $id1
                ),
                $pesan
            );
        });
    }

    uji('Identitas pengguna berbeda ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        ditolak(
            fn() => $service->validasiSnapshot(
                $snapshot1,
                $userId + 1,
                $id1
            ),
            'Identitas snapshot'
        );
    });

    uji('Identitas tanda tangan berbeda ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id2
    ) {
        ditolak(
            fn() => $service->validasiSnapshot(
                $snapshot1,
                $userId,
                $id2
            ),
            'Identitas snapshot'
        );
    });

    uji('Identitas pengguna nol ditolak', function () use (
        $service,
        $snapshot1,
        $id1
    ) {
        ditolak(
            fn() => $service->validasiSnapshot(
                $snapshot1,
                0,
                $id1
            ),
            'Identitas pemilik'
        );
    });

    uji('Identitas tanda tangan nol ditolak', function () use (
        $service,
        $snapshot1,
        $userId
    ) {
        ditolak(
            fn() => $service->validasiSnapshot(
                $snapshot1,
                $userId,
                0
            ),
            'Identitas pemilik'
        );
    });

    $uuidValid = '12345678-1234-4123-8123-123456789abc';

    $prefix = "cuti/tanda-tangan/{$userId}/v1-";

    $kasusPath = [
        'Path traversal ditolak' =>
        "cuti/tanda-tangan/{$userId}/../../rahasia.png",

        'Path absolut ditolak' =>
        '/' . $snapshot1['file_path'],

        'Path Windows ditolak' =>
        str_replace('/', '\\', $snapshot1['file_path']),

        'Path URL ditolak' =>
        'https://example.com/' . $snapshot1['file_path'],

        'Path pengguna lain ditolak' =>
        'cuti/tanda-tangan/' . ($userId + 1)
            . "/v1-{$uuidValid}.png",

        'Path versi berbeda ditolak' =>
        "cuti/tanda-tangan/{$userId}/v2-{$uuidValid}.png",

        'Path UUID tidak valid ditolak' =>
        $prefix . 'invalid.png',

        'Path UUID bukan versi empat ditolak' =>
        $prefix . '12345678-1234-1123-8123-123456789abc.png',

        'Path UUID variant tidak valid ditolak' =>
        $prefix . '12345678-1234-4123-7123-123456789abc.png',

        'Path ekstensi JPEG ditolak' =>
        $prefix . $uuidValid . '.jpg',

        'Path ekstensi ganda ditolak' =>
        $prefix . $uuidValid . '.png.php',

        'Path dengan query string ditolak' =>
        $snapshot1['file_path'] . '?file=1',

        'Path dengan karakter null ditolak' =>
        $snapshot1['file_path'] . "\0",

        'Path kosong ditolak' => '',

        'Path null ditolak' => null,
    ];

    foreach ($kasusPath as $nama => $path) {
        uji($nama, function () use (
            $service,
            $snapshot1,
            $userId,
            $id1,
            $path
        ) {
            ditolak(
                fn() => $service->validasiSnapshot(
                    ubah($snapshot1, [
                        'file_path' => $path,
                    ]),
                    $userId,
                    $id1
                ),
                'Path file'
            );
        });
    }

    uji('Metadata versi tidak sesuai path ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        ditolak(
            fn() => $service->validasiSnapshot(
                ubah($snapshot1, ['versi' => 2]),
                $userId,
                $id1
            ),
            'Path file'
        );
    });

    uji('Metadata batas minimum dimensi diterima', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        $service->validasiSnapshot(
            ubah($snapshot1, [
                'lebar' => 100,
                'tinggi' => 50,
            ]),
            $userId,
            $id1
        );
    });

    uji('Metadata batas maksimum dimensi diterima', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        $service->validasiSnapshot(
            ubah($snapshot1, [
                'lebar' => 2000,
                'tinggi' => 2000,
            ]),
            $userId,
            $id1
        );
    });

    uji('Metadata ukuran tepat 2 MB diterima', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        $service->validasiSnapshot(
            ubah($snapshot1, [
                'ukuran_file' => 2097152,
            ]),
            $userId,
            $id1
        );
    });

    uji('File historis hilang ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1,
        $disk,
        $bytes1
    ) {
        $path = $snapshot1['file_path'];

        try {
            pastikan($disk->delete($path));

            ditolak(
                fn() => $service->bacaFileSnapshot(
                    $snapshot1,
                    $userId,
                    $id1
                ),
                'tidak ditemukan'
            );
        } finally {
            pastikan($disk->put($path, $bytes1));
        }
    });

    uji('Data URI file historis hilang ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1,
        $disk,
        $bytes1
    ) {
        $path = $snapshot1['file_path'];

        try {
            pastikan($disk->delete($path));

            ditolak(
                fn() => $service->dataUriSnapshot(
                    $snapshot1,
                    $userId,
                    $id1
                ),
                'tidak ditemukan'
            );
        } finally {
            pastikan($disk->put($path, $bytes1));
        }
    });

    uji('File kosong ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        denganFileSementara(
            $snapshot1,
            '',
            fn() => ditolak(
                fn() => $service->bacaFileSnapshot(
                    $snapshot1,
                    $userId,
                    $id1
                ),
                'Ukuran file'
            )
        );
    });

    uji('File dengan ukuran berbeda ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1,
        $bytes1
    ) {
        denganFileSementara(
            $snapshot1,
            $bytes1 . 'x',
            fn() => ditolak(
                fn() => $service->bacaFileSnapshot(
                    $snapshot1,
                    $userId,
                    $id1
                ),
                'Ukuran file'
            )
        );
    });

    uji('File aktual melebihi 2 MB ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        denganFileSementara(
            $snapshot1,
            str_repeat('x', 2097153),
            fn() => ditolak(
                fn() => $service->bacaFileSnapshot(
                    $snapshot1,
                    $userId,
                    $id1
                ),
                'Ukuran file'
            )
        );
    });

    uji('File berubah dengan ukuran tetap ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1,
        $bytes1
    ) {
        $rusak = $bytes1;

        $index = intdiv(strlen($rusak), 2);

        $rusak[$index] = chr(
            ord($rusak[$index]) ^ 1
        );

        sama(strlen($rusak), strlen($bytes1));

        denganFileSementara(
            $snapshot1,
            $rusak,
            fn() => ditolak(
                fn() => $service->bacaFileSnapshot(
                    $snapshot1,
                    $userId,
                    $id1
                ),
                'Integritas file'
            )
        );
    });

    uji('Metadata hash berbeda ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        $hash = $snapshot1['file_hash'];

        $hash[0] = $hash[0] === 'a'
            ? 'b'
            : 'a';

        ditolak(
            fn() => $service->bacaFileSnapshot(
                ubah($snapshot1, [
                    'file_hash' => $hash,
                ]),
                $userId,
                $id1
            ),
            'Integritas file'
        );
    });

    uji('File bukan PNG dengan hash sesuai tetap ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        $bytes = 'Bukan gambar PNG';

        $invalid = ubah($snapshot1, [
            'file_hash' => hash('sha256', $bytes),
            'ukuran_file' => strlen($bytes),
        ]);

        denganFileSementara(
            $snapshot1,
            $bytes,
            fn() => ditolak(
                fn() => $service->bacaFileSnapshot(
                    $invalid,
                    $userId,
                    $id1
                ),
                'bukan PNG'
            )
        );
    });

    uji('Metadata lebar berbeda ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        ditolak(
            fn() => $service->bacaFileSnapshot(
                ubah($snapshot1, [
                    'lebar' => $snapshot1['lebar'] + 1,
                ]),
                $userId,
                $id1
            ),
            'Dimensi file'
        );
    });

    uji('Metadata tinggi berbeda ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        ditolak(
            fn() => $service->bacaFileSnapshot(
                ubah($snapshot1, [
                    'tinggi' => $snapshot1['tinggi'] + 1,
                ]),
                $userId,
                $id1
            ),
            'Dimensi file'
        );
    });

    uji('PNG dengan header valid tetapi gagal decoding ditolak', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1,
        $bytes1
    ) {
        $rusak = substr($bytes1, 0, 33);

        $info = @getimagesizefromstring($rusak);

        pastikan($info !== false);

        sama($info['mime'], 'image/png');

        sama(
            (new finfo(FILEINFO_MIME_TYPE))->buffer($rusak),
            'image/png'
        );

        sama(
            @imagecreatefromstring($rusak),
            false
        );

        $invalid = ubah($snapshot1, [
            'file_hash' => hash('sha256', $rusak),
            'ukuran_file' => strlen($rusak),
        ]);

        denganFileSementara(
            $snapshot1,
            $rusak,
            fn() => ditolak(
                fn() => $service->bacaFileSnapshot(
                    $invalid,
                    $userId,
                    $id1
                ),
                'tidak dapat didekode'
            )
        );
    });

    uji('Data URI menolak file dengan hash berbeda', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        $hash = $snapshot1['file_hash'];

        $hash[0] = $hash[0] === 'a'
            ? 'b'
            : 'a';

        ditolak(
            fn() => $service->dataUriSnapshot(
                ubah($snapshot1, [
                    'file_hash' => $hash,
                ]),
                $userId,
                $id1
            ),
            'Integritas file'
        );
    });

    uji('Snapshot hasil serialisasi JSON tetap dapat dibaca', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1,
        $bytes1
    ) {
        $json = json_encode(
            $snapshot1,
            JSON_THROW_ON_ERROR
        );

        $snapshot = json_decode(
            $json,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        sama(
            $service->bacaFileSnapshot(
                $snapshot,
                $userId,
                $id1
            ),
            $bytes1
        );
    });

    uji('Kegagalan validasi tidak mengubah database dan storage', function () use (
        $service,
        $snapshot1,
        $userId,
        $id1
    ) {
        $databaseAwal = keadaanDatabase();

        $storageAwal = keadaanStorage();

        ditolak(
            fn() => $service->bacaFileSnapshot(
                ubah($snapshot1, [
                    'file_path' => '../rahasia.png',
                ]),
                $userId,
                $id1
            ),
            'Path file'
        );

        sama(
            keadaanDatabase(),
            $databaseAwal
        );

        sama(
            keadaanStorage(),
            $storageAwal
        );
    });

    uji('Seluruh file tanda tangan asli tetap utuh', function () use (
        $service,
        $snapshot1,
        $snapshot2,
        $userId,
        $id1,
        $id2,
        $bytes1,
        $bytes2
    ) {
        sama(
            $service->bacaFileSnapshot(
                $snapshot1,
                $userId,
                $id1
            ),
            $bytes1
        );

        sama(
            $service->bacaFileSnapshot(
                $snapshot2,
                $userId,
                $id2
            ),
            $bytes2
        );
    });
} catch (Throwable $e) {
    uji('Persiapan dan pelaksanaan pengujian', function () use ($e) {
        throw $e;
    });
} finally {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }

    uji('Pembersihan data tanda tangan pengujian', function () use (
        $userId
    ) {
        TandaTanganPengguna::query()
            ->where('user_id', $userId)
            ->delete();

        sama(
            TandaTanganPengguna::count(),
            0
        );
    });

    uji('Status pegawai kembali seperti semula', function () use (
        $pegawai,
        $statusAwal
    ) {
        sama(
            $pegawai->fresh()->status,
            $statusAwal
        );
    });

    try {
        uji('Pembersihan storage sementara', function () use (
            $rootSementara
        ) {
            if (is_dir($rootSementara)) {
                pastikan(
                    app('files')->deleteDirectory(
                        $rootSementara
                    )
                );
            }

            pastikan(!is_dir($rootSementara));
        });
    } finally {
        config([
            'filesystems.disks.local' => $configAwal,
        ]);

        Storage::forgetDisk('local');
    }

    uji('Konfigurasi storage utama kembali seperti semula', function () use (
        $configAwal
    ) {
        sama(
            config('filesystems.disks.local'),
            $configAwal
        );
    });

    uji('Transaction level kembali nol', function () {
        sama(DB::transactionLevel(), 0);
    });
}

echo PHP_EOL;
echo str_repeat('=', 40) . PHP_EOL;
echo "Total pengujian : {$total}" . PHP_EOL;
echo "PASS            : {$pass}" . PHP_EOL;
echo "FAIL            : {$fail}" . PHP_EOL;
echo str_repeat('=', 40) . PHP_EOL;

exit($fail === 0 ? 0 : 1);