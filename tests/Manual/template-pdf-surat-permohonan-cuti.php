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

function html(array $data): string
{
    return view('pdf.cuti.surat-permohonan', $data)->render();
}

function xpath(string $html): DOMXPath
{
    $dom = new DOMDocument();
    $lama = libxml_use_internal_errors(true);
    try {
        pastikan($dom->loadHTML($html, LIBXML_NONET));
        return new DOMXPath($dom);
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($lama);
    }
}

function jumlah(DOMXPath $x, string $query): int
{
    return $x->query($query)->length;
}

function teks(DOMXPath $x, string $query): string
{
    $node = $x->query($query)->item(0);
    pastikan($node !== null, $query);
    return trim($node->textContent);
}

function periksaRingkasan(DOMXPath $x, array $d): void
{
    foreach (
        [
            'Nama' => $d['pemohon']['nama'],
            'Jenis cuti' => $d['pengajuan']['jenis_cuti'],
            'Tanggal mulai' => $d['pengajuan']['tanggal_mulai_label'],
            'Tanggal selesai' => $d['pengajuan']['tanggal_selesai_label'],
            'Lama cuti' => $d['pengajuan']['jumlah_hari_label'],
            'Alasan' => $d['pengajuan']['alasan'],
        ] as $label => $nilai
    ) {
        sama($nilai, teks($x, '//td[@class="kolom-label" and normalize-space(.)="' . $label . '"]/following-sibling::td[2]'));
    }

    sama(0, jumlah($x, '//*[@class="detail-cuti" or @class="detail-table" or @class="detail-ringkasan" or @class="detail-judul"]'));
    sama(3, jumlah($x, '//table'));
}

$awal = data();
$asli = config('filesystems.disks.local');

