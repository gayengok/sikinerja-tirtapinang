<?php

use App\Models\JenisCuti;
use App\Models\KuotaCuti;
use App\Models\Pegawai;
use App\Services\Cuti\AkumulasiCutiService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

$service = app(AkumulasiCutiService::class);

$pegawai = new Pegawai([
    'status' => 'aktif',
    'tanggal_masuk' => '2020-01-01',
]);

$pegawai->id = 999001;

$jenis = new JenisCuti([
    'kode' => 'TEST-AKUMULASI',
    'nama' => 'Cuti Tahunan',
    'periode_kuota' => 'tahunan',
    'kuota_hari' => 12,
    'minimal_masa_kerja_bulan' => 12,
    'bisa_akumulasi' => true,
    'tambahan_akumulasi_hari' => 6,
    'maksimal_tahun_akumulasi' => 2,
    'tahun_awal_siklus' => 2026,
    'is_active' => true,
]);

$jenis->id = 999001;

$pass = 0;
$fail = 0;

function cek(string $nama, bool $kondisi): void
{
    global $pass, $fail;

    if ($kondisi) {
        $pass++;
        echo "PASS - {$nama}" . PHP_EOL;
    } else {
        $fail++;
        echo "FAIL - {$nama}" . PHP_EOL;
    }
}

function buatKuota(
    array $hasil,
    int $terpakai = 0,
    int $reservasi = 0
): KuotaCuti {
    global $pegawai, $jenis;

    $kuota = new KuotaCuti([
        'pegawai_id' => $pegawai->id,
        'jenis_cuti_id' => $jenis->id,
        'kode_periode' => (string) $hasil['tahun'],
        'tahun' => $hasil['tahun'],
        'kuota_dasar' => $hasil['kuota_dasar'],
        'kuota_akumulasi' => $hasil['kuota_akumulasi'],
        'kuota_penyesuaian' => 0,
        'kuota_terpakai' => $terpakai,
        'kuota_direservasi' => $reservasi,
        'kuota_hangus' => 0,
        'tahun_ke_siklus' => $hasil['tahun_ke_siklus'],
        'kebijakan_snapshot' => [
            'periode_kuota' => 'tahunan',
            'bisa_akumulasi' => true,
        ],
        'is_active' => false,
    ]);

    $kuota->id = $hasil['tahun'];

    return $kuota;
}

$hasil2026 = $service->hitung(
    $pegawai,
    $jenis,
    2026
);

cek(
    '2026 kuota awal 12 hari',
    $hasil2026['total_kuota'] === 12
);

$hasil2027 = $service->hitung(
    $pegawai,
    $jenis,
    2027,
    buatKuota($hasil2026)
);

cek(
    '2027 tanpa penggunaan menjadi 18 hari',
    $hasil2027['total_kuota'] === 18
);

$hasil2028 = $service->hitung(
    $pegawai,
    $jenis,
    2028,
    buatKuota($hasil2027)
);

cek(
    '2028 tanpa penggunaan menjadi 24 hari',
    $hasil2028['total_kuota'] === 24
);

$hasil2029 = $service->hitung(
    $pegawai,
    $jenis,
    2029,
    buatKuota($hasil2028)
);

cek(
    '2029 kembali menjadi 18 hari',
    $hasil2029['total_kuota'] === 18
);

$hasil2030 = $service->hitung(
    $pegawai,
    $jenis,
    2030,
    buatKuota($hasil2029)
);

cek(
    '2030 kembali menjadi 24 hari',
    $hasil2030['total_kuota'] === 24
);

$reset2027 = $service->hitung(
    $pegawai,
    $jenis,
    2027,
    buatKuota($hasil2026, 2)
);

cek(
    'Penggunaan 2 hari menyebabkan reset',
    $reset2027['total_kuota'] === 12
);

$reset2028 = $service->hitung(
    $pegawai,
    $jenis,
    2028,
    buatKuota($reset2027)
);

cek(
    'Siklus individual kembali menjadi 18 hari',
    $reset2028['total_kuota'] === 18
);

$reset2029 = $service->hitung(
    $pegawai,
    $jenis,
    2029,
    buatKuota($reset2028)
);

cek(
    'Siklus individual mencapai 24 hari',
    $reset2029['total_kuota'] === 24
);

$reset2030 = $service->hitung(
    $pegawai,
    $jenis,
    2030,
    buatKuota($reset2029)
);

cek(
    'Siklus individual kembali menjadi 18 hari',
    $reset2030['total_kuota'] === 18
);

$reservasi = $service->hitung(
    $pegawai,
    $jenis,
    2027,
    buatKuota($hasil2026, 0, 2)
);

cek(
    'Reservasi belum selesai memerlukan evaluasi ulang',
    $reservasi['perlu_evaluasi_ulang'] === true
);

echo PHP_EOL;
echo 'Total: ' . ($pass + $fail) . PHP_EOL;
echo 'PASS: ' . $pass . PHP_EOL;
echo 'FAIL: ' . $fail . PHP_EOL;

exit($fail > 0 ? 1 : 0);
