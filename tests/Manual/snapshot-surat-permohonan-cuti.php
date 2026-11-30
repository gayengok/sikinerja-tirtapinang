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
            'nomor_surat' => 'TEST-' . $snapshot['pengajuan_cuti_id'],
            'versi' => 1,
            'status_dokumen' => SuratPermohonanCuti::STATUS_FINAL,
            'token_verifikasi' => bin2hex(random_bytes(32)),
            'is_latest' => true,
            'diterbitkan_pada' => now(),
        ],
        $attributes
    ));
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

$awal = data();
$asli = config('filesystems.disks.local');

$root = storage_path(
    'framework/testing/snapshot-surat-' . Str::uuid()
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

echo "\nPENGUJIAN SNAPSHOT SURAT PERMOHONAN CUTI\n\n";

try {
    foreach ([2, 1, 10] as $pegawaiId) {
        $pegawai = Pegawai::findOrFail($pegawaiId);

        $ttd = $tandaTanganService->simpanDariCanvas(
            $pegawai->user_id,
            urlPng()
        );

        $idsTandaTangan[] = $ttd->id;
    }

    $ujiAwal = [
        'Snapshot tanpa transaksi ditolak' => fn() =>
        ditolak(
            fn() => $service->buatSnapshot(0, 6),
            LogicException::class
        ),
        'Snapshot template tanpa transaksi ditolak' => fn() =>
        ditolak(
            fn() => $service->snapshotTemplate(),
            LogicException::class
        ),
        'Lock pengajuan tanpa transaksi ditolak' => fn() =>
        ditolak(
            fn() => $service->ambilPengajuan(0, true),
            LogicException::class
        ),
    ];

    foreach ($ujiAwal as $nama => $aksi) {
        uji($nama, $aksi, false);
    }

    uji('Pengajuan tidak ditemukan ditolak', function () use ($service) {
        ditolak(
            fn() => $service->ambilPengajuan(0, true),
            ValidationException::class,
            'pengajuan'
        );
    });

    uji('Template aktif tidak tersedia ditolak', function () use ($service) {
        ditolak(
            fn() => $service->snapshotTemplate(),
            ValidationException::class,
            'template'
        );
    });

    uji('Pengajuan draft ditolak', function () use ($service) {
        $p = draft();

        ditolak(
            fn() => snapshot($p),
            ValidationException::class,
            'pengajuan'
        );
    });

    $hierarki = [
        2 => [
            'role' => 'pegawai',
            'status' => 'pending_atasan',
            'approver' => [
                'atasan',
                'kepala_bagian',
                'direktur',
            ],
        ],
        1 => [
            'role' => 'atasan',
            'status' => 'pending_kepala_bagian',
            'approver' => [
                'kepala_bagian',
                'direktur',
            ],
        ],
        10 => [
            'role' => 'kepala_bagian',
            'status' => 'pending_direktur',
            'approver' => [
                'direktur',
            ],
        ],
    ];

    foreach ($hierarki as $pegawaiId => $expected) {
        uji(
            'Snapshot pengajuan role ' . $expected['role'],
            function () use ($pegawaiId, $expected) {
                $p = fixture($pegawaiId);
                $s = snapshot($p);

                sama(
                    $expected['role'],
                    $s['pemohon_snapshot']['role']
                );

                sama(
                    $expected['status'],
                    $s['status_pengajuan_snapshot']
                );

                sama(
                    $expected['approver'],
                    array_column(
                        $s['persetujuan_snapshot'],
                        'role_approver'
                    )
                );

                sama(
                    count($expected['approver']),
                    count($s['persetujuan_snapshot'])
                );

                sama(
                    userId($p),
                    $s['tanda_tangan_snapshot']['user_id']
                );
            }
        );
    }

    uji('Kelengkapan struktur snapshot surat', function () {
        $p = fixture();
        $s = snapshot($p);

        sama([
            'pengajuan_cuti_id',
            'template_surat_cuti_id',
            'tanda_tangan_pemohon_id',
            'persetujuan_cuti_id',
            'status_pengajuan_snapshot',
            'template_snapshot',
            'pemohon_snapshot',
            'pengajuan_snapshot',
            'detail_snapshot',
            'persetujuan_snapshot',
            'tanda_tangan_snapshot',
            'dibuat_oleh',
        ], array_keys($s));

        foreach (
            [
                'template_snapshot',
                'pemohon_snapshot',
                'pengajuan_snapshot',
                'detail_snapshot',
                'persetujuan_snapshot',
                'tanda_tangan_snapshot',
            ] as $field
        ) {
            pastikan(
                is_array($s[$field])
                    && $s[$field] !== []
            );
        }
    });

    uji('Identitas relasi surat sesuai', function () {
        $p = fixture();
        $s = snapshot($p);

        sama(
            (int) $p->id,
            $s['pengajuan_cuti_id']
        );

        sama(
            $s['template_snapshot']['template_id'],
            $s['template_surat_cuti_id']
        );

        sama(
            $s['tanda_tangan_snapshot']['tanda_tangan_id'],
            $s['tanda_tangan_pemohon_id']
        );

        sama(null, $s['persetujuan_cuti_id']);
        sama(userId($p), $s['dibuat_oleh']);
    });

    uji('Snapshot identitas pemohon sesuai sumber', function () {
        $p = fixture();
        $s = snapshot($p);

        sama(
            $p->pemohon_snapshot,
            $s['pemohon_snapshot']
        );
    });

    uji('Snapshot kebijakan sesuai sumber', function () {
        $p = fixture();
        $s = snapshot($p);

        sama(
            $p->kebijakan_snapshot,
            $s['pengajuan_snapshot']['kebijakan_snapshot']
        );
    });

    uji('Snapshot tanggal pengajuan sesuai sumber', function () {
        $p = fixture();
        $s = snapshot($p)['pengajuan_snapshot'];

        sama(
            $p->tanggal_pengajuan->toDateString(),
            $s['tanggal_pengajuan']
        );

        sama('2026-11-30', $s['tanggal_mulai']);
        sama('2026-12-06', $s['tanggal_selesai']);
        sama(5, $s['jumlah_hari_diajukan']);
        sama(0, $s['jumlah_hari_disetujui']);
        sama($p->alasan, $s['alasan']);
    });

    uji('Snapshot seluruh tujuh tanggal kalender', function () {
        $s = snapshot(fixture());

        sama([
            '2026-11-30',
            '2026-12-01',
            '2026-12-02',
            '2026-12-03',
            '2026-12-04',
            '2026-12-05',
            '2026-12-06',
        ], array_column(
            $s['detail_snapshot'],
            'tanggal'
        ));
    });

    uji('Lima hari dihitung memiliki kuota', function () {
        $s = snapshot(fixture());

        $details = array_values(array_filter(
            $s['detail_snapshot'],
            fn($d) => $d['dihitung_kuota']
        ));

        sama(5, count($details));

        foreach ($details as $detail) {
            sama('pending', $detail['status']);

            pastikan(
                is_int($detail['kuota_cuti_id'])
                    && $detail['kuota_cuti_id'] > 0
            );
        }
    });

    uji('Dua hari dikecualikan tidak memiliki kuota', function () {
        $s = snapshot(fixture());

        $details = array_values(array_filter(
            $s['detail_snapshot'],
            fn($d) => !$d['dihitung_kuota']
        ));

        sama(2, count($details));

        foreach ($details as $detail) {
            sama('excluded', $detail['status']);
            sama(null, $detail['kuota_cuti_id']);
        }
    });

    uji('Metode hari kalender menghitung akhir pekan', function () {
        template();

        $p = submit(draft(2, [
            'metode_hitung_hari' => 'hari_kalender',
        ]));

        $s = snapshot($p);

        sama(
            7,
            $s['pengajuan_snapshot']['jumlah_hari_diajukan']
        );

        foreach ($s['detail_snapshot'] as $detail) {
            sama(true, $detail['dihitung_kuota']);
            sama('pending', $detail['status']);
        }
    });

    uji('Persetujuan pertama menerima seluruh tanggal dihitung', function () {
        $p = fixture();
        $s = snapshot($p);

        $pertama = $s['persetujuan_snapshot'][0];

        sama('pending', $pertama['status']);
        sama(1, $pertama['urutan']);
        sama(5, $pertama['jumlah_hari_diterima']);

        sama([
            '2026-11-30',
            '2026-12-01',
            '2026-12-02',
            '2026-12-03',
            '2026-12-04',
        ], $pertama['tanggal_diterima']);

        sama(
            (int) $p->current_approver_id,
            $pertama['approver_id']
        );

        pastikan(
            $pertama['diterima_pada'] !== null
        );
    });

    uji('Persetujuan waiting belum menerima tanggal', function () {
        $s = snapshot(fixture());

        foreach (
            array_slice($s['persetujuan_snapshot'], 1)
            as $persetujuan
        ) {
            sama('waiting', $persetujuan['status']);
            sama(0, $persetujuan['jumlah_hari_diterima']);
            sama(null, $persetujuan['tanggal_diterima']);
            sama(null, $persetujuan['diterima_pada']);
        }
    });

    uji('Snapshot belum memiliki keputusan approver', function () {
        $s = snapshot(fixture());

        foreach ($s['persetujuan_snapshot'] as $persetujuan) {
            sama(0, $persetujuan['jumlah_hari_disetujui']);
            sama(0, $persetujuan['jumlah_hari_ditolak']);
            sama(null, $persetujuan['tanggal_disetujui']);
            sama(null, $persetujuan['tanggal_ditolak']);
            sama(null, $persetujuan['diproses_pada']);
            sama(null, $persetujuan['catatan']);
        }
    });

    uji('Snapshot template aktif sesuai', function () {
        $p = fixture();
        $s = snapshot($p);

        $t = TemplateSuratCuti::aktif()->firstOrFail();

        sama(
            $t->id,
            $s['template_snapshot']['template_id']
        );

        sama(
            $t->format_nomor_surat,
            $s['template_snapshot']['format_nomor_surat']
        );

        sama(
            $t->pengaturanEfektif(),
            $s['template_snapshot']['pengaturan_tampilan']
        );

        sama(null, $s['template_snapshot']['logo_path']);
        sama(null, $s['template_snapshot']['logo_metadata']);
    });

    uji('Snapshot tanda tangan sesuai file asli', function () use ($disk) {
        $p = fixture();
        $s = snapshot($p)['tanda_tangan_snapshot'];

        $isi = $disk->get($s['file_path']);

        pastikan(is_string($isi));

        sama(
            hash('sha256', $isi),
            $s['file_hash']
        );

        sama(strlen($isi), $s['ukuran_file']);
        sama('image/png', $s['mime_type']);
        sama(600, $s['lebar']);
        sama(250, $s['tinggi']);
        sama(userId($p), $s['user_id']);
    });

    uji('Snapshot dapat diserialisasi menjadi JSON', function () {
        $s = snapshot(fixture());

        sama(
            $s,
            json_decode(
                json_encode($s, JSON_THROW_ON_ERROR),
                true,
                512,
                JSON_THROW_ON_ERROR
            )
        );
    });

    uji('Snapshot tidak mengubah database dan storage', function () use ($disk) {
        $p = fixture();

        $database = keadaanDatabase();
        $storage = keadaanStorage($disk);

        snapshot($p);

        sama($database, keadaanDatabase());
        sama($storage, keadaanStorage($disk));
    });

    uji('Snapshot tidak menerbitkan record surat', function () {
        snapshot(fixture());

        sama(0, SuratPermohonanCuti::count());
        sama(0, SkCuti::count());
    });

    uji('Pengajuan milik pengguna lain ditolak', function () use ($service) {
        $p = fixture();

        ditolak(
            fn() => $service->buatSnapshot($p->id, 7),
            ValidationException::class,
            'pengajuan'
        );
    });

    uji('Tanda tangan pengguna lain ditolak', function () use ($service) {
        $p = fixture();

        ditolak(
            fn() => $service->snapshotTandaTangan($p, 7),
            ValidationException::class,
            'tanda_tangan'
        );
    });

    uji('Pemohon tanpa tanda tangan ditolak', function () {
        $p = fixture(3);

        ditolak(
            fn() => snapshot($p),
            ValidationException::class,
            'tanda_tangan'
        );
    });

    uji('Tanda tangan nonaktif ditolak', function () {
        $p = fixture();

        TandaTanganPengguna::pengguna(
            userId($p)
        )->update([
            'is_active' => false,
            'dinonaktifkan_pada' => now(),
        ]);

        ditolak(
            fn() => snapshot($p),
            ValidationException::class,
            'tanda_tangan'
        );
    });

    uji('File tanda tangan hilang ditolak', function () use ($disk) {
        $p = fixture();

        $ttd = TandaTanganPengguna::pengguna(
            userId($p)
        )->aktif()->firstOrFail();

        $isi = $disk->get($ttd->file_path);

        pastikan($disk->delete($ttd->file_path));

        try {
            ditolak(
                fn() => snapshot($p),
                ValidationException::class
            );
        } finally {
            pastikan(
                $disk->put($ttd->file_path, $isi)
            );
        }
    });

    uji('File tanda tangan rusak ditolak', function () use ($disk) {
        $p = fixture();

        $ttd = TandaTanganPengguna::pengguna(
            userId($p)
        )->aktif()->firstOrFail();

        $isi = $disk->get($ttd->file_path);

        pastikan($disk->put(
            $ttd->file_path,
            str_repeat('x', strlen($isi))
        ));

        try {
            ditolak(
                fn() => snapshot($p),
                ValidationException::class
            );
        } finally {
            pastikan(
                $disk->put($ttd->file_path, $isi)
            );
        }
    });

    uji('Dimensi metadata tanda tangan tidak sesuai ditolak', function () {
        $p = fixture();

        TandaTanganPengguna::pengguna(
            userId($p)
        )->aktif()->update([
            'lebar' => 601,
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Isi file tidak sesuai'
        );
    });

    uji('Template nonaktif ditolak', function () {
        $p = fixture();

        TemplateSuratCuti::aktif()->update([
            'is_active' => false,
        ]);

        ditolak(
            fn() => snapshot($p),
            ValidationException::class,
            'template'
        );
    });

    uji('Snapshot identitas pemohon tidak lengkap ditolak', function () {
        $p = fixture();

        $identitas = $p->pemohon_snapshot;

        unset($identitas['nama']);

        $p->update([
            'pemohon_snapshot' => $identitas,
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Snapshot identitas pemohon tidak lengkap'
        );
    });

    uji('Snapshot identitas akun pemohon berbeda ditolak', function () {
        $p = fixture();

        $identitas = $p->pemohon_snapshot;
        $identitas['user_id'] = 7;

        $p->update([
            'pemohon_snapshot' => $identitas,
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Identitas akun pemohon tidak sesuai'
        );
    });

    uji('Snapshot kebijakan kosong ditolak', function () {
        $p = fixture();

        $p->update([
            'kebijakan_snapshot' => [],
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Snapshot kebijakan cuti tidak tersedia'
        );
    });

    uji('Detail tanggal tidak lengkap ditolak', function () {
        $p = fixture();

        $p->details()
            ->where('dihitung_kuota', false)
            ->firstOrFail()
            ->delete();

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Detail rentang tanggal pengajuan tidak lengkap'
        );
    });

    uji('Detail tanpa pemetaan kuota ditolak', function () {
        $p = fixture();

        detailPertama($p)->update([
            'kuota_cuti_id' => null,
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'pemetaan kuota tidak valid'
        );
    });

    uji('Detail yang sudah diproses ditolak', function () {
        $p = fixture();

        detailPertama($p)->update([
            'status' => 'approved',
            'disetujui_pada' => now(),
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Detail telah memiliki riwayat persetujuan'
        );
    });

    uji('Jumlah hari pengajuan tidak konsisten ditolak', function () {
        $p = fixture();

        $p->update([
            'jumlah_hari_diajukan' => 6,
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Jumlah hari pengajuan tidak sesuai'
        );
    });

    uji('Jumlah tahapan persetujuan tidak lengkap ditolak', function () {
        $p = fixture();

        $p->persetujuans()
            ->where('status', 'waiting')
            ->firstOrFail()
            ->delete();

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Jumlah tahapan persetujuan tidak sesuai'
        );
    });

    uji('Urutan persetujuan tidak sesuai ditolak', function () {
        $p = fixture();

        persetujuanPertama($p)->update([
            'urutan' => 10,
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Urutan atau role tahapan persetujuan tidak valid'
        );
    });

    uji('Rantai hierarki pemohon tidak sesuai ditolak', function () {
        $p = fixture();

        $identitas = $p->pemohon_snapshot;
        $identitas['atasan_id'] = 10;

        $p->update([
            'pemohon_snapshot' => $identitas,
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Rantai hierarki snapshot persetujuan tidak sesuai'
        );
    });

    uji('Persetujuan yang sudah diproses ditolak', function () {
        $p = fixture();

        persetujuanPertama($p)->update([
            'status' => 'approved',
            'diproses_pada' => now(),
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Status awal tahapan persetujuan tidak valid'
        );
    });

    uji('Persetujuan dengan catatan keputusan ditolak', function () {
        $p = fixture();

        persetujuanPertama($p)->update([
            'catatan' => 'Sudah diperiksa',
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Tahapan persetujuan telah memiliki riwayat pemrosesan'
        );
    });

    uji('Tanggal penerimaan tidak konsisten ditolak', function () {
        $p = fixture();

        persetujuanPertama($p)->update([
            'tanggal_diterima' => [
                '2026-11-30',
            ],
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Data penerimaan persetujuan pertama tidak sesuai'
        );
    });

    uji('Tahapan waiting menerima tanggal ditolak', function () {
        $p = fixture();

        $p->persetujuans()
            ->where('status', 'waiting')
            ->firstOrFail()
            ->update([
                'jumlah_hari_diterima' => 1,
                'tanggal_diterima' => [
                    '2026-11-30',
                ],
            ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Tahapan waiting belum boleh menerima tanggal cuti'
        );
    });

    uji('Snapshot identitas approver tidak lengkap ditolak', function () {
        $p = fixture();

        $a = persetujuanPertama($p);
        $identitas = $a->approver_snapshot;

        unset($identitas['nama']);

        $a->update([
            'approver_snapshot' => $identitas,
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Snapshot identitas approver tidak lengkap'
        );
    });

    uji('Current approver tidak sesuai ditolak', function () {
        $p = fixture();

        $p->update([
            'current_approver_id' => 10,
        ]);

        ditolak(
            fn() => snapshot($p),
            RuntimeException::class,
            null,
            'Data penerimaan persetujuan pertama tidak sesuai'
        );
    });

    uji('Pengajuan selesai ditolak', function () {
        $p = fixture();

        $p->update([
            'status' => 'approved',
        ]);

        ditolak(
            fn() => snapshot($p),
            ValidationException::class,
            'pengajuan'
        );
    });

    uji('Pengajuan dibatalkan ditolak', function () {
        $p = fixture();

        $p->update([
            'status' => 'cancelled',
        ]);

        ditolak(
            fn() => snapshot($p),
            ValidationException::class,
            'pengajuan'
        );
    });

    foreach (
        [
            'preview',
            'final',
            'superseded',
        ] as $status
    ) {
        uji(
            "Pengajuan dengan riwayat surat $status ditolak",
            function () use ($status) {
                $p = fixture();

                buatSurat(snapshot($p), [
                    'status_dokumen' => $status,
                    'is_latest' => $status !== 'superseded',
                    'diterbitkan_pada' => $status === 'preview'
                        ? null
                        : now(),
                ]);

                ditolak(
                    fn() => snapshot($p),
                    ValidationException::class,
                    'surat'
                );
            }
        );
    }

    uji('Keenam snapshot dapat disimpan pada record surat', function () {
        $p = fixture();
        $s = snapshot($p);

        $surat = buatSurat($s)->fresh();

        foreach (
            [
                'template_snapshot',
                'pemohon_snapshot',
                'pengajuan_snapshot',
                'detail_snapshot',
                'persetujuan_snapshot',
                'tanda_tangan_snapshot',
            ] as $field
        ) {
            pastikan(
                $s[$field] == $surat->{$field},
                'Snapshot tersimpan tidak sesuai: ' . $field
            );
        }

        sama(
            $s['tanda_tangan_pemohon_id'],
            $surat->tanda_tangan_pemohon_id
        );

        sama(
            $s['template_surat_cuti_id'],
            $surat->template_surat_cuti_id
        );
    });

    uji('Snapshot surat tersimpan tidak berubah setelah data sumber berubah', function () {
        $p = fixture();

        $surat = buatSurat(snapshot($p));

        $awal = $surat->fresh()->getAttributes();

        $p->update([
            'alasan' => 'Perubahan data sumber pengujian',
        ]);

        Pegawai::whereKey($p->pegawai_id)->update([
            'nama' => 'Nama Baru Pengujian',
        ]);

        persetujuanPertama($p)->update([
            'status' => 'approved',
            'diproses_pada' => now(),
        ]);

        sama(
            $awal,
            $surat->fresh()->getAttributes()
        );
    });

    uji('Snapshot lama tetap tersimpan setelah template diganti', function () {
        $p = fixture();

        $surat = buatSurat(snapshot($p));
        $awal = $surat->fresh()->getAttributes();

        TemplateSuratCuti::aktif()->update([
            'is_active' => false,
            'dinonaktifkan_pada' => now(),
        ]);

        $baru = template([
            'versi' => 2,
            'nama_template' => 'Template Baru Pengujian',
        ]);

        pastikan(
            $baru->id !== $surat->template_surat_cuti_id
        );

        sama(
            $awal,
            $surat->fresh()->getAttributes()
        );
    });

    uji('Snapshot lama tetap tersimpan setelah tanda tangan nonaktif', function () use ($disk) {
        $p = fixture();

        $surat = buatSurat(snapshot($p));

        $awal = $surat->fresh()->getAttributes();
        $ttd = $surat->tanda_tangan_snapshot;

        TandaTanganPengguna::whereKey(
            $surat->tanda_tangan_pemohon_id
        )->update([
            'is_active' => false,
            'dinonaktifkan_pada' => now(),
        ]);

        sama(
            $awal,
            $surat->fresh()->getAttributes()
        );

        sama(
            $ttd['file_hash'],
            hash(
                'sha256',
                $disk->get($ttd['file_path'])
            )
        );
    });

    uji('Kegagalan snapshot tidak mengubah data', function () use ($disk) {
        $p = fixture();

        TemplateSuratCuti::aktif()->update([
            'is_active' => false,
        ]);

        $database = keadaanDatabase();
        $storage = keadaanStorage($disk);

        ditolak(
            fn() => snapshot($p),
            ValidationException::class,
            'template'
        );

        sama($database, keadaanDatabase());
        sama($storage, keadaanStorage($disk));
    });

    uji('Rollback transaksi luar menghapus seluruh pengajuan dan surat', function () {
        $awal = keadaanDatabase();
        $level = DB::transactionLevel();

        DB::beginTransaction();

        try {
            $p = fixture();

            buatSurat(snapshot($p));

            sama(1, SuratPermohonanCuti::count());
        } finally {
            DB::rollBack($level);
        }

        sama($awal, keadaanDatabase());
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
