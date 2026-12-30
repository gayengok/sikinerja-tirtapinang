<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\HasilPenilaian;
use App\Models\PeriodePenilaian;
use App\Models\PresensiPotongan;
use App\Services\HasilPenilaianService;
use Illuminate\Http\Request;

class RiwayatPenilaianController extends Controller
{
    public function index(Request $request, HasilPenilaianService $hasilPenilaianService)
    {
        $pegawai = $this->pegawaiLogin($request);
        $periode = PeriodePenilaian::aktif()->orderByDesc('tanggal_mulai')->first()
            ?? PeriodePenilaian::latest('id')->first();
        $currentResult = null;
        $calculationIssues = [];

        if ($periode) {
            $canSync = $periode->status === 'berjalan'
                && $periode->tanggal_mulai->lte(now()->toDateString())
                && $periode->tanggal_selesai->gte(now()->toDateString());
            $currentResult = $canSync
                ? $hasilPenilaianService->syncForPegawai($pegawai, $periode)
                : HasilPenilaian::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->where('periode_id', $periode->id)
                    ->first();

            if (! $currentResult && $periode->status !== 'final' && $canSync) {
                $calculationIssues = $hasilPenilaianService->calculationBlockers($pegawai, $periode);
            } elseif (! $currentResult && $periode->status === 'final') {
                $calculationIssues = ['Periode final dan hasil yang belum tersimpan tidak dihitung ulang.'];
            }
        }

        $hasilPenilaians = HasilPenilaian::where('pegawai_id', $pegawai->id)
            ->with('periode')
            ->orderByDesc('id')
            ->paginate(10);

        return view('pegawai.riwayat-penilaian.index', [
            'hasilPenilaians' => $hasilPenilaians,
            'currentResult' => $currentResult,
            'calculationIssues' => $calculationIssues,
            'baseTukin' => (float) ($currentResult?->base_tukin_digunakan ?? $pegawai->jabatan?->base_tukin ?? 0),
            'routePrefix' => $this->routePrefix($request),
        ]);
    }

    public function show(Request $request, HasilPenilaian $hasilPenilaian)
    {
        $pegawai = $this->pegawaiLogin($request);

        abort_unless($hasilPenilaian->pegawai_id === $pegawai->id, 403, 'Anda tidak memiliki akses terhadap data penilaian ini.');

        $hasilPenilaian->load('periode');
        $presensiPotongans = PresensiPotongan::with('jenisPotongan')
            ->where('pegawai_id', $pegawai->id)
            ->where('periode_id', $hasilPenilaian->periode_id)
            ->get();
        return view('pegawai.riwayat-penilaian.show', [
            'hasil' => $hasilPenilaian,
            'presensiPotongans' => $presensiPotongans,
            'routePrefix' => $this->routePrefix($request),
        ]);
    }

    private function pegawaiLogin(Request $request)
    {
        $pegawai = $request->user()->pegawai;

        abort_if(!$pegawai, 403, 'Data pegawai untuk akun Anda tidak ditemukan.');

        return $pegawai;
    }

    private function routePrefix(Request $request): string
    {
        return match ($request->user()->role) {
            'atasan' => 'atasan',
            'kepala_bagian' => 'kepala_bagian',
            'direktur' => 'direktur',
            default => 'pegawai',
        };
    }
}
