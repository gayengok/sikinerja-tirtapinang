<?php

use App\Models\AturanPembatasanCuti;
use App\Models\JenisCuti;
use App\Models\KuotaCuti;
use App\Models\MutasiKuotaCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Services\Cuti\PembatasanCutiService;
use App\Services\Cuti\PenghangusanHakCutiService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

if (!app()->environment('local', 'testing')) {
    exit("Pengujian hanya diperbolehkan pada environment local atau testing.\n");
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

function ditolak(callable $callback): void
{
    try {
        $callback();
    } catch (ValidationException $e) {
        sama(true, isset($e->errors()['jenis_cuti_id']));
        return;
    }

    throw new RuntimeException(
        'ValidationException tidak terjadi.'
    );
}

function uji(string $nama, callable $callback): void
{
    global $pass, $fail;

    $level = DB::transactionLevel();

    DB::beginTransaction();

    try {
        $callback();

        $pass++;

        echo "[PASS] {$nama}\n";
    } catch (Throwable $e) {
        $fail++;

        echo "[FAIL] {$nama}\n";
        echo '       ' . get_class($e) . "\n";
        echo '       ' . $e->getMessage() . "\n";
    } finally {
        while (DB::transactionLevel() > $level) {
            DB::rollBack();
        }
    }
}

function dataAwal(): array
{
    return [
        'kuota' => KuotaCuti::query()
            ->orderBy('id')
            ->get()
            ->map(fn($item) => $item->getAttributes())
            ->all(),

        'mutasi' => MutasiKuotaCuti::query()
            ->orderBy('id')
            ->get()
            ->map(fn($item) => $item->getAttributes())
            ->all(),

        'pengajuan' => PengajuanCuti::query()
            ->orderBy('id')
            ->get()
            ->map(fn($item) => $item->getAttributes())
            ->all(),

        'detail' => DB::table('detail_pengajuan_cuti')
            ->orderBy('id')
            ->get()
            ->map(fn($item) => (array) $item)
            ->all(),

        'aturan' => AturanPembatasanCuti::query()
            ->orderBy('id')
            ->get()
            ->map(fn($item) => $item->getAttributes())
            ->all(),
    ];
}

echo "\n";
echo "PENGUJIAN PEMBATASAN HAK CUTI\n";
echo "========================================\n\n";

$awal = dataAwal();

try {
    if (DB::transactionLevel() !== 0) {
        throw new RuntimeException(
            'Transaction level awal harus nol.'
        );
    }

    $tahunan = JenisCuti::query()
        ->where('kode', 'CT-PDAM')
        ->firstOrFail();

    $haji = JenisCuti::query()
        ->where('kode', 'CH-PDAM')
        ->firstOrFail();

    $aturan = AturanPembatasanCuti::query()
        ->where('jenis_cuti_pemicu_id', $haji->id)
        ->where('jenis_cuti_target_id', $tahunan->id)
        ->where('periode', 'tahun_berjalan')
        ->where('tindakan', 'hilangkan_hak')
        ->where('is_active', true)
        ->firstOrFail();

    $master = User::query()
        ->where('role', 'master')
        ->firstOrFail();

    $tahun = (int) now('Asia/Jakarta')->year;

    $kuota = KuotaCuti::query()
        ->where('jenis_cuti_id', $tahunan->id)
        ->where('tahun', $tahun)
        ->where('is_active', true)
        ->where('kuota_terpakai', 0)
        ->where('kuota_direservasi', 0)
        ->where('kuota_hangus', 0)
        ->whereNotNull('kuota_dasar')
        ->whereNotIn(
            'pegawai_id',
            PengajuanCuti::query()
                ->select('pegawai_id')
                ->whereNotIn('status', [
                    'draft',
                    'rejected',
                    'cancelled',
                ])
        )
        ->whereNotIn(
            'pegawai_id',
            DB::table('riwayat_cuti_pegawai')
                ->select('pegawai_id')
        )
        ->firstOrFail();

    $pegawai = Pegawai::findOrFail(
        $kuota->pegawai_id
    );

    $pembatasan = app(
        PembatasanCutiService::class
    );

    $penghangusan = app(
        PenghangusanHakCutiService::class
    );

    $tanggal = CarbonImmutable::create(
        $tahun,
        12,
        20,
        0,
        0,
        0,
        'Asia/Jakarta'
    );

    echo "Pegawai pengujian : {$pegawai->nama}\n";
    echo "ID kuota tahunan  : {$kuota->id}\n";
    echo "Tahun pengujian   : {$tahun}\n";
    echo "Aturan pembatasan : {$aturan->id}\n\n";

    $siapkanKuota = function (
        int $dasar = 12,
        int $akumulasi = 0,
        int $terpakai = 0,
        int $reservasi = 0,
        int $hangus = 0
    ) use ($kuota): KuotaCuti {
        $item = KuotaCuti::findOrFail($kuota->id);

        $item->forceFill([
            'kuota_dasar' => $dasar,
            'kuota_akumulasi' => $akumulasi,
            'kuota_penyesuaian' => 0,
            'kuota_terpakai' => $terpakai,
            'kuota_direservasi' => $reservasi,
            'kuota_hangus' => $hangus,
            'is_active' => true,
        ])->saveOrFail();

        $item = $item->fresh();

        $mutasiTerakhir = MutasiKuotaCuti::query()
            ->where('kuota_cuti_id', $item->id)
            ->orderByDesc('id')
            ->firstOrFail();

        $mutasiTerakhir->forceFill([
            'saldo_sesudah' => $item->snapshotSaldo(),
        ])->saveOrFail();

        return $item;
    };

    $buatPengajuan = function (
        JenisCuti $jenis,
        string $status,
        string $statusDetail,
        ?int $tahunPengajuan = null
    ) use (
        $pegawai,
        $tahun,
        $tanggal
    ): PengajuanCuti {
        $tahunPengajuan ??= $tahun;

        $hari = $tanggal
            ->setYear($tahunPengajuan)
            ->toDateString();

        $item = new PengajuanCuti();

        $item->forceFill([
            'pegawai_id' => $pegawai->id,
            'jenis_cuti_id' => $jenis->id,
            'role_pemohon' => 'pegawai',
            'tanggal_mulai' => $hari,
            'tanggal_selesai' => $hari,
            'jumlah_hari_diajukan' => 1,
            'jumlah_hari_disetujui' =>
            $status === 'approved' ? 1 : 0,
            'alasan' => 'Pengujian pembatasan hak cuti',
            'status' => $status,
            'kebijakan_snapshot' => [],
            'pemohon_snapshot' => [],
        ]);

        $item->saveOrFail();

        $item->details()->create([
            'tanggal' => $hari,
            'is_hari_kerja' => true,
            'dihitung_kuota' => true,
            'status' => $statusDetail,
        ]);

        return $item;
    };

    $proses = function (
        PengajuanCuti $pengajuan
    ) use (
        $penghangusan,
        $tanggal,
        $master
    ): void {
        $penghangusan->proses(
            $pengajuan,
            [$tanggal->toDateString()],
            $master->id
        );
    };

    $validasi = function (
        JenisCuti $jenis
    ) use (
        $pembatasan,
        $pegawai,
        $tanggal
    ): void {
        $pembatasan->validasiPengajuan(
            $pegawai,
            $jenis,
            $tanggal,
            $tanggal
        );
    };

    $mutasiPenghangusan = function (
        PengajuanCuti $pengajuan
    ) use ($kuota) {
        return MutasiKuotaCuti::query()
            ->where('kuota_cuti_id', $kuota->id)
            ->where(
                'jenis_mutasi',
                MutasiKuotaCuti::JENIS_KEDALUWARSA
            )
            ->where(
                'metadata->pengajuan_pemicu_id',
                $pengajuan->id
            );
    };

    uji('Aturan Haji terhadap Tahunan aktif', function () use (
        $pembatasan,
        $haji,
        $aturan
    ) {
        sama(
            true,
            $pembatasan
                ->ambilAturanPemicu($haji)
                ->contains('id', $aturan->id)
        );
    });

    uji('Haji boleh diajukan tanpa penggunaan tahunan', function () use (
        $siapkanKuota,
        $validasi,
        $haji
    ) {
        $siapkanKuota();

        $validasi($haji);
    });

    uji('Haji boleh diajukan setelah tahunan digunakan sebagian', function () use (
        $siapkanKuota,
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        $siapkanKuota(12, 0, 4);

        $buatPengajuan(
            $tahunan,
            'approved',
            'approved'
        );

        $validasi($haji);
    });

    uji('Haji boleh diajukan setelah tahunan habis', function () use (
        $siapkanKuota,
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        $siapkanKuota(12, 0, 12);

        $buatPengajuan(
            $tahunan,
            'approved',
            'approved'
        );

        $validasi($haji);
    });

    uji('Haji ditolak ketika tahunan masih pending', function () use (
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        $buatPengajuan(
            $tahunan,
            'pending_atasan',
            'pending'
        );

        ditolak(fn() => $validasi($haji));
    });

    uji('Haji ditolak ketika tahunan pending direktur', function () use (
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        $buatPengajuan(
            $tahunan,
            'pending_direktur',
            'approved'
        );

        ditolak(fn() => $validasi($haji));
    });

    uji('Draft tahunan tidak menghalangi Haji', function () use (
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        $buatPengajuan(
            $tahunan,
            'draft',
            'pending'
        );

        $validasi($haji);
    });

    uji('Draft Haji tidak menghalangi tahunan', function () use (
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        $buatPengajuan(
            $haji,
            'draft',
            'pending'
        );

        $validasi($tahunan);
    });

    uji('Haji pending memblokir pengajuan tahunan', function () use (
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        $buatPengajuan(
            $haji,
            'pending_atasan',
            'pending'
        );

        ditolak(fn() => $validasi($tahunan));
    });

    uji('Haji ditolak tidak membatasi tahunan', function () use (
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        $buatPengajuan(
            $haji,
            'rejected',
            'rejected'
        );

        $validasi($tahunan);
    });

    uji('Haji dibatalkan tidak membatasi tahunan', function () use (
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        $buatPengajuan(
            $haji,
            'cancelled',
            'cancelled'
        );

        $validasi($tahunan);
    });

    uji('Haji disetujui memblokir tahunan', function () use (
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        $buatPengajuan(
            $haji,
            'approved',
            'approved'
        );

        ditolak(fn() => $validasi($tahunan));
    });

    uji('Draft Haji tidak mengubah saldo tahunan', function () use (
        $siapkanKuota,
        $buatPengajuan,
        $haji
    ) {
        $item = $siapkanKuota(12, 0, 4);

        $sebelum = $item->snapshotSaldo();

        $buatPengajuan(
            $haji,
            'draft',
            'pending'
        );

        sama(
            $sebelum,
            $item->fresh()->snapshotSaldo()
        );
    });

    uji('Haji pending tidak menghanguskan saldo tahunan', function () use (
        $siapkanKuota,
        $buatPengajuan,
        $haji
    ) {
        $item = $siapkanKuota(12, 0, 4);

        $sebelum = $item->snapshotSaldo();

        $buatPengajuan(
            $haji,
            'pending_atasan',
            'pending'
        );

        sama(
            $sebelum,
            $item->fresh()->snapshotSaldo()
        );
    });

    $skenario = [
        [
            'nama' => 'Tahunan 12 hari belum digunakan',
            'dasar' => 12,
            'akumulasi' => 0,
            'terpakai' => 0,
            'hangus_awal' => 0,
            'hangus_baru' => 12,
        ],
        [
            'nama' => 'Tahunan 12 hari terpakai 4',
            'dasar' => 12,
            'akumulasi' => 0,
            'terpakai' => 4,
            'hangus_awal' => 0,
            'hangus_baru' => 8,
        ],
        [
            'nama' => 'Tahunan 18 hari terpakai 5',
            'dasar' => 12,
            'akumulasi' => 6,
            'terpakai' => 5,
            'hangus_awal' => 0,
            'hangus_baru' => 13,
        ],
        [
            'nama' => 'Tahunan 24 hari terpakai 10',
            'dasar' => 12,
            'akumulasi' => 12,
            'terpakai' => 10,
            'hangus_awal' => 0,
            'hangus_baru' => 14,
        ],
        [
            'nama' => 'Tahunan sudah habis digunakan',
            'dasar' => 12,
            'akumulasi' => 0,
            'terpakai' => 12,
            'hangus_awal' => 0,
            'hangus_baru' => 0,
        ],
        [
            'nama' => 'Tahunan memiliki penghangusan sebelumnya',
            'dasar' => 12,
            'akumulasi' => 0,
            'terpakai' => 4,
            'hangus_awal' => 2,
            'hangus_baru' => 6,
        ],
    ];

    foreach ($skenario as $s) {
        uji($s['nama'], function () use (
            $s,
            $siapkanKuota,
            $buatPengajuan,
            $proses,
            $mutasiPenghangusan,
            $haji
        ) {
            $item = $siapkanKuota(
                $s['dasar'],
                $s['akumulasi'],
                $s['terpakai'],
                0,
                $s['hangus_awal']
            );

            $pengajuan = $buatPengajuan(
                $haji,
                'approved',
                'approved'
            );

            $proses($pengajuan);

            $hasil = $item->fresh();

            sama(
                $s['dasar'],
                (int) $hasil->kuota_dasar
            );

            sama(
                $s['akumulasi'],
                (int) $hasil->kuota_akumulasi
            );

            sama(
                $s['terpakai'],
                (int) $hasil->kuota_terpakai
            );

            sama(
                $s['hangus_awal'] + $s['hangus_baru'],
                (int) $hasil->kuota_hangus
            );

            sama(0, (int) $hasil->sisa_kuota);

            sama(false, (bool) $hasil->is_active);

            if ($s['hangus_baru'] > 0) {
                sama(
                    1,
                    $mutasiPenghangusan($pengajuan)->count()
                );

                $mutasi = $mutasiPenghangusan(
                    $pengajuan
                )->firstOrFail();

                sama(
                    $s['hangus_baru'],
                    (int) $mutasi->jumlah_hari
                );

                sama(
                    'hilangkan_hak',
                    $mutasi->metadata['alasan']
                );
            } else {
                sama(
                    0,
                    $mutasiPenghangusan($pengajuan)->count()
                );
            }
        });
    }

    uji('Riwayat tahunan approved tetap tersimpan', function () use (
        $siapkanKuota,
        $buatPengajuan,
        $proses,
        $haji,
        $tahunan
    ) {
        $siapkanKuota(12, 0, 4);

        $riwayat = $buatPengajuan(
            $tahunan,
            'approved',
            'approved'
        );

        $sebelum = $riwayat->fresh()->getAttributes();

        $pengajuan = $buatPengajuan(
            $haji,
            'approved',
            'approved'
        );

        $proses($pengajuan);

        sama(
            $sebelum,
            $riwayat->fresh()->getAttributes()
        );
    });

    uji('Penghangusan ditolak jika masih ada reservasi', function () use (
        $siapkanKuota,
        $buatPengajuan,
        $proses,
        $haji
    ) {
        $item = $siapkanKuota(12, 0, 4, 2);

        $sebelum = $item->snapshotSaldo();

        $pengajuan = $buatPengajuan(
            $haji,
            'approved',
            'approved'
        );

        ditolak(fn() => $proses($pengajuan));

        sama(
            $sebelum,
            $item->fresh()->snapshotSaldo()
        );
    });

    uji('Penghangusan ditolak jika tahunan masih pending', function () use (
        $siapkanKuota,
        $buatPengajuan,
        $proses,
        $haji,
        $tahunan
    ) {
        $item = $siapkanKuota();

        $sebelum = $item->snapshotSaldo();

        $buatPengajuan(
            $tahunan,
            'pending_atasan',
            'pending'
        );

        $pengajuan = $buatPengajuan(
            $haji,
            'approved',
            'approved'
        );

        ditolak(fn() => $proses($pengajuan));

        sama(
            $sebelum,
            $item->fresh()->snapshotSaldo()
        );
    });

    uji('Penghangusan ulang tidak menggandakan mutasi', function () use (
        $siapkanKuota,
        $buatPengajuan,
        $proses,
        $mutasiPenghangusan,
        $haji
    ) {
        $item = $siapkanKuota(12, 0, 4);

        $pengajuan = $buatPengajuan(
            $haji,
            'approved',
            'approved'
        );

        $proses($pengajuan);

        $sebelum = $item->fresh()->snapshotSaldo();

        $proses($pengajuan);

        sama(
            $sebelum,
            $item->fresh()->snapshotSaldo()
        );

        sama(
            1,
            $mutasiPenghangusan($pengajuan)->count()
        );
    });

    uji('Pembatasan hanya berlaku pada tahun terkait', function () use (
        $buatPengajuan,
        $pembatasan,
        $pegawai,
        $tahun,
        $haji,
        $tahunan
    ) {
        $buatPengajuan(
            $haji,
            'approved',
            'approved'
        );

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
                $tahun + 1
            )
        );
    });

    uji('Pending tidak dianggap penghangusan final', function () use (
        $buatPengajuan,
        $pembatasan,
        $pegawai,
        $tahun,
        $haji,
        $tahunan
    ) {
        $buatPengajuan(
            $haji,
            'pending_direktur',
            'approved'
        );

        sama(
            true,
            $pembatasan->hakDibatasi(
                $pegawai,
                $tahunan,
                $tahun,
                true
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
    });

    uji('Aturan nonaktif tidak membatasi tahunan', function () use (
        $aturan,
        $buatPengajuan,
        $validasi,
        $haji,
        $tahunan
    ) {
        AturanPembatasanCuti::query()
            ->whereKey($aturan->id)
            ->update(['is_active' => false]);

        $buatPengajuan(
            $haji,
            'approved',
            'approved'
        );

        $validasi($tahunan);
    });
} catch (Throwable $e) {
    $fail++;

    echo "[FAIL] Persiapan pengujian\n";
    echo '       ' . get_class($e) . "\n";
    echo '       ' . $e->getMessage() . "\n";
} finally {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
}

uji('Data database kembali seperti semula', function () use (
    $awal
) {
    sama($awal, dataAwal());
});

if (DB::transactionLevel() === 0) {
    $pass++;

    echo "[PASS] Transaction level kembali nol\n";
} else {
    $fail++;

    echo "[FAIL] Transaction level tidak nol\n";
}

echo "\n";
echo "========================================\n";
echo 'Total pengujian : ' . ($pass + $fail) . "\n";
echo "PASS            : {$pass}\n";
echo "FAIL            : {$fail}\n";
echo "========================================\n";

exit($fail === 0 ? 0 : 1);