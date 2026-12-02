<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ResetTransaksiCuti extends Command
{
    protected $signature = 'cuti:reset-transaksi
                            {--dry-run : Tampilkan rencana reset tanpa mengubah data}';

    protected $description = 'Reset transaksi pengujian cuti tanpa menghapus data master';

    private const TABEL_TRANSAKSI = [
        'sk_cuti',
        'surat_permohonan_cuti',
        'persetujuan_cuti',
        'detail_pengajuan_cuti',
        'pengajuan_cuti',
    ];

    private const JENIS_MUTASI_TRANSAKSI = [
        'reservasi',
        'pelepasan_reservasi',
        'penggunaan',
    ];

    private const KOLOM_SALDO = [
        'kuota_dasar',
        'kuota_akumulasi',
        'kuota_penyesuaian',
        'kuota_terpakai',
        'kuota_direservasi',
        'kuota_hangus',
    ];

    public function handle(): int
    {
        if (!app()->environment('local')) {
            $this->error('Command hanya dapat dijalankan pada environment local.');

            return self::FAILURE;
        }

        $this->info('RESET TRANSAKSI CUTI');
        $this->line('Database: ' . DB::connection()->getDatabaseName());
        $this->line('Environment: ' . app()->environment());
        $this->newLine();

        try {
            $rencana = DB::transaction(fn() => $this->buatRencana());

            $this->tampilkanRencana($rencana);

            if ($this->option('dry-run')) {
                $this->newLine();
                $this->info('Dry run selesai. Tidak ada data yang diubah.');

                return self::SUCCESS;
            }

            $this->newLine();
            $this->warn('Seluruh pengajuan cuti dalam database lokal akan dihapus.');
            $this->warn('Pastikan database sudah dicadangkan dan tidak sedang digunakan.');

            if ($this->ask('Ketik RESET CUTI untuk melanjutkan') !== 'RESET CUTI') {
                $this->info('Reset dibatalkan.');

                return self::SUCCESS;
            }

            DB::transaction(function () use ($rencana) {
                $terbaru = $this->buatRencana();

                if ($terbaru !== $rencana) {
                    throw new RuntimeException(
                        'Data berubah setelah pemeriksaan. Jalankan ulang command.'
                    );
                }

                foreach ($terbaru['saldo'] as $saldo) {
                    DB::table('kuota_cuti')
                        ->where('id', $saldo['id'])
                        ->update([
                            'kuota_terpakai' => $saldo['terpakai_setelah'],
                            'kuota_direservasi' => $saldo['reservasi_setelah'],
                            'updated_at' => now(),
                        ]);
                }

                DB::table('absensis')
                    ->whereIn('id', $terbaru['presensi_ids'])
                    ->delete();

                DB::table('mutasi_kuota_cuti')
                    ->whereIn('id', $terbaru['mutasi_ids'])
                    ->delete();

                foreach (self::TABEL_TRANSAKSI as $tabel) {
                    DB::table($tabel)->delete();
                }

                foreach (self::TABEL_TRANSAKSI as $tabel) {
                    if (DB::table($tabel)->exists()) {
                        throw new RuntimeException(
                            'Tabel ' . $tabel . ' belum berhasil dikosongkan.'
                        );
                    }
                }

                if (
                    DB::table('kuota_cuti')
                    ->where(function ($query) {
                        $query->where('kuota_terpakai', '>', 0)
                            ->orWhere('kuota_direservasi', '>', 0);
                    })
                    ->exists()
                ) {
                    throw new RuntimeException(
                        'Masih terdapat saldo transaksi yang belum dipulihkan.'
                    );
                }
            });

            $this->newLine();
            $this->info('Reset transaksi cuti berhasil.');
            $this->info('Kuota pegawai telah dipulihkan.');
            $this->info('Data master dan presensi reguler tetap dipertahankan.');
            $this->warn('File fisik dokumen lama tidak dihapus.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->newLine();
            $this->error('Reset gagal: ' . $e->getMessage());

            return self::FAILURE;
        }
    }

    private function buatRencana(): array
    {
        $kuotas = DB::table('kuota_cuti')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $pengajuans = DB::table('pengajuan_cuti')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $mutasis = DB::table('mutasi_kuota_cuti')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $transaksi = $mutasis->filter(function ($mutasi) {
            return $mutasi->pengajuan_cuti_id !== null
                || $mutasi->persetujuan_cuti_id !== null
                || in_array(
                    $mutasi->jenis_mutasi,
                    self::JENIS_MUTASI_TRANSAKSI,
                    true
                );
        })->values();

        foreach ($transaksi as $mutasi) {
            if (
                !in_array(
                    $mutasi->jenis_mutasi,
                    self::JENIS_MUTASI_TRANSAKSI,
                    true
                )
                || $mutasi->pengajuan_cuti_id === null
            ) {
                throw new RuntimeException(
                    'Mutasi ID ' . $mutasi->id
                        . ' memerlukan pemeriksaan manual.'
                );
            }
        }

        $saldo = [];

        foreach ($kuotas as $kuota) {
            $riwayat = $transaksi
                ->where('kuota_cuti_id', $kuota->id)
                ->sortByDesc('id')
                ->values();

            $terpakai = (int) $kuota->kuota_terpakai;
            $reservasi = (int) $kuota->kuota_direservasi;

            if ($riwayat->isNotEmpty()) {
                $mutasiPertama = $riwayat->min('id');

                $mutasiLain = $mutasis
                    ->where('kuota_cuti_id', $kuota->id)
                    ->where('id', '>', $mutasiPertama)
                    ->reject(fn($mutasi) => $transaksi->contains('id', $mutasi->id));

                if ($mutasiLain->isNotEmpty()) {
                    throw new RuntimeException(
                        'Kuota ID ' . $kuota->id
                            . ' memiliki mutasi lain setelah transaksi pengajuan.'
                    );
                }

                foreach ($riwayat as $mutasi) {
                    $sebelum = json_decode(
                        $mutasi->saldo_sebelum,
                        true,
                        512,
                        JSON_THROW_ON_ERROR
                    );

                    $sesudah = json_decode(
                        $mutasi->saldo_sesudah,
                        true,
                        512,
                        JSON_THROW_ON_ERROR
                    );

                    foreach (self::KOLOM_SALDO as $kolom) {
                        if (
                            !array_key_exists($kolom, $sebelum)
                            || !array_key_exists($kolom, $sesudah)
                        ) {
                            throw new RuntimeException(
                                'Snapshot saldo mutasi ID '
                                    . $mutasi->id . ' tidak lengkap.'
                            );
                        }

                        if (
                            !in_array(
                                $kolom,
                                ['kuota_terpakai', 'kuota_direservasi'],
                                true
                            )
                            && $sebelum[$kolom] !== $sesudah[$kolom]
                        ) {
                            throw new RuntimeException(
                                'Mutasi ID ' . $mutasi->id
                                    . ' mengubah komponen kuota lain.'
                            );
                        }
                    }

                    if (
                        $terpakai !== (int) $sesudah['kuota_terpakai']
                        || $reservasi !== (int) $sesudah['kuota_direservasi']
                    ) {
                        throw new RuntimeException(
                            'Riwayat saldo kuota ID '
                                . $kuota->id . ' tidak konsisten.'
                        );
                    }

                    $terpakai = (int) $sebelum['kuota_terpakai'];
                    $reservasi = (int) $sebelum['kuota_direservasi'];

                    if ($terpakai < 0 || $reservasi < 0) {
                        throw new RuntimeException(
                            'Saldo kuota ID ' . $kuota->id . ' tidak valid.'
                        );
                    }
                }
            }

            if ($terpakai !== 0 || $reservasi !== 0) {
                throw new RuntimeException(
                    'Kuota ID ' . $kuota->id
                        . ' memiliki saldo yang tidak dapat dipulihkan otomatis.'
                );
            }

            if ($riwayat->isNotEmpty()) {
                $saldo[] = [
                    'id' => (int) $kuota->id,
                    'terpakai_sebelum' => (int) $kuota->kuota_terpakai,
                    'terpakai_setelah' => $terpakai,
                    'reservasi_sebelum' => (int) $kuota->kuota_direservasi,
                    'reservasi_setelah' => $reservasi,
                ];
            }
        }

        $presensiIds = [];

        foreach ($pengajuans as $pengajuan) {
            if (!$pengajuan->nomor_pengajuan) {
                continue;
            }

            $tanggalDisetujui = DB::table('detail_pengajuan_cuti')
                ->where('pengajuan_cuti_id', $pengajuan->id)
                ->where('status', 'approved')
                ->where('dihitung_kuota', true)
                ->pluck('tanggal');

            if ($tanggalDisetujui->isEmpty()) {
                continue;
            }

            $ids = DB::table('absensis')
                ->where('pegawai_id', $pengajuan->pegawai_id)
                ->where('status', 'cuti')
                ->where('sumber', 'cuti')
                ->where('keterangan', 'Cuti resmi: ' . $pengajuan->nomor_pengajuan)
                ->whereNull('jam_masuk')
                ->whereNull('jam_pulang')
                ->whereNull('foto_path')
                ->whereIn('tanggal', $tanggalDisetujui->all())
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            $presensiIds = array_merge($presensiIds, $ids);
        }

        $presensiIds = array_values(array_unique($presensiIds));
        sort($presensiIds);

        $jumlahTabel = [];

        foreach (self::TABEL_TRANSAKSI as $tabel) {
            $jumlahTabel[$tabel] = DB::table($tabel)->count();
        }

        $jumlahTabel['mutasi_kuota_cuti'] = $transaksi->count();
        $jumlahTabel['absensis'] = count($presensiIds);

        return [
            'jumlah_tabel' => $jumlahTabel,
            'mutasi_ids' => $transaksi->pluck('id')->values()->all(),
            'presensi_ids' => $presensiIds,
            'saldo' => $saldo,
            'jumlah_kuota' => $kuotas->count(),
            'mutasi_dipertahankan' => $mutasis->count() - $transaksi->count(),
        ];
    }

    private function tampilkanRencana(array $rencana): void
    {
        $this->info('Data yang akan dihapus');

        $baris = [];

        foreach ($rencana['jumlah_tabel'] as $tabel => $jumlah) {
            $baris[] = [$tabel, $jumlah];
        }

        $this->table(
            ['Tabel', 'Jumlah Data'],
            $baris
        );

        $this->info('Pemulihan saldo kuota');

        $barisSaldo = [];

        foreach ($rencana['saldo'] as $saldo) {
            $barisSaldo[] = [
                $saldo['id'],
                $saldo['terpakai_sebelum'],
                $saldo['terpakai_setelah'],
                $saldo['reservasi_sebelum'],
                $saldo['reservasi_setelah'],
            ];
        }

        $this->table(
            [
                'ID Kuota',
                'Terpakai Awal',
                'Terpakai Akhir',
                'Reservasi Awal',
                'Reservasi Akhir',
            ],
            $barisSaldo
        );

        $this->info('Data yang dipertahankan');

        $this->table(
            ['Data', 'Jumlah'],
            [
                ['Kuota cuti', $rencana['jumlah_kuota']],
                ['Mutasi nontransaksi', $rencana['mutasi_dipertahankan']],
                ['Kategori cuti', DB::table('kategori_cuti')->count()],
                ['Jenis cuti', DB::table('jenis_cuti')->count()],
                ['Riwayat cuti pegawai', DB::table('riwayat_cuti_pegawai')->count()],
                ['Template surat cuti', DB::table('template_surat_cuti')->count()],
                ['Tanda tangan pengguna', DB::table('tanda_tangan_pengguna')->count()],
                ['Notifikasi pegawai', DB::table('pegawai_notifications')->count()],
            ]
        );
    }
}