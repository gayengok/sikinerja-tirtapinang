<?php

namespace App\Services\Cuti;

use App\Models\JenisCuti;
use App\Models\KuotaCuti;
use App\Models\MutasiKuotaCuti;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class PenghangusanHakCutiService
{
    public function proses(
        PengajuanCuti $pengajuan,
        array $tanggal,
        int $userId
    ): void {
        if (DB::transactionLevel() < 1) {
            throw new LogicException(
                'Penghangusan wajib berada dalam transaksi finalisasi.'
            );
        }

        $pegawai = Pegawai::query()
            ->lockForUpdate()
            ->findOrFail($pengajuan->pegawai_id);

        $jenis = JenisCuti::query()
            ->findOrFail($pengajuan->jenis_cuti_id);

        $pembatasan = app(PembatasanCutiService::class);
        $mutasi = app(MutasiKuotaCutiService::class);

        $tahunList = array_unique(
            array_map(
                fn($hari) => (int) substr($hari, 0, 4),
                $tanggal
            )
        );

        sort($tahunList);

        $aturanList = $pembatasan
            ->ambilAturanPemicu($jenis)
            ->sortBy('jenis_cuti_target_id');

        foreach ($aturanList as $aturan) {
            $jenisTarget = JenisCuti::query()
                ->findOrFail($aturan->jenis_cuti_target_id);

            foreach ($tahunList as $tahun) {
                if ($pembatasan->memilikiPengajuanPending(
                    $pegawai,
                    (int) $aturan->jenis_cuti_target_id,
                    $tahun
                )) {
                    throw ValidationException::withMessages([
                        'jenis_cuti_id' =>
                        "Masih terdapat pengajuan {$jenisTarget->nama} yang sedang diproses pada tahun {$tahun}. Selesaikan atau batalkan pengajuan tersebut terlebih dahulu.",
                    ]);
                }

                $kuotas = KuotaCuti::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->where(
                        'jenis_cuti_id',
                        $aturan->jenis_cuti_target_id
                    )
                    ->where('tahun', $tahun)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($kuotas as $kuota) {
                    $saldo = $kuota->snapshotSaldo();

                    $mutasi->validasiSnapshot($saldo);

                    if ($saldo['tanpa_batas']) {
                        throw ValidationException::withMessages([
                            'jenis_cuti_id' =>
                            "Hak {$jenisTarget->nama} tanpa batas tidak dapat dihanguskan menggunakan aturan ini.",
                        ]);
                    }

                    if ($saldo['kuota_direservasi'] > 0) {
                        throw ValidationException::withMessages([
                            'jenis_cuti_id' =>
                            "Masih terdapat reservasi kuota {$jenisTarget->nama} pada tahun {$tahun}. Hubungi kepegawaian.",
                        ]);
                    }

                    $jumlah = (int) $saldo['sisa_kuota'];

                    if ($jumlah === 0 && !$kuota->is_active) {
                        continue;
                    }

                    $kuota->kuota_hangus =
                        (int) $kuota->kuota_hangus + $jumlah;

                    $kuota->is_active = false;

                    if (!$kuota->save()) {
                        throw new LogicException(
                            'Gagal menutup hak cuti.'
                        );
                    }

                    $saldoSesudah = $kuota->snapshotSaldo();

                    $mutasi->validasiSnapshot($saldoSesudah);

                    if (
                        (int) $saldoSesudah['sisa_kuota'] !== 0
                        || $kuota->is_active
                    ) {
                        throw new LogicException(
                            'Penghangusan hak cuti tidak menghasilkan saldo akhir yang valid.'
                        );
                    }

                    if ($jumlah > 0) {
                        $tipe = MutasiKuotaCuti::JENIS_KEDALUWARSA;

                        $mutasi->catat(
                            $kuota,
                            $tipe,
                            $jumlah,
                            $saldo,
                            $mutasi->buatKodeMutasi(
                                $tipe,
                                $kuota->id,
                                'ibadah-' . $pengajuan->id
                            ),
                            "Penghilangan sisa hak {$jenisTarget->nama} tahun {$tahun} karena persetujuan {$jenis->nama}.",
                            $userId,
                            null,
                            null,
                            [
                                'alasan' => 'hilangkan_hak',
                                'pengajuan_pemicu_id' => $pengajuan->id,
                                'aturan_id' => $aturan->id,
                                'tahun' => $tahun,
                                'jenis_cuti_pemicu_id' => $jenis->id,
                                'jenis_cuti_pemicu_nama' => $jenis->nama,
                                'jenis_cuti_target_id' => $jenisTarget->id,
                                'jenis_cuti_target_nama' => $jenisTarget->nama,
                                'kuota_terpakai' => $saldo['kuota_terpakai'],
                                'jumlah_dihanguskan' => $jumlah,
                            ]
                        );
                    }
                }
            }
        }
    }
}