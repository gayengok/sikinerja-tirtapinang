<?php

namespace App\Http\Controllers\Direktur;

use App\Http\Controllers\Controller;
use App\Models\HasilPenilaian;
use App\Models\MasterKpi;
use App\Models\Pegawai;
use App\Models\PenilaianKpi;
use App\Models\PeriodePenilaian;
use App\Models\PresensiPotongan;
use App\Services\HasilPenilaianService;
use App\Support\KpiCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PenilaianKepalaBagianController extends Controller
{
    private const ROUTE_PREFIX = 'direktur.penilaian-kepala-bagian';

    public function index(Request $request)
    {
        $direktur = $this->direkturLogin($request);
        $kepalaBagians = $direktur->bawahans()
            ->whereHas('user', fn($query) => $query->where('role', 'kepala_bagian'))
            ->where('status', 'aktif')
            ->with(['jabatan.divisi'])
            ->orderBy('nama')
            ->get();
        $periodeAktif = $this->resolvePeriode($request);
        $sudahDinilaiIds = $periodeAktif
            ? PenilaianKpi::whereIn('pegawai_id', $kepalaBagians->pluck('id'))
            ->where('periode_id', $periodeAktif->id)
            ->distinct()
            ->pluck('pegawai_id')
            : collect();
        $kpiCountsByJabatan = MasterKpi::whereIn('jabatan_id', $kepalaBagians->pluck('jabatan_id')->filter()->unique())
            ->selectRaw('jabatan_id, COUNT(*) as total')
            ->groupBy('jabatan_id')
            ->pluck('total', 'jabatan_id');
        $penilaianCountsByPegawai = $periodeAktif
            ? PenilaianKpi::whereIn('pegawai_id', $kepalaBagians->pluck('id'))
            ->where('periode_id', $periodeAktif->id)
            ->selectRaw('pegawai_id, COUNT(*) as total')
            ->groupBy('pegawai_id')
            ->pluck('total', 'pegawai_id')
            : collect();

        return view('atasan.penilaian-kpi.index', [
            'bawahans' => $kepalaBagians,
            'periodeAktif' => $periodeAktif,
            'sudahDinilaiIds' => $sudahDinilaiIds,
            'kpiCountsByJabatan' => $kpiCountsByJabatan,
            'penilaianCountsByPegawai' => $penilaianCountsByPegawai,
            'assessmentRoutePrefix' => self::ROUTE_PREFIX,
            'dashboardRoute' => 'direktur.dashboard',
            'targetLabel' => 'Kepala Bagian',
        ]);
    }

    public function create(Request $request, Pegawai $pegawai)
    {
        $kepalaBagian = $this->cekKepalaBagian($request, $pegawai);
        $periode = $this->resolvePeriode($request);

        abort_if(! $periode, 404, 'Periode penilaian aktif tidak ditemukan.');
        abort_if($periode->status === 'final', 422, 'Periode final tidak dapat diubah.');

        $masterKpis = MasterKpi::where('jabatan_id', $kepalaBagian->jabatan_id)
            ->orderBy('urutan')
            ->get();
        $penilaianTersimpan = PenilaianKpi::where('pegawai_id', $kepalaBagian->id)
            ->where('periode_id', $periode->id)
            ->get()
            ->keyBy('master_kpi_id');

        return view('atasan.penilaian-kpi.create', [
            'pegawai' => $kepalaBagian,
            'periode' => $periode,
            'masterKpis' => $masterKpis,
            'penilaianTersimpan' => $penilaianTersimpan,
            'assessmentRoutePrefix' => self::ROUTE_PREFIX,
            'targetLabel' => 'Kepala Bagian',
        ]);
    }

    public function store(Request $request, Pegawai $pegawai, HasilPenilaianService $hasilPenilaianService)
    {
        $kepalaBagian = $this->cekKepalaBagian($request, $pegawai);
        $periode = $this->resolvePeriode($request);

        abort_if(! $periode, 404, 'Periode penilaian aktif tidak ditemukan.');
        abort_if($periode->status === 'final', 422, 'Periode final tidak dapat diubah.');

        $masterKpis = MasterKpi::where('jabatan_id', $kepalaBagian->jabatan_id)->get();
        $validated = $request->validate([
            'kpi' => ['required', 'array', 'min:1'],
            'kpi.*.master_kpi_id' => ['required', Rule::in($masterKpis->pluck('id')->all())],
            'kpi.*.target' => ['nullable', 'numeric', 'min:0'],
            'kpi.*.realisasi_final' => ['required', 'numeric', 'min:0'],
            'kpi.*.skor' => ['nullable', 'integer', 'min:1', 'max:5'],
            'kpi.*.keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'kpi.required' => 'Data penilaian KPI wajib diisi.',
            'kpi.*.master_kpi_id.required' => 'KPI tidak valid.',
            'kpi.*.master_kpi_id.in' => 'KPI yang dipilih bukan milik jabatan Kepala Bagian ini.',
            'kpi.*.realisasi_final.required' => 'Realisasi wajib diisi.',
            'kpi.*.realisasi_final.numeric' => 'Realisasi harus berupa angka.',
        ]);

        DB::transaction(function () use ($validated, $masterKpis, $kepalaBagian, $periode) {
            $masterKpiById = $masterKpis->keyBy('id');

            foreach ($validated['kpi'] as $item) {
                $masterKpi = $masterKpiById->get($item['master_kpi_id']);
                $target = $item['target'] ?? $masterKpi->target_default;
                $realisasi = (float) $item['realisasi_final'];
                $persenCapaian = KpiCalculator::achievementPercentage(
                    $masterKpi->arah_capaian,
                    $target,
                    $realisasi,
                    110
                );

                $penilaian = PenilaianKpi::updateOrCreate(
                    [
                        'pegawai_id' => $kepalaBagian->id,
                        'periode_id' => $periode->id,
                        'master_kpi_id' => $masterKpi->id,
                    ],
                    [
                        'target' => $target,
                        'realisasi_final' => $realisasi,
                        'persen_capaian' => $persenCapaian,
                        'keterangan' => $item['keterangan'] ?? null,
                    ]
                );
                if (array_key_exists('skor', $item)) {
                    $penilaian->update(['skor' => $item['skor']]);
                }
            }
        });

        $hasilPenilaianService->syncForPegawai($kepalaBagian, $periode);

        return redirect()
            ->route(self::ROUTE_PREFIX . '.show', ['pegawai' => $kepalaBagian, 'periode_id' => $periode->id])
            ->with('success', 'Penilaian KPI Kepala Bagian berhasil disimpan.');
    }

    public function show(Request $request, Pegawai $pegawai, HasilPenilaianService $hasilPenilaianService)
    {
        return view('kepala_bagian.penilaian-atasan.show', $this->hasilPenilaianData(
            $request,
            $pegawai,
            $hasilPenilaianService
        ) + [
            'assessmentRoutePrefix' => self::ROUTE_PREFIX,
            'targetLabel' => 'Kepala Bagian',
        ]);
    }

    public function downloadPdf(Request $request, Pegawai $pegawai, HasilPenilaianService $hasilPenilaianService)
    {
        $data = $this->hasilPenilaianData($request, $pegawai, $hasilPenilaianService);
        $data['penilai'] = $this->direkturLogin($request);
        $data['tanggalCetak'] = now();
        $data['logo'] = 'data:image/jpeg;base64,' . base64_encode(
            file_get_contents(public_path('img/logo-pdf.jpg'))
        );

        $filename = sprintf(
            'hasil-penilaian-kpi-%s-%s.pdf',
            Str::slug($data['pegawai']->nama),
            Str::slug($data['periode']?->nama_periode ?? 'periode')
        );

        return Pdf::loadView('direktur.pdf_penilaian', $data)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    private function hasilPenilaianData(
        Request $request,
        Pegawai $pegawai,
        HasilPenilaianService $hasilPenilaianService
    ): array {
        $kepalaBagian = $this->cekKepalaBagian($request, $pegawai);
        $kepalaBagian->load('jabatan.divisi');
        $periode = $this->resolvePeriode($request);
        $canSyncPeriode = $periode !== null
            && $periode->status === 'berjalan'
            && $periode->tanggal_mulai->lte(now()->toDateString())
            && $periode->tanggal_selesai->gte(now()->toDateString());
        $hasilTunjangan = null;
        if ($periode) {
            $hasilTunjangan = $canSyncPeriode
                ? $hasilPenilaianService->syncForPegawai($kepalaBagian, $periode)
                : HasilPenilaian::where('pegawai_id', $kepalaBagian->id)
                    ->where('periode_id', $periode->id)
                    ->first();
        }
        $penilaianKpis = PenilaianKpi::where('pegawai_id', $kepalaBagian->id)
            ->when($periode, fn($query) => $query->where('periode_id', $periode->id))
            ->with('masterKpi')
            ->get();

        $masterKpis = MasterKpi::where('jabatan_id', $kepalaBagian->jabatan_id)
            ->orderBy('urutan')
            ->get(['id', 'indikator', 'target_default', 'bobot', 'arah_capaian', 'urutan']);
        $hasNewCalculation = $hasilTunjangan?->tunjangan_kpi !== null;
        $penilaianKpiByMasterId = $penilaianKpis->keyBy('master_kpi_id');
        $totalBobot = $hasNewCalculation
            ? (float) $penilaianKpis->sum(fn (PenilaianKpi $item) => (float) ($item->bobot_digunakan ?? 0))
            : (float) $masterKpis->sum('bobot');
        $kpiRows = $masterKpis->map(function (MasterKpi $masterKpi) use ($penilaianKpiByMasterId, $hasNewCalculation, $periode, $totalBobot) {
            $penilaian = $penilaianKpiByMasterId->get($masterKpi->id);
            $bobot = $hasNewCalculation
                ? (float) ($penilaian?->bobot_digunakan ?? $masterKpi->bobot)
                : (float) $masterKpi->bobot;
            $batas = 110;
            $persenCapaian = min(
                $batas,
                max(0, (float) ($penilaian?->persen_capaian ?? 0))
            );

            return [
                'masterKpi' => $masterKpi,
                'penilaian' => $penilaian,
                'bobot' => $bobot,
                'tertimbang' => $periode?->status === 'final' && ! $hasNewCalculation
                    ? null
                    : ($totalBobot > 0 ? $persenCapaian * ($bobot / $totalBobot) : 0),
            ];
        });

        $capaianKpi = $hasNewCalculation
            ? (float) $hasilTunjangan->rata_skor_kpi
            : ($periode?->status === 'final' ? null : round($masterKpis->sum(function (MasterKpi $masterKpi) use ($penilaianKpiByMasterId, $totalBobot) {
                $penilaian = $penilaianKpiByMasterId->get($masterKpi->id);
                $bobot = (float) $masterKpi->bobot;
                $batas = 110;
                $capaian = min(
                    $batas,
                    max(0, (float) ($penilaian?->persen_capaian ?? 0))
                );

                return $totalBobot > 0 ? $capaian * ($bobot / $totalBobot) : 0;
            }), 2));
        $penilaianDenganSkor = $penilaianKpis->filter(
            fn(PenilaianKpi $penilaian) => $penilaian->skor !== null
                && (float) ($penilaian->bobot_digunakan ?? $penilaian->masterKpi?->bobot ?? 0) > 0
        );
        $totalBobotBerskor = (float) $penilaianDenganSkor->sum(
            fn(PenilaianKpi $penilaian) => (float) ($penilaian->bobot_digunakan ?? $penilaian->masterKpi->bobot)
        );
        $rataSkorKpi = $totalBobotBerskor > 0
            ? round($penilaianDenganSkor->sum(
                fn(PenilaianKpi $penilaian) => (float) $penilaian->skor
                    * ((float) ($penilaian->bobot_digunakan ?? $penilaian->masterKpi->bobot) / $totalBobotBerskor)
            ), 2)
            : 0;
        $presensiPotongans = $hasilTunjangan
            ? PresensiPotongan::with('jenisPotongan')
            ->where('pegawai_id', $kepalaBagian->id)
            ->where('periode_id', $periode->id)
            ->get()
            : collect();
        $calculationIssues = $periode && ! $hasilTunjangan && $periode->status !== 'final'
            ? $hasilPenilaianService->calculationBlockers($kepalaBagian, $periode)
            : [];
        return [
            'pegawai' => $kepalaBagian,
            'periode' => $periode,
            'penilaianKpis' => $penilaianKpis,
            'kpiRows' => $kpiRows,
            'totalBobotKpi' => $totalBobot,
            'capaianKpi' => $capaianKpi,
            'rataSkorKpi' => $rataSkorKpi,
            'hasNewCalculation' => $hasNewCalculation,
            'hasilTunjangan' => $hasilTunjangan,
            'presensiPotongans' => $presensiPotongans,
            'calculationIssues' => $calculationIssues,
            'baseTukin' => (float) ($hasilTunjangan?->base_tukin_digunakan ?? $kepalaBagian->jabatan?->base_tukin ?? 0),
        ];
    }



    public function edit(Request $request, Pegawai $pegawai)
    {
        return $this->create($request, $pegawai);
    }



    private function direkturLogin(Request $request): Pegawai
    {
        $direktur = $request->user()->pegawai;

        abort_if(! $direktur, 403, 'Data pegawai untuk akun Direktur tidak ditemukan.');

        return $direktur;
    }



    private function cekKepalaBagian(Request $request, Pegawai $pegawai): Pegawai
    {
        $direktur = $this->direkturLogin($request);
        $kepalaBagian = $direktur->bawahans()
            ->whereHas('user', fn($query) => $query->where('role', 'kepala_bagian'))
            ->where('status', 'aktif')
            ->with('jabatan')
            ->find($pegawai->id);

        abort_if(! $kepalaBagian, 403, 'Anda tidak memiliki akses untuk menilai Kepala Bagian ini.');

        return $kepalaBagian;
    }


    private function resolvePeriode(Request $request): ?PeriodePenilaian
    {
        $periodeId = $request->input('periode_id', $request->query('periode_id'));

        if ($periodeId) {
            return PeriodePenilaian::find($periodeId);
        }

        return PeriodePenilaian::aktif()
            ->orderByDesc('tanggal_mulai')
            ->first()
            ?? PeriodePenilaian::orderByDesc('tanggal_mulai')->first();
    }


}
