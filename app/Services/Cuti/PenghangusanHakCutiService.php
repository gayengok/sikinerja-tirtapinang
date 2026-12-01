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
    public function proses(PengajuanCuti $pengajuan, array $tanggal, int $userId): void
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('Penghangusan wajib berada dalam transaksi finalisasi.');
        }

        $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($pengajuan->pegawai_id);
        $jenis = JenisCuti::query()->findOrFail($pengajuan->jenis_cuti_id);
        $pembatasan = app(PembatasanCutiService::class);
        $mutasi = app(MutasiKuotaCutiService::class);
        $tahunList = array_unique(array_map(fn ($hari) => (int) substr($hari, 0, 4), $tanggal));
        sort($tahunList);

        foreach ($pembatasan->ambilAturanPemicu($jenis)->sortBy('jenis_cuti_target_id') as $aturan) {
            foreach ($tahunList as $tahun) {
                if ($pembatasan->memilikiRiwayat($pegawai, (int) $aturan->jenis_cuti_target_id, $tahun)) {
                    throw ValidationException::withMessages(['jenis_cuti_id' => "Hak cuti tahun {$tahun} sudah digunakan atau diajukan. Hubungi kepegawaian."]);
                }

                $kuotas = KuotaCuti::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->where('jenis_cuti_id', $aturan->jenis_cuti_target_id)
                    ->where('tahun', $tahun)
                    ->orderBy('id')->lockForUpdate()->get();

                foreach ($kuotas as $kuota) {
                    $saldo = $kuota->snapshotSaldo();
                    $mutasi->validasiSnapshot($saldo);

                    if ($saldo['tanpa_batas'] || $saldo['kuota_terpakai'] > 0 || $saldo['kuota_direservasi'] > 0) {
                        throw ValidationException::withMessages(['jenis_cuti_id' => 'Kuota target tidak dapat dihanguskan. Hubungi kepegawaian.']);
                    }

                    $jumlah = $saldo['sisa_kuota'];
                    $kuota->kuota_hangus += $jumlah;
                    $kuota->is_active = false;
                    if (!$kuota->save()) {
                        throw new LogicException('Gagal menutup hak cuti.');
                    }

                    if ($jumlah > 0) {
                        $tipe = MutasiKuotaCuti::JENIS_KEDALUWARSA;
                        $mutasi->catat($kuota, $tipe, $jumlah, $saldo,
                            $mutasi->buatKodeMutasi($tipe, $kuota->id, 'ibadah-' . $pengajuan->id),
                            'Penghilangan hak cuti karena persetujuan cuti ibadah.',
                            $userId, null, null, [
                                'alasan' => 'hilangkan_hak',
                                'pengajuan_pemicu_id' => $pengajuan->id,
                                'aturan_id' => $aturan->id,
                                'tahun' => $tahun,
                            ]);
                    }
                }
            }
        }
    }
}