$root = storage_path(
    'framework/testing/template-pdf-' . Str::uuid()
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

echo "\nPENGUJIAN TEMPLATE PDF SURAT PERMOHONAN CUTI\n\n";

try {
    foreach ([2, 1, 10] as $pegawaiId) {
        $pegawai = Pegawai::findOrFail($pegawaiId);

        $ttd = $tandaTanganService->simpanDariCanvas(
            $pegawai->user_id,
            urlPng()
        );

        $idsTandaTangan[] = $ttd->id;
    }

    foreach ([2, 1, 10] as $pegawaiId) {
        uji("HTML hierarki pegawai $pegawaiId", function () use ($pegawaiId) {
            $d = render(snapshot(fixture($pegawaiId)));
            $x = xpath(html($d));
            sama($d['surat']['judul_surat'], teks($x, '//h1'));
            sama('Nomor: ' . $d['surat']['nomor_surat'], teks($x, '//div[@class="nomor-surat"]'));
            sama($d['perusahaan']['nama'], teks($x, '//div[@class="nama-perusahaan"]'));
            sama($d['pemohon']['nama'], teks($x, '//div[@class="nama-pemohon"]'));
            sama($d['surat']['tempat_tanggal_terbit'], teks($x, '//div[@class="tempat-tanggal"]'));
            sama($d['surat']['isi_pembuka'], teks($x, '//div[@class="narasi pembuka"]'));
            sama($d['surat']['isi_penutup'], teks($x, '//div[@class="narasi penutup"]'));
            sama($d['pengajuan']['alasan'], teks($x, '//td[@class="kolom-nilai alasan"]'));
            sama(7, count($d['detail']['daftar']));
            periksaRingkasan($x, $d);
            sama(1, jumlah($x, '//img'));
            sama($d['tanda_tangan']['data_uri'], teks($x, '//img[@class="tanda-tangan"]/@src'));
        });
    }
    foreach ([true, false] as $tampil) {
        uji('Visibilitas identitas ' . ($tampil ? 'aktif' : 'nonaktif'), function () use ($tampil) {
            template(['pengaturan_tampilan' => ['tampilkan_nip' => $tampil, 'tampilkan_jabatan' => $tampil, 'tampilkan_divisi' => $tampil]]);
            $d = render(snapshot(submit(draft())));
            $x = xpath(html($d));
            foreach (['NIP', 'Jabatan', 'Divisi'] as $label) {
                sama((int) $tampil, jumlah($x, '//td[@class="kolom-label" and normalize-space(.)="' . $label . '"]'));
            }
            sama((int) ($tampil && $d['tanda_tangan']['nip'] !== null), jumlah($x, '//div[@class="nip-pemohon"]'));
        });
    }
    uji('Logo dan kontak perusahaan', function () use ($disk) {
        $path = 'cuti/template/logo/' . Str::uuid() . '.png';
        pastikan($disk->put($path, buatPng()));
        try {
            template(['logo_path' => $path, 'alamat_perusahaan' => 'Alamat Uji', 'telepon_perusahaan' => '0717-123456', 'email_perusahaan' => 'uji@example.com', 'website_perusahaan' => 'https://example.com']);
            $d = render(snapshot(submit(draft())));
            $x = xpath(html($d));
            sama($d['perusahaan']['logo_data_uri'], teks($x, '//img[@class="logo"]/@src'));
            sama('Alamat Uji', teks($x, '//div[@class="alamat-perusahaan"]'));
            sama(3, jumlah($x, '//div[@class="kontak-perusahaan"]'));
            sama(2, jumlah($x, '//img'));
        } finally {
            $disk->delete($path);
        }
    });
    uji('Tanpa logo kontak dan footer', function () {
        template(['footer_surat' => null]);
        $x = xpath(html(render(snapshot(submit(draft())))));
        foreach (['kop-logo', 'alamat-perusahaan', 'kontak-perusahaan', 'footer-surat'] as $kelas) {
            sama(0, jumlah($x, '//*[@class="' . $kelas . '"]'));
        }
    });
    foreach ([['hari_kerja', 5, 2], ['hari_kalender', 7, 0]] as [$metode, $hitung, $kecuali]) {
        uji('Ringkasan ' . $metode, function () use ($metode, $hitung, $kecuali) {
            template();
            $d = render(snapshot(submit(draft(2, ['metode_hitung_hari' => $metode]))));
            $x = xpath(html($d));
            sama($hitung, $d['detail']['jumlah_dihitung']);
            sama($kecuali, $d['detail']['jumlah_dikecualikan']);
            sama(7, count($d['detail']['daftar']));
            sama('30 November 2026', $d['pengajuan']['tanggal_mulai_label']);
            sama('06 Desember 2026', $d['pengajuan']['tanggal_selesai_label']);
            sama($hitung . ($metode === 'hari_kerja' ? ' hari kerja' : ' hari kalender'), $d['pengajuan']['jumlah_hari_label']);
            periksaRingkasan($x, $d);
        });
    }
    uji('Cuti satu hari', function () {
        template();
        $d = render(snapshot(submit(draft(2, [], '2026-11-30', '2026-11-30'))));
        $x = xpath(html($d));
        sama(1, count($d['detail']['daftar']));
        sama(1, $d['detail']['jumlah_dihitung']);
        sama(0, $d['detail']['jumlah_dikecualikan']);
        sama('30 November 2026', $d['pengajuan']['tanggal_mulai_label']);
        sama('30 November 2026', $d['pengajuan']['tanggal_selesai_label']);
        sama('1 hari kerja', $d['pengajuan']['jumlah_hari_label']);
        periksaRingkasan($x, $d);
    });
    foreach ([true, false] as $aktif) {
        foreach ([true, false] as $tersedia) {
            uji('QR aktif=' . (int) $aktif . ' tersedia=' . (int) $tersedia, function () use ($aktif, $tersedia) {
                $d = render(snapshot(fixture()));
                $d['pengaturan']['tampilkan_qr_code'] = $aktif;
                $d['verifikasi'] = ['qr_code_data_uri' => $tersedia ? urlPng() : null, 'url' => 'https://example.com/verifikasi'];
                $x = xpath(html($d));
                $n = (int) ($aktif && $tersedia);
                sama($n, jumlah($x, '//img[@class="qr-code"]'));
                sama($n, jumlah($x, '//div[@class="url-verifikasi"]'));
                if ($n) sama($d['verifikasi']['qr_code_data_uri'], teks($x, '//img[@class="qr-code"]/@src'));
            });
        }
    }
    uji('QR tanpa URL', function () {
        $d = render(snapshot(fixture()));
        $d['verifikasi']['qr_code_data_uri'] = urlPng();
        $x = xpath(html($d));
        sama(1, jumlah($x, '//img[@class="qr-code"]'));
        sama(0, jumlah($x, '//div[@class="url-verifikasi"]'));
    });
    uji('CSS dinamis', function () {
        template(['pengaturan_tampilan' => ['font_family' => 'DejaVu Serif', 'font_size' => 12, 'margin_atas' => 15, 'margin_kanan' => 16, 'margin_bawah' => 17, 'margin_kiri' => 18, 'lebar_logo' => 30, 'tinggi_logo' => 35]]);
        $css = teks(xpath(html(render(snapshot(submit(draft()))))), '//style');
        $css = preg_replace('/\s+/', ' ', $css);
        foreach (['margin: 15mm 16mm 17mm 18mm;', 'font-family: "DejaVu Serif", sans-serif;', 'font-size: 12pt;', 'max-width: 30mm;', 'max-height: 35mm;'] as $nilai) {
            pastikan(str_contains($css, $nilai), $nilai);
        }
    });
    uji('Escaping teks HTML', function () {
        $d = render(snapshot(fixture()));
        $payload = '<script>alert(1)</script><img src=x onerror=alert(2)> & "uji"';
        foreach (['surat.isi_pembuka', 'surat.isi_penutup', 'surat.footer_surat', 'pengajuan.alasan', 'pemohon.nama', 'perusahaan.nama', 'tanda_tangan.nama'] as $key) {
            data_set($d, $key, $payload);
        }
        $x = xpath(html($d));
        sama(0, jumlah($x, '//script | //*[@onerror]'));
        sama(1, jumlah($x, '//img'));
        foreach (['//div[@class="narasi pembuka"]', '//div[@class="narasi penutup"]', '//div[@class="footer-surat"]', '//td[@class="kolom-nilai alasan"]', '//div[@class="nama-perusahaan"]', '//div[@class="nama-pemohon"]'] as $query) {
            sama($payload, teks($x, $query));
        }
    });
    uji('HTML historis tetap sama', function () {
        $p = fixture();
        $s = snapshot($p);
        $surat = buatSurat($s);
        $renderer = app(DataSuratPermohonanCutiService::class);
        $awalHtml = html($renderer->dariSurat($surat->fresh()));
        $p->update(['alasan' => 'Alasan baru']);
        Pegawai::findOrFail($p->pegawai_id)->update(['nama' => 'Nama baru', 'status' => 'nonaktif']);
        TemplateSuratCuti::findOrFail($s['template_surat_cuti_id'])->update(['nama_perusahaan' => 'Perusahaan baru', 'is_active' => false]);
        TandaTanganPengguna::findOrFail($s['tanda_tangan_pemohon_id'])->update(['is_active' => false]);
        sama($awalHtml, html($renderer->dariSurat($surat->fresh())));
    });
    uji('Blade tanpa query dan perubahan data', function () use ($disk) {
        $d = render(snapshot(fixture()));
        $db = keadaanDatabase();
        $files = keadaanStorage($disk);
        $connection = DB::connection();
        $logging = $connection->logging();
        $connection->flushQueryLog();
        $connection->enableQueryLog();
        try {
            html($d);
            sama(0, count($connection->getQueryLog()));
        } finally {
            $connection->flushQueryLog();
            if (!$logging) $connection->disableQueryLog();
        }
        sama($db, keadaanDatabase());
        sama($files, keadaanStorage($disk));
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
