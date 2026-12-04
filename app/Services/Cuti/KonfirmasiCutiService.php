<?php

namespace App\Services\Cuti;

use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\SuratPermohonanCuti;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class KonfirmasiCutiService
{
    public function __construct(
        protected PersetujuanCutiService $persetujuanService,
        protected PelepasanReservasiPembatalanCutiService $pelepasanService
    ) {}

    public function terima(int $userId, int $pengajuanId): PengajuanCuti
    {
        return $this->proses($userId, $pengajuanId, null);
    }

    public function batalkan(int $userId, int $pengajuanId, string $alasan): PengajuanCuti
    {
        $alasan = trim($alasan);
        if ($alasan === '' || strlen($alasan) > 65535) {
            throw ValidationException::withMessages(['alasan_pembatalan' => 'Alasan pembatalan wajib diisi dan valid.']);
        }
        return $this->proses($userId, $pengajuanId, $alasan);
    }

    private function proses(int $userId, int $pengajuanId, ?string $alasan): PengajuanCuti
    {
        return DB::transaction(function () use ($userId, $pengajuanId, $alasan) {
            $pengajuan = PengajuanCuti::query()->lockForUpdate()->findOrFail($pengajuanId);
            $pegawai = Pegawai::query()->where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            if ($pegawai->status !== 'aktif' || !in_array($user->role, ['pegawai', 'atasan', 'kepala_bagian'], true)
                || (int) $pegawai->id !== (int) $pengajuan->pegawai_id
                || $pengajuan->status !== 'pending_konfirmasi_pemohon'
                || $pengajuan->dikonfirmasi_pada !== null || $pengajuan->dibatalkan_pada !== null
                || $pengajuan->diselesaikan_pada !== null || $pengajuan->memilikiSkCuti()) {
                throw ValidationException::withMessages(['konfirmasi' => 'Pengajuan tidak dapat dikonfirmasi oleh pengguna ini.']);
            }
            $tahapan = $pengajuan->persetujuans()->lockForUpdate()->get();
            $direktur = $tahapan->where('role_approver', 'direktur');
            if ($direktur->count() !== 1 || $tahapan->contains(fn($p) => !$p->isDisetujui() || !$this->persetujuanService->verifikasiKeputusan($p))) {
                throw new LogicException('Riwayat persetujuan tidak valid.');
            }
            $direktur = $direktur->first();
            $tanggal = $pengajuan->details()->lockForUpdate()->get()->filter(fn($d) => $d->bisaDiproses())->map(fn($d) => $d->tanggal->toDateString())->sort()->values()->all();
            $disetujui = $direktur->tanggal_disetujui ?? [];
            sort($disetujui);
            if (!$tanggal || $tanggal !== $disetujui || count($tanggal) !== (int) $pengajuan->jumlah_hari_disetujui) {
                throw new LogicException('Tanggal keputusan Direktur tidak konsisten.');
            }
            $surat = $pengajuan->suratPermohonanFinal()->lockForUpdate()->firstOrFail();
            $waktu = now('Asia/Jakarta');
            if ($alasan === null) {
                $data = ['status' => 'pending_penerbitan_sk', 'current_approver_id' => $direktur->approver_id, 'dikonfirmasi_pada' => $waktu];
            } else {
                $this->pelepasanService->lepaskan($pengajuanId, $userId, $alasan);
                if (!$surat->update(['status_dokumen' => SuratPermohonanCuti::STATUS_SUPERSEDED, 'is_latest' => false])) {
                    throw new LogicException('Gagal menonaktifkan surat permohonan.');
                }
                $data = ['status' => PengajuanCuti::STATUS_CANCELLED, 'current_approver_id' => null, 'jumlah_hari_disetujui' => 0, 'dibatalkan_pada' => $waktu, 'diselesaikan_pada' => $waktu, 'alasan_pembatalan' => $alasan];
            }
            if (!$pengajuan->update($data)) {
                throw new LogicException('Gagal menyimpan konfirmasi pemohon.');
            }
            return $pengajuan->refresh()->load(['details', 'persetujuans']);
        }, 3);
    }
}
