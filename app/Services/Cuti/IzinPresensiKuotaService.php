<?php

namespace App\Services\Cuti;

use App\Models\Absensi;
use App\Models\KuotaCuti;
use App\Models\MutasiKuotaCuti;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class IzinPresensiKuotaService
{
    // Called inside the verification transaction, with the attendance row locked.
    public function sinkronkan(Absensi $absensi, bool $verifikasi, int $userId): void
    {
        if ($absensi->status !== 'izin' || ! (
            data_get($absensi->detail_presensi, 'masuk.izin_potong_cuti')
            || data_get($absensi->detail_presensi, 'pulang.izin_potong_cuti')
        )) {
            return; // Never charge legacy attendance retroactively.
        }

        $tanggal = $absensi->tanggal->toDateString();
        $terakhir = MutasiKuotaCuti::query()
            ->where('metadata->sumber', 'izin_presensi')
            ->where('metadata->absensi_id', (int) $absensi->id)
            ->orderByDesc('id')->first();
        $sudahDipotong = ($terakhir?->metadata['aksi'] ?? null) === 'potong';
        if ($verifikasi === $sudahDipotong) {
            return;
        }

        // Debit the annual balance for the date of attendance, not verification.
        // Reverse the exact same balance when the reviewer cancels verification.
        $kuota = $sudahDipotong
            ? KuotaCuti::query()->whereKey($terakhir->kuota_cuti_id)->where('pegawai_id', $absensi->pegawai_id)->lockForUpdate()->first()
            : KuotaCuti::query()->pegawai($absensi->pegawai_id)
                ->whereHas('jenisCuti', fn ($q) => $q->where('kode', 'CT-PDAM')->where('periode_kuota', 'tahunan'))
                ->where('kode_periode', (string) $absensi->tanggal->year)
                ->whereDate('tanggal_mulai_periode', '<=', $tanggal)
                ->where(fn ($q) => $q->whereNull('tanggal_akhir_periode')->orWhereDate('tanggal_akhir_periode', '>=', $tanggal))
                ->lockForUpdate()->first();

        if (! $kuota || $kuota->tanpa_batas || ! $kuota->is_active || ($verifikasi && $kuota->sisa_kuota < 1) || (! $verifikasi && $kuota->kuota_terpakai < 1)) {
            throw ValidationException::withMessages([
                'keputusan' => 'Kuota cuti tahunan tidak tersedia, tidak aktif, atau habis. Hubungi Master sebelum melakukan verifikasi atau pembatalan izin.',
            ]);
        }

        $sebelum = $kuota->snapshotSaldo();
        $jenis = MutasiKuotaCuti::JENIS_KOREKSI;
        // Verification consumes one day; cancellation restores it.
        $kuota->kuota_terpakai += $verifikasi ? 1 : -1;
        $kuota->save();

        $mutasi = app(MutasiKuotaCutiService::class);
        $mutasi->catat(
            kuota: $kuota,
            jenisMutasi: $jenis,
            jumlahHari: 1,
            saldoSebelum: $sebelum,
            kodeMutasi: $mutasi->buatKodeMutasi($jenis, $kuota->id, (string) Str::uuid()),
            keterangan: ($verifikasi ? 'Pemotongan izin presensi ' : 'Pengembalian pembatalan verifikasi izin ') . $tanggal,
            userId: $userId,
            metadata: ['sumber' => 'izin_presensi', 'aksi' => $verifikasi ? 'potong' : 'kembali', 'absensi_id' => (int) $absensi->id, 'tanggal' => $tanggal]
        );
    }
}
