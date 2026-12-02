<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class ResetSemuaCuti extends Command
{
    protected $signature = 'cuti:reset-semua {--dry-run}';

    protected $description = 'Mengosongkan seluruh data modul cuti';

    private const TABEL_CUTI = [
        'sk_cuti',
        'surat_permohonan_cuti',
        'mutasi_kuota_cuti',
        'detail_pengajuan_cuti',
        'persetujuan_cuti',
        'pengajuan_cuti',
        'kuota_cuti',
        'riwayat_cuti_pegawai',
        'aturan_pembatasan_cuti',
        'template_surat_cuti',
        'jenis_cuti',
        'kategori_cuti',
    ];

    public function handle(): int
    {
        if (!app()->environment(['local', 'testing'])) {
            $this->error('Command hanya tersedia pada environment local dan testing.');

            return self::FAILURE;
        }

        $database = DB::connection()->getDatabaseName();

        $this->info('RESET SELURUH DATA CUTI');
        $this->line('Database: ' . $database);
        $this->line('Environment: ' . app()->environment());
        $this->newLine();

        try {
            foreach (self::TABEL_CUTI as $tabel) {
                if (!Schema::hasTable($tabel)) {
                    throw new RuntimeException(
                        "Tabel {$tabel} tidak ditemukan."
                    );
                }
            }

            $rencana = $this->buatRencana();

            $baris = [];

            foreach ($rencana['tabel'] as $tabel => $jumlah) {
                $baris[] = [$tabel, $jumlah];
            }

            $baris[] = [
                'absensis (presensi resmi cuti)',
                $rencana['presensi'],
            ];

            $this->table(
                ['Tabel', 'Jumlah Data'],
                $baris
            );

            if ($this->option('dry-run')) {
                $this->info('Dry run selesai. Tidak ada data yang diubah.');

                return self::SUCCESS;
            }

            $this->warn('Seluruh transaksi dan konfigurasi cuti akan dihapus.');
            $this->warn('Pastikan database telah dicadangkan.');
            $this->warn('Pastikan aplikasi dan scheduler tidak sedang digunakan.');

            $konfirmasi = 'RESET SEMUA CUTI ' . $database;

            if ($this->ask("Ketik {$konfirmasi}") !== $konfirmasi) {
                $this->info('Reset dibatalkan.');

                return self::SUCCESS;
            }

            DB::transaction(function () use ($rencana) {
                if ($this->buatRencana() !== $rencana) {
                    throw new RuntimeException(
                        'Data berubah setelah pemeriksaan. Jalankan ulang command.'
                    );
                }

                $this->queryPresensiCuti()->delete();

                foreach (self::TABEL_CUTI as $tabel) {
                    DB::table($tabel)->delete();
                }

                foreach (self::TABEL_CUTI as $tabel) {
                    if (DB::table($tabel)->exists()) {
                        throw new RuntimeException(
                            "Tabel {$tabel} belum kosong."
                        );
                    }
                }

                if ($this->queryPresensiCuti()->exists()) {
                    throw new RuntimeException(
                        'Masih terdapat presensi resmi cuti.'
                    );
                }
            });

            $this->newLine();
            $this->info('Reset seluruh data cuti berhasil.');
            $this->info('Struktur tabel tetap dipertahankan.');
            $this->warn('File fisik dan notifikasi lama tidak dihapus.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Reset gagal: ' . $e->getMessage());

            return self::FAILURE;
        }
    }

    private function queryPresensiCuti()
    {
        return DB::table('absensis')
            ->where('status', 'cuti')
            ->where('sumber', 'cuti')
            ->where('keterangan', 'like', 'Cuti resmi: %')
            ->whereNull('jam_masuk')
            ->whereNull('jam_pulang')
            ->whereNull('foto_path');
    }

    private function buatRencana(): array
    {
        $tabel = [];

        foreach (self::TABEL_CUTI as $nama) {
            $tabel[$nama] = DB::table($nama)->count();
        }

        return [
            'tabel' => $tabel,
            'presensi' => $this->queryPresensiCuti()->count(),
        ];
    }
}