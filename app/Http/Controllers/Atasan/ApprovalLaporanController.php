<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\LaporanHarian;
use App\Services\HasilPenilaianService;
use App\Services\PegawaiNotificationService;
use App\Services\TeamVisibilityService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ApprovalLaporanController extends Controller
{
    // GANTI HANYA method index() di ApprovalLaporanController.php dengan method ini.
    public function index(Request $request, TeamVisibilityService $teamVisibility)
    {
        $bawahanIds = $teamVisibility->reportEmployeeIds($request->user());

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'bulan' => ['nullable', 'date_format:Y-m'],
            'tanggal' => ['nullable', 'integer', 'between:1,31'],
        ]);

        $bulanAktif = $filters['bulan'] ?? now()->format('Y-m');
        $awalBulan = Carbon::createFromFormat('!Y-m', $bulanAktif)->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $jumlahHari = $awalBulan->daysInMonth;
        $tanggalAktif = isset($filters['tanggal']) && (int) $filters['tanggal'] <= $jumlahHari
            ? (int) $filters['tanggal']
            : null;

        $status = $request->query('status', 'diajukan');
        if (! in_array($status, ['draft', 'diajukan', 'disetujui', 'ditolak'], true)) {
            $status = 'diajukan';
        }

        // Query dasar khusus bulan aktif; tidak mengikuti filter status / tanggal.
        $periodeQuery = LaporanHarian::query()
            ->whereIn('pegawai_id', $bawahanIds)
            ->whereBetween('tanggal', [$awalBulan->toDateString(), $akhirBulan->toDateString()]);

        $statusCounts = (clone $periodeQuery)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $activityCounts = (clone $periodeQuery)
            ->select('tanggal', DB::raw('COUNT(*) as total'))
            ->groupBy('tanggal')
            ->get()
            ->mapWithKeys(fn ($row) => [
                Carbon::parse($row->tanggal)->toDateString() => (int) $row->total,
            ]);

        // Distribusi status per tanggal untuk grafik batang bertumpuk.
        $activityStatusCounts = (clone $periodeQuery)
            ->select('tanggal', 'status', DB::raw('COUNT(*) as total'))
            ->groupBy('tanggal', 'status')
            ->get()
            ->groupBy(fn($row) => Carbon::parse($row->tanggal)->toDateString())
            ->map(fn($rows) => $rows->pluck('total', 'status')->map(fn($total) => (int) $total)->all())
            ->all();

        // Daftar laporan mengikuti status, pencarian, dan tanggal yang diklik.
        $laporanQuery = (clone $periodeQuery)->where('status', $status);

        if ($tanggalAktif !== null) {
            $laporanQuery->whereDate('tanggal', $awalBulan->copy()->day($tanggalAktif)->toDateString());
        }

        if (! empty($filters['q'])) {
            $search = trim($filters['q']);
            $laporanQuery->where(function ($query) use ($search) {
                $query->where('catatan', 'like', "%{$search}%")
                    ->orWhereHas('pegawai', function ($pegawaiQuery) use ($search) {
                        $pegawaiQuery->where('nama', 'like', "%{$search}%")
                            ->orWhereHas('jabatan', function ($jabatanQuery) use ($search) {
                                $jabatanQuery->where('nama_jabatan', 'like', "%{$search}%")
                                    ->orWhereHas('divisi', fn($divisiQuery) => $divisiQuery->where('nama_divisi', 'like', "%{$search}%"));
                            });
                    })
                    ->orWhereHas('details.templateLaporan', fn($templateQuery) => $templateQuery->where('nama_field', 'like', "%{$search}%"));
            });
        }

        $laporans = $laporanQuery
            ->with(['pegawai.jabatan.divisi'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('atasan.laporan.index', [
            'laporans' => $laporans,
            'statusAktif' => $status,
            'statusCounts' => $statusCounts,
            'activityCounts' => $activityCounts,
            'activityStatusCounts' => $activityStatusCounts,
            'filters' => $filters,
            'bulanAktif' => $bulanAktif,
            'bulanLabel' => $awalBulan->copy()->locale('id')->translatedFormat('F Y'),
            'awalBulan' => $awalBulan,
            'jumlahHari' => $jumlahHari,
            'tanggalAktif' => $tanggalAktif,
            'routePrefix' => $teamVisibility->routePrefix($request->user()),
        ]);
    }



    public function show(Request $request, LaporanHarian $laporanHarian, TeamVisibilityService $teamVisibility)
    {
        $bawahanIds = $teamVisibility->reportEmployeeIds($request->user());

        abort_unless($bawahanIds->contains($laporanHarian->pegawai_id), 403, 'Anda tidak memiliki akses terhadap laporan ini.');

        $laporanHarian->load(['pegawai.jabatan.divisi', 'details.templateLaporan', 'penyetuju']);

        return view('atasan.laporan.show', [
            'laporanHarian' => $laporanHarian,
            'routePrefix' => $teamVisibility->routePrefix($request->user()),
        ]);
    }

    public function image(Request $request, LaporanHarian $laporanHarian, TeamVisibilityService $teamVisibility)
    {
        $bawahanIds = $teamVisibility->reportEmployeeIds($request->user());

        abort_unless($bawahanIds->contains($laporanHarian->pegawai_id), 403, 'Anda tidak memiliki akses terhadap laporan ini.');
        abort_unless($laporanHarian->bukti_gambar, 404, 'Bukti gambar tidak ditemukan.');

        $disk = Storage::disk('public');
        abort_unless($disk->exists($laporanHarian->bukti_gambar), 404, 'File bukti gambar tidak ditemukan.');

        return response()->file($disk->path($laporanHarian->bukti_gambar));
    }

    public function approve(
        Request $request,
        LaporanHarian $laporanHarian,
        TeamVisibilityService $teamVisibility,
        PegawaiNotificationService $notifications,
        HasilPenilaianService $hasilPenilaianService
    ) {
        $atasan = $request->user()->pegawai;

        abort_if(! $atasan, 403, 'Data pegawai untuk akun Anda tidak ditemukan.');

        $bawahanIds = $teamVisibility->reportEmployeeIds($request->user());

        abort_unless($bawahanIds->contains($laporanHarian->pegawai_id), 403, 'Anda tidak memiliki akses terhadap laporan ini.');
        abort_if($laporanHarian->pegawai_id === $atasan?->id, 403, 'Pegawai tidak boleh memverifikasi laporannya sendiri.');

        if ($laporanHarian->status !== 'diajukan') {
            return redirect()
                ->route($teamVisibility->routePrefix($request->user()) . '.laporan.show', $laporanHarian)
                ->with('error', 'Hanya laporan berstatus "diajukan" yang dapat disetujui.');
        }

        DB::transaction(function () use ($laporanHarian, $atasan, $request, $notifications) {
            $laporanHarian->update([
                'status' => 'disetujui',
                'disetujui_oleh' => $atasan->id,
                'disetujui_at' => now(),
            ]);

            $notifications->send(
                $laporanHarian->pegawai,
                'laporan',
                'Laporan disetujui',
                'Laporan harian tanggal ' . $laporanHarian->tanggal->translatedFormat('d F Y') . ' telah disetujui atasan.',
                route('pegawai.laporan-harian.create', [
                    'tanggal' => $laporanHarian->tanggal->toDateString(),
                ], false)
            );
        });

        $laporanHarian->loadMissing('pegawai');
        $sync = $hasilPenilaianService->syncForDate(
            $laporanHarian->pegawai,
            $laporanHarian->tanggal->toDateString()
        );
        $successMessage = 'Laporan berhasil disetujui.';
        $successMessage .= $sync['result']
            ? ' Hasil KPI dan Tukin diperbarui otomatis.'
            : ' Perhitungan tertunda: ' . $sync['issue'];

        return redirect()
            ->route($teamVisibility->routePrefix($request->user()) . '.laporan.index')
            ->with('success', $successMessage);
    }

    public function reject(
        Request $request,
        LaporanHarian $laporanHarian,
        TeamVisibilityService $teamVisibility,
        PegawaiNotificationService $notifications,
        HasilPenilaianService $hasilPenilaianService
    ) {
        $atasan = $request->user()->pegawai;

        abort_if(! $atasan, 403, 'Data pegawai untuk akun Anda tidak ditemukan.');

        $bawahanIds = $teamVisibility->reportEmployeeIds($request->user());

        abort_unless($bawahanIds->contains($laporanHarian->pegawai_id), 403, 'Anda tidak memiliki akses terhadap laporan ini.');
        abort_if($laporanHarian->pegawai_id === $atasan?->id, 403, 'Pegawai tidak boleh memverifikasi laporannya sendiri.');

        if ($laporanHarian->status !== 'diajukan') {
            return redirect()
                ->route($teamVisibility->routePrefix($request->user()) . '.laporan.show', $laporanHarian)
                ->with('error', 'Hanya laporan berstatus "diajukan" yang dapat ditolak.');
        }

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:500'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        // Catatan: tabel laporan_harians saat ini belum memiliki kolom khusus
        // untuk alasan penolakan. Sebagai solusi sementara, alasan disimpan
        // pada kolom "catatan" dengan prefix agar mudah dibedakan dari catatan pegawai.
        // Rekomendasi jangka panjang: tambahkan kolom "alasan_penolakan" (text, nullable)
        // pada migration laporan_harians agar catatan pegawai dan alasan atasan terpisah.
        $penolak = match ($request->user()->role) {
            'kepala_bagian' => 'Kepala Bagian',
            'direktur' => 'Direktur',
            default => 'atasan',
        };
        $catatanBaru = trim(($laporanHarian->catatan ? $laporanHarian->catatan . "\n\n" : '')
            . '[Ditolak oleh ' . $penolak . ']: ' . $validated['alasan_penolakan']);

        DB::transaction(function () use ($laporanHarian, $atasan, $request, $catatanBaru, $validated, $notifications) {
            $laporanHarian->update([
                'status' => 'ditolak',
                'catatan' => $catatanBaru,
                'disetujui_oleh' => $atasan->id,
                'disetujui_at' => now(),
            ]);

            $notifications->send(
                $laporanHarian->pegawai,
                'laporan',
                'Laporan ditolak',
                'Laporan harian tanggal ' . $laporanHarian->tanggal->translatedFormat('d F Y')
                    . ' ditolak. Alasan: ' . $validated['alasan_penolakan'],
                route('pegawai.laporan-harian.create', [
                    'tanggal' => $laporanHarian->tanggal->toDateString(),
                ], false)
            );
        });

        $laporanHarian->loadMissing('pegawai');
        $sync = $hasilPenilaianService->syncForDate(
            $laporanHarian->pegawai,
            $laporanHarian->tanggal->toDateString()
        );

        return redirect()
            ->route($teamVisibility->routePrefix($request->user()) . '.laporan.index')
            ->with('success', 'Laporan berhasil ditolak. '
                . ($sync['result']
                    ? 'Hasil KPI dan Tukin diperbarui otomatis.'
                    : 'Laporan ditolak tidak dihitung; perhitungan tertunda: ' . $sync['issue']));
    }
}
