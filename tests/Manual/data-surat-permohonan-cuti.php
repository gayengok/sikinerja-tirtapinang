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

$awal = data();
$asli = config('filesystems.disks.local');

$root = storage_path(
    'framework/testing/data-surat-' . Str::uuid()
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

echo "\nPENGUJIAN DATA SURAT PERMOHONAN CUTI\n\n";

try {
    foreach ([2, 1, 10] as $pegawaiId) {
        $pegawai = Pegawai::findOrFail($pegawaiId);

        $ttd = $tandaTanganService->simpanDariCanvas(
            $pegawai->user_id,
            urlPng()
        );

        $idsTandaTangan[] = $ttd->id;
    }

    $renderer = app(DataSuratPermohonanCutiService::class);
    foreach ([2, 1, 10] as $pegawaiId) {
        uji("Rendering hierarki pegawai {$pegawaiId}", function () use ($pegawaiId) {
            $s = snapshot(fixture($pegawaiId));
            $d = render($s);
            sama(['surat', 'perusahaan', 'pemohon', 'pengajuan', 'detail', 'tanda_tangan', 'pengaturan', 'verifikasi'], array_keys($d));
            sama(nomor($s), $d['surat']['nomor_surat']);
            sama('23 November 2026', $d['surat']['tanggal_terbit_label']);
            sama('Pangkalpinang, 23 November 2026', $d['surat']['tempat_tanggal_terbit']);
            sama('PDAM Tirta Pinang', $d['perusahaan']['nama']);
            sama('SURAT PERMOHONAN CUTI', $d['surat']['judul_surat']);
            sama('Dengan hormat', $d['surat']['isi_pembuka']);
            sama('Demikian surat permohonan ini.', $d['surat']['isi_penutup']);
            sama($s['pemohon_snapshot']['nama'], $d['pemohon']['nama']);
            foreach (['nip' => 'nip', 'jabatan' => 'nama_jabatan', 'divisi' => 'nama_divisi'] as $key => $source) {
                $value = $s['pemohon_snapshot'][$source];
                sama($value === null || trim($value) === '' ? null : $value, $d['pemohon'][$key]);
            }
            sama('5 hari kerja', $d['pengajuan']['jumlah_hari_label']);
            sama('30 November 2026 s.d. 06 Desember 2026', $d['pengajuan']['rentang_tanggal_label']);
            sama(7, $d['detail']['jumlah_hari_kalender']);
            sama(5, $d['detail']['jumlah_dihitung']);
            sama(2, $d['detail']['jumlah_dikecualikan']);
            sama(['2026-12-05', '2026-12-06'], $d['detail']['tanggal_dikecualikan']);
            sama('Senin, 30 November 2026', $d['detail']['daftar'][0]['hari_tanggal_label']);
            sama('Diajukan', $d['detail']['daftar'][0]['keterangan']);
            sama('Tidak dihitung', $d['detail']['daftar'][6]['keterangan']);
            sama(null, $d['perusahaan']['logo_data_uri']);
            sama(['qr_code_data_uri' => null, 'url' => null], $d['verifikasi']);
            pastikan($s['template_snapshot']['pengaturan_tampilan'] == $d['pengaturan']);
            sama('data:image/png;base64,' . base64_encode(Storage::disk('local')->get($s['tanda_tangan_snapshot']['file_path'])), $d['tanda_tangan']['data_uri']);
            sama($s['tanda_tangan_snapshot']['lebar'], $d['tanda_tangan']['lebar']);
            sama($s['tanda_tangan_snapshot']['tinggi'], $d['tanda_tangan']['tinggi']);
        });
    }
    uji('Hari kalender menghitung akhir pekan', function () {
        template();
        $d = render(snapshot(submit(draft(2, ['metode_hitung_hari' => 'hari_kalender']))));
        sama('7 hari kalender', $d['pengajuan']['jumlah_hari_label']);
        sama(7, $d['detail']['jumlah_dihitung']);
        sama([], $d['detail']['tanggal_dikecualikan']);
    });
    uji('Cuti satu hari', function () {
        template();
        $d = render(snapshot(submit(draft(2, [], '2026-11-30', '2026-11-30'))));
        sama('30 November 2026', $d['pengajuan']['rentang_tanggal_label']);
        sama(1, $d['detail']['jumlah_dihitung']);
    });
    uji('Tanggal kabisat', fn() => sama('29 Februari 2028', $renderer->formatTanggal('2028-02-29')));
    foreach (['2026-02-29', '2026-13-01', '2026-1-01', '2026-01-01x', ''] as $tanggal) {
        uji("Tanggal invalid {$tanggal}", fn() => ditolak(fn() => $renderer->formatTanggal($tanggal), RuntimeException::class, null, 'Tanggal snapshot'));
    }
    uji('Rentang terbalik ditolak', fn() => ditolak(fn() => $renderer->formatRentangTanggal('2026-12-02', '2026-12-01'), RuntimeException::class, null, 'Rentang tanggal'));
    uji('Surat belum tersimpan ditolak', fn() => ditolak(fn() => $renderer->dariSurat(new SuratPermohonanCuti()), RuntimeException::class, null, 'belum tersimpan'));
    uji('Rendering dari surat tersimpan dan sumber berubah', function () use ($renderer) {
        $p = fixture();
        $s = snapshot($p);
        $d = render($s);
        $surat = buatSurat($s);
        pastikan($d == $renderer->dariSurat($surat->fresh()));
        $p->update(['alasan' => 'Alasan baru']);
        Pegawai::findOrFail($p->pegawai_id)->update(['nama' => 'Nama baru', 'status' => 'nonaktif']);
        TemplateSuratCuti::findOrFail($s['template_surat_cuti_id'])->update(['nama_perusahaan' => 'Perusahaan baru', 'is_active' => false]);
        TandaTanganPengguna::findOrFail($s['tanda_tangan_pemohon_id'])->update(['is_active' => false]);
        pastikan($d == $renderer->dariSurat($surat->fresh()));
    });
    uji('Rendering tanpa query dan tanpa perubahan data', function () use ($renderer, $disk) {
        $s = snapshot(fixture());
        $n = nomor($s);
        $surat = buatSurat($s)->fresh();
        $db = keadaanDatabase();
        $files = keadaanStorage($disk);
        $connection = DB::connection();
        $logging = $connection->logging();
        $connection->flushQueryLog();
        $connection->enableQueryLog();
        try {
            $renderer->siapkanData($s, $n);
            $renderer->dariSurat($surat);
            sama(0, count($connection->getQueryLog()));
        } finally {
            $connection->flushQueryLog();
            if (!$logging) $connection->disableQueryLog();
        }
        sama($db, keadaanDatabase());
        sama($files, keadaanStorage($disk));
    });
    uji('Validasi seluruh field utama', function () use ($renderer) {
        $s = snapshot(fixture());
        $n = nomor($s);
        foreach (array_keys($s) as $key) {
            $invalid = $s;
            unset($invalid[$key]);
            ditolak(fn() => $renderer->siapkanData($invalid, $n), RuntimeException::class, null, 'tidak lengkap');
        }
    });
    $kasus = [
        ['ID pengajuan berbeda', 'pengajuan_cuti_id', 0, 'Identitas'],
        ['Pembuat berbeda', 'dibuat_oleh', 999999, 'tidak konsisten'],
        ['Terikat persetujuan', 'persetujuan_cuti_id', 1, 'tidak boleh terikat'],
        ['Status berubah', 'status_pengajuan_snapshot', 'approved', 'Status atau role'],
        ['Template berbeda', 'template_snapshot.kode_template', 'LAIN', 'Kode template'],
        ['Nama kosong', 'pemohon_snapshot.nama', '', 'Teks nama pemohon'],
        ['Pemohon nonaktif', 'pemohon_snapshot.status', 'nonaktif', 'Status pemohon'],
        ['Role berbeda', 'pemohon_snapshot.role', 'direktur', 'Status atau role'],
        ['Alasan kosong', 'pengajuan_snapshot.alasan', '', 'Teks alasan'],
        ['Jumlah nol', 'pengajuan_snapshot.jumlah_hari_diajukan', 0, 'Jumlah hari'],
        ['Jumlah disetujui', 'pengajuan_snapshot.jumlah_hari_disetujui', 1, 'Jumlah hari'],
        ['Tanggal invalid', 'pengajuan_snapshot.tanggal_mulai', '2026-02-30', 'Tanggal snapshot'],
        ['Tanggal terbalik', 'pengajuan_snapshot.tanggal_selesai', '2026-11-29', 'Urutan tanggal'],
        ['Metode invalid', 'pengajuan_snapshot.kebijakan_snapshot.metode_hitung_hari', 'lain', 'Metode perhitungan'],
        ['Detail kosong', 'detail_snapshot', [], 'Daftar detail'],
        ['Detail tanggal salah', 'detail_snapshot.0.tanggal', '2026-12-01', 'Isi detail'],
        ['Detail flag salah', 'detail_snapshot.0.dihitung_kuota', false, 'Perhitungan detail'],
        ['Detail tanpa kuota', 'detail_snapshot.0.kuota_cuti_id', null, 'Identitas kuota'],
        ['Detail sudah diproses', 'detail_snapshot.0.status', 'approved', 'Status detail'],
        ['Detail excluded salah', 'detail_snapshot.6.status', 'pending', 'Status detail'],
        ['Persetujuan kosong', 'persetujuan_snapshot', [], 'Jumlah snapshot persetujuan'],
        ['Urutan salah', 'persetujuan_snapshot.0.urutan', 2, 'Snapshot persetujuan awal'],
        ['Persetujuan pertama berubah', 'persetujuan_snapshot.0.status', 'approved', 'Snapshot persetujuan pertama'],
        ['Persetujuan berikutnya berubah', 'persetujuan_snapshot.1.status', 'pending', 'Snapshot persetujuan berikutnya'],
        ['Catatan keputusan', 'persetujuan_snapshot.0.catatan', 'Keputusan', 'Snapshot persetujuan awal'],
        ['Hash tanda tangan salah', 'tanda_tangan_snapshot.file_hash', str_repeat('0', 64), 'Integritas file'],
    ];
    foreach ($kasus as [$nama, $path, $value, $pesan]) {
        uji($nama, function () use ($renderer, $path, $value, $pesan) {
            $s = snapshot(fixture());
            $n = nomor($s);
            data_set($s, $path, $value);
            ditolak(fn() => $renderer->siapkanData($s, $n), RuntimeException::class, null, $pesan);
        });
    }
    uji('Nomor surat berbeda ditolak', function () use ($renderer) {
        $s = snapshot(fixture());
        ditolak(fn() => $renderer->siapkanData($s, 'SALAH'), RuntimeException::class, null, 'Nomor surat tidak sesuai');
    });
    uji('Logo historis valid dan file rusak atau hilang ditolak', function () use ($disk) {
        $path = 'cuti/template/logo/' . Str::uuid() . '.png';
        $bytes = buatPng();
        pastikan($disk->put($path, $bytes));
        try {
            template(['logo_path' => $path]);
            $s = snapshot(submit(draft()));
            sama('data:image/png;base64,' . base64_encode($bytes), render($s)['perusahaan']['logo_data_uri']);
            pastikan($disk->put($path, $bytes . 'x'));
            try {
                render($s);
                throw new LogicException('Logo rusak seharusnya ditolak.');
            } catch (RuntimeException | ValidationException $e) {
                pastikan($e->getMessage() !== 'Logo rusak seharusnya ditolak.');
            }
            pastikan($disk->delete($path));
            try {
                render($s);
            } catch (RuntimeException | ValidationException $e) {
                return;
            }
            throw new RuntimeException('Logo hilang seharusnya ditolak.');
        } finally {
            $disk->delete($path);
        }
    });
    foreach (['hilang', 'rusak'] as $mode) {
        uji("Tanda tangan {$mode} ditolak", function () use ($disk, $mode) {
            $s = snapshot(fixture());
            $path = $s['tanda_tangan_snapshot']['file_path'];
            $bytes = $disk->get($path);
            try {
                pastikan($mode === 'hilang' ? $disk->delete($path) : $disk->put($path, $bytes . 'x'));
                ditolak(fn() => render($s), RuntimeException::class, null, $mode === 'hilang' ? 'tidak ditemukan' : 'Ukuran file');
            } finally {
                pastikan($disk->put($path, $bytes));
            }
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
