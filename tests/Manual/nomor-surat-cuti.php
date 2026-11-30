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
use App\Services\Cuti\NomorSuratCutiService;
use App\Services\Cuti\PengajuanCutiService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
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

function data(): array
{
    return array_map(
        fn($model) => $model::count(),
        [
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
        ]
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

$service = app(NomorSuratCutiService::class);
$pengajuanService = app(PengajuanCutiService::class);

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

function ditolak(
    callable $aksi,
    string $kelas,
    ?string $field = null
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
            sama(true, isset($e->errors()[$field]));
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
    bool $transaksi = false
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

function template(
    string $format = '{nomor_urut}/CUTI/{bulan_romawi}/{tahun}'
): array {
    return [
        'format_nomor_surat' => $format,
    ];
}

function pengajuan(array $attributes = []): array
{
    return array_replace([
        'pengajuan_cuti_id' => 123,
        'nomor_pengajuan' => 'CUTI-20261130-000123',
        'jenis_cuti_id' => 1,
        'tanggal_pengajuan' => '2026-11-30',
        'kebijakan_snapshot' => [
            'jenis_cuti_id' => 1,
            'kode' => 'CT',
            'nama' => 'Cuti Tahunan',
        ],
    ], $attributes);
}

function jenis(): JenisCuti
{
    return JenisCuti::create([
        'kode' => 'T-' . Str::upper(Str::random(6)),
        'nama' => 'Cuti Pengujian Nomor Surat',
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
    ]);
}

function buatPengajuan(
    int $pegawaiId = 2
): PengajuanCuti {
    global $pengajuanService;

    $pegawai = Pegawai::findOrFail($pegawaiId);

    $pegawai->update([
        'tanggal_masuk' => '2020-01-01',
    ]);

    $jenis = jenis();

    $draft = $pengajuanService->buatDraft(
        $pegawai->user_id,
        $jenis->id,
        '2026-11-30',
        '2026-12-06',
        'Pengujian nomor surat cuti'
    );

    return prosesSubmitUntukPengujian($pengajuanService, $pegawai->user_id,
        $draft->id
    );
}

function snapshotPengajuan(
    PengajuanCuti $pengajuan
): array {
    return [
        'pengajuan_cuti_id' => (int) $pengajuan->id,
        'nomor_pengajuan' => $pengajuan->nomor_pengajuan,
        'jenis_cuti_id' => (int) $pengajuan->jenis_cuti_id,
        'tanggal_pengajuan' => $pengajuan
            ->tanggal_pengajuan
            ->toDateString(),
        'kebijakan_snapshot' => $pengajuan
            ->kebijakan_snapshot,
    ];
}

function buatSurat(
    PengajuanCuti $pengajuan,
    string $nomor,
    string $status = 'final',
    int $versi = 1,
    bool $latest = true
): SuratPermohonanCuti {
    $userId = Pegawai::findOrFail(
        $pengajuan->pegawai_id
    )->user_id;

    $master = User::where(
        'role',
        'master'
    )->firstOrFail();

    $template = TemplateSuratCuti::create([
        'kode_template' => 'TEST-' . Str::random(12),
        'nama_template' => 'Template Pengujian Nomor',
        'versi' => 1,
        'nama_perusahaan' => 'PDAM Pengujian',
        'format_nomor_surat' => '{nomor_urut}/CUTI/{tahun}',
        'isi_pembuka' => 'Pembuka',
        'isi_penutup' => 'Penutup',
        'dibuat_oleh' => $master->id,
        'is_active' => false,
    ]);

    $ttd = TandaTanganPengguna::create([
        'user_id' => $userId,
        'versi' => (int) TandaTanganPengguna::where(
            'user_id',
            $userId
        )->max('versi') + 1,
        'metode' => 'upload',
        'file_path' => 'testing/ttd.png',
        'file_hash' => hash('sha256', 'ttd'),
        'mime_type' => 'image/png',
        'ukuran_file' => 100,
        'lebar' => 100,
        'tinggi' => 50,
        'is_active' => false,
    ]);

    return SuratPermohonanCuti::create([
        'pengajuan_cuti_id' => $pengajuan->id,
        'template_surat_cuti_id' => $template->id,
        'tanda_tangan_pemohon_id' => $ttd->id,
        'persetujuan_cuti_id' => null,
        'nomor_surat' => $nomor,
        'versi' => $versi,
        'status_dokumen' => $status,
        'status_pengajuan_snapshot' => $pengajuan->status,
        'template_snapshot' => $template->snapshotTemplate(),
        'pemohon_snapshot' => $pengajuan->pemohon_snapshot,
        'pengajuan_snapshot' => snapshotPengajuan($pengajuan),
        'detail_snapshot' => $pengajuan->details()->get()->toArray(),
        'persetujuan_snapshot' => $pengajuan->persetujuans()->get()->toArray(),
        'tanda_tangan_snapshot' => [
            'tanda_tangan_id' => $ttd->id,
            'user_id' => $userId,
        ],
        'file_path' => null,
        'file_hash' => null,
        'ukuran_file' => null,
        'token_verifikasi' => bin2hex(random_bytes(32)),
        'is_latest' => $latest,
        'dibuat_oleh' => $userId,
        'diterbitkan_pada' => $status === 'preview'
            ? null
            : now(),
    ]);
}

$awal = data();

$waktu = CarbonImmutable::parse(
    '2026-11-23 09:00:00',
    'Asia/Jakarta'
);

Carbon::setTestNow($waktu);
CarbonImmutable::setTestNow($waktu);

echo "\nPENGUJIAN NOMOR SURAT CUTI\n\n";

try {
    uji('Kelengkapan delapan placeholder', function () use ($service) {
        sama([
            'nomor_pengajuan' => 'CUTI-20261130-000123',
            'id_pengajuan' => '123',
            'nomor_urut' => '000123',
            'tahun' => '2026',
            'bulan' => '11',
            'bulan_romawi' => 'XI',
            'tanggal' => '30',
            'kode_jenis_cuti' => 'CT',
        ], $service->buatPlaceholder(pengajuan()));
    });

    $formats = [
        '{nomor_urut}/CUTI/{bulan_romawi}/{tahun}'
        => '000123/CUTI/XI/2026',
        '{nomor_pengajuan}'
        => 'CUTI-20261130-000123',
        '{id_pengajuan}/{kode_jenis_cuti}/{tahun}'
        => '123/CT/2026',
        '{nomor_urut}/{tanggal}/{bulan}/{tahun}'
        => '000123/30/11/2026',
        'PDAM-{kode_jenis_cuti}-{nomor_urut}-{tahun}'
        => 'PDAM-CT-000123-2026',
    ];

    foreach ($formats as $format => $expected) {
        uji(
            "Rendering $format",
            function () use ($service, $format, $expected) {
                sama(
                    $expected,
                    $service->renderNomor(
                        template($format),
                        pengajuan()
                    )
                );
            }
        );
    }

    $romawi = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    foreach ($romawi as $bulan => $nilai) {
        uji(
            "Bulan Romawi $bulan menjadi $nilai",
            function () use ($service, $bulan, $nilai) {
                sama(
                    "000123/CUTI/$nilai/2026",
                    $service->renderNomor(
                        template(),
                        pengajuan([
                            'tanggal_pengajuan' => sprintf(
                                '2026-%02d-01',
                                $bulan
                            ),
                        ])
                    )
                );
            }
        );
    }

    uji('Format tanpa identitas unik ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template('CUTI/{tahun}'),
                pengajuan()
            ),
            ValidationException::class,
            'format_nomor_surat'
        );
    });

    uji('Placeholder tidak dikenal ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template('{nomor_urut}/{nama_pegawai}'),
                pengajuan()
            ),
            ValidationException::class,
            'format_nomor_surat'
        );
    });

    uji('Format kosong ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template(''),
                pengajuan()
            ),
            ValidationException::class
        );
    });

    foreach (
        [
            '2026-02-29',
            '2026-02-30',
            '2026-04-31',
            '2026-13-01',
            '2026-00-01',
            '2026-11-00',
            '30-11-2026',
        ] as $tanggal
    ) {
        uji(
            "Tanggal tidak valid $tanggal ditolak",
            function () use ($service, $tanggal) {
                ditolak(
                    fn() => $service->renderNomor(
                        template(),
                        pengajuan([
                            'tanggal_pengajuan' => $tanggal,
                        ])
                    ),
                    RuntimeException::class
                );
            }
        );
    }

    uji('Tanggal tahun kabisat diterima', function () use ($service) {
        sama(
            '000123/CUTI/II/2028',
            $service->renderNomor(
                template(),
                pengajuan([
                    'tanggal_pengajuan' => '2028-02-29',
                ])
            )
        );
    });

    uji('Nomor tepat 150 karakter diterima', function () use ($service) {
        $nomor = $service->renderNomor(
            template(
                str_repeat('A', 130) . '{nomor_pengajuan}'
            ),
            pengajuan([
                'nomor_pengajuan' => str_repeat('B', 20),
            ])
        );

        sama(150, strlen($nomor));
        sama(
            str_repeat('A', 130) . str_repeat('B', 20),
            $nomor
        );
    });

    uji('Nomor 151 karakter ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template(
                    str_repeat('A', 130) . '{nomor_pengajuan}'
                ),
                pengajuan([
                    'nomor_pengajuan' => str_repeat('B', 21),
                ])
            ),
            ValidationException::class,
            'nomor_surat'
        );
    });

    uji('Karakter terlarang pada hasil nomor ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template('{nomor_urut}/{kode_jenis_cuti}'),
                pengajuan([
                    'kebijakan_snapshot' => [
                        'jenis_cuti_id' => 1,
                        'kode' => '<CT>',
                    ],
                ])
            ),
            ValidationException::class,
            'nomor_surat'
        );
    });

    uji('ID jenis cuti tidak konsisten ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template(),
                pengajuan([
                    'jenis_cuti_id' => 2,
                ])
            ),
            RuntimeException::class
        );
    });

    uji('Snapshot kebijakan kosong ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template(),
                pengajuan([
                    'kebijakan_snapshot' => [],
                ])
            ),
            RuntimeException::class
        );
    });

    uji('Snapshot kebijakan tanpa kode ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template(),
                pengajuan([
                    'kebijakan_snapshot' => [
                        'jenis_cuti_id' => 1,
                    ],
                ])
            ),
            RuntimeException::class
        );
    });

    uji('ID pengajuan nol ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template(),
                pengajuan([
                    'pengajuan_cuti_id' => 0,
                ])
            ),
            RuntimeException::class
        );
    });

    uji('ID pengajuan negatif ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template(),
                pengajuan([
                    'pengajuan_cuti_id' => -1,
                ])
            ),
            RuntimeException::class
        );
    });

    uji('Nomor pengajuan kosong ditolak', function () use ($service) {
        ditolak(
            fn() => $service->renderNomor(
                template(),
                pengajuan([
                    'nomor_pengajuan' => '',
                ])
            ),
            RuntimeException::class
        );
    });

    uji('ID satu digit memiliki padding enam digit', function () use ($service) {
        sama(
            '000001/CUTI/XI/2026',
            $service->renderNomor(
                template(),
                pengajuan([
                    'pengajuan_cuti_id' => 1,
                ])
            )
        );
    });

    uji('ID lebih dari enam digit tidak terpotong', function () use ($service) {
        sama(
            '1234567/CUTI/XI/2026',
            $service->renderNomor(
                template(),
                pengajuan([
                    'pengajuan_cuti_id' => 1234567,
                ])
            )
        );
    });

    uji('Rendering bersifat deterministik', function () use ($service) {
        $pertama = $service->renderNomor(
            template(),
            pengajuan()
        );

        $kedua = $service->renderNomor(
            template(),
            pengajuan()
        );

        sama($pertama, $kedua);
    });

    uji('Penetapan nomor tanpa transaksi ditolak', function () use ($service) {
        ditolak(
            fn() => $service->buatNomor(
                template(),
                pengajuan()
            ),
            LogicException::class
        );
    });

    uji('Penetapan nomor dalam transaksi berhasil', function () use ($service) {
        sama(
            '000123/CUTI/XI/2026',
            $service->buatNomor(
                template(),
                pengajuan()
            )
        );
    }, true);

    uji('Penomoran menggunakan pengajuan sebenarnya', function () use ($service) {
        $p = buatPengajuan();

        $snapshot = snapshotPengajuan($p);

        sama(
            sprintf(
                '%06d/CUTI/XI/2026',
                $p->id
            ),
            $service->buatNomor(
                template(),
                $snapshot
            )
        );

        sama(0, SuratPermohonanCuti::count());
    }, true);

    uji('Nomor berbeda untuk dua pengajuan', function () use ($service) {
        $p1 = buatPengajuan(2);
        $p2 = buatPengajuan(3);

        $nomor1 = $service->buatNomor(
            template(),
            snapshotPengajuan($p1)
        );

        $nomor2 = $service->buatNomor(
            template(),
            snapshotPengajuan($p2)
        );

        sama(true, $nomor1 !== $nomor2);
    }, true);

    foreach (
        [
            'preview',
            'final',
            'superseded',
        ] as $status
    ) {
        uji(
            "Bentrok nomor dengan surat $status milik pengajuan lain ditolak",
            function () use ($service, $status) {
                $p1 = buatPengajuan(2);
                $p2 = buatPengajuan(3);

                $snapshot = snapshotPengajuan($p2);

                $nomor = $service->renderNomor(
                    template(),
                    $snapshot
                );

                $surat = buatSurat(
                    $p1,
                    $nomor,
                    $status,
                    1,
                    $status !== 'superseded'
                );

                $sebelum = $surat->fresh()->getAttributes();

                ditolak(
                    fn() => $service->buatNomor(
                        template(),
                        $snapshot
                    ),
                    ValidationException::class
                );

                sama(
                    $sebelum,
                    $surat->fresh()->getAttributes()
                );

                sama(1, SuratPermohonanCuti::count());
            },
            true
        );
    }

    uji('Nomor yang sama untuk pengajuan yang sama diterima', function () use ($service) {
        $p = buatPengajuan();

        $snapshot = snapshotPengajuan($p);

        $nomor = $service->buatNomor(
            template(),
            $snapshot
        );

        $surat = buatSurat($p, $nomor);

        $sebelum = $surat->fresh()->getAttributes();

        sama(
            $nomor,
            $service->buatNomor(
                template(),
                $snapshot
            )
        );

        sama(
            $sebelum,
            $surat->fresh()->getAttributes()
        );

        sama(1, SuratPermohonanCuti::count());
    }, true);

    uji('Nomor yang sama pada riwayat pengajuan sendiri diterima', function () use ($service) {
        $p = buatPengajuan();

        $snapshot = snapshotPengajuan($p);

        $nomor = $service->buatNomor(
            template(),
            $snapshot
        );

        buatSurat(
            $p,
            $nomor,
            'superseded',
            1,
            false
        );

        buatSurat(
            $p,
            $nomor,
            'final',
            2,
            true
        );

        sama(
            $nomor,
            $service->buatNomor(
                template(),
                $snapshot
            )
        );

        sama(2, SuratPermohonanCuti::count());
    }, true);

    uji('Penomoran tidak membuat atau mengubah record', function () use ($service) {
        $p = buatPengajuan();

        $snapshot = snapshotPengajuan($p);

        $sebelum = [
            data(),
            $p->fresh()->getAttributes(),
            $p->details()->get()->toArray(),
            $p->persetujuans()->get()->toArray(),
        ];

        $service->buatNomor(
            template(),
            $snapshot
        );

        $sesudah = [
            data(),
            $p->fresh()->getAttributes(),
            $p->details()->get()->toArray(),
            $p->persetujuans()->get()->toArray(),
        ];

        sama($sebelum, $sesudah);
    }, true);
} finally {
    Carbon::setTestNow();
    CarbonImmutable::setTestNow();

    if (DB::transactionLevel() > 0) {
        DB::rollBack(0);
    }
}

uji('Seluruh data pengujian berhasil di-rollback', function () use ($awal) {
    sama($awal, data());
});

uji('Transaction level kembali nol', function () {
    sama(0, DB::transactionLevel());
});

echo "\n========================================\n";
echo 'Total pengujian : ' . ($pass + $fail) . "\n";
echo "PASS            : $pass\n";
echo "FAIL            : $fail\n";
echo "========================================\n";

exit($fail === 0 ? 0 : 1);
