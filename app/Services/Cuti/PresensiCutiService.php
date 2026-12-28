<?php

namespace App\Services\Cuti;

use App\Models\Absensi;
use App\Models\PengajuanCuti;

class PresensiCutiService
{
    public function sinkronkan(PengajuanCuti $pengajuan): void
    {
        if (!in_array($pengajuan->status, ['approved', 'partially_approved'], true) || !$pengajuan->skCutiTerbit()->exists()) {
            return;
        }

        foreach ($pengajuan->detailDisetujui()->where('dihitung_kuota', true)->get() as $detail) {
            $tanggal = $detail->tanggal->format('Y-m-d');
            Absensi::query()->firstOrCreate([
                'pegawai_id' => $pengajuan->pegawai_id,
                'tanggal' => $tanggal,
            ], [
                'status' => 'cuti',
                'sumber' => 'cuti',
                'keterangan' => 'Cuti resmi: ' . $pengajuan->nomor_pengajuan,
            ]);
        }
    }

    public function tanggalDisetujui(int $pegawaiId, string $mulai, string $selesai): array
    {
        return PengajuanCuti::query()->where('pegawai_id', $pegawaiId)
            ->whereIn('status', ['approved', 'partially_approved'])
            ->whereHas('skCutiTerbit')
            ->with(['details' => fn ($query) => $query->where('status', 'approved')->where('dihitung_kuota', true)->where('tanggal', '>=', $mulai)->where('tanggal', '<', \Carbon\Carbon::parse($selesai)->addDay()->toDateString())])
            ->get()->flatMap(fn ($pengajuan) => $pengajuan->details->map(fn ($detail) => $detail->tanggal->format('Y-m-d')))
            ->unique()->values()->all();
    }
}
