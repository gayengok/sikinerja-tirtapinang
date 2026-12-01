<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\JenisCutiRequest;
use App\Models\JenisCuti;
use App\Models\KategoriCuti;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class JenisCutiController extends Controller
{
    public function index(Request $request)
    {
        $jenisCutis = JenisCuti::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($query) use ($search) {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%");
                });
            })
            ->with('kategoriCuti')->withCount(['kuotaCutis', 'pengajuanCutis', 'aturanPemicu', 'aturanTarget', 'riwayatCuti'])
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('master.jenis-cuti.index', compact('jenisCutis'));
    }

    public function create()
    {
        return view('master.jenis-cuti.create', ['kategoris' => KategoriCuti::orderBy('nama')->get()]);
    }

    public function store(JenisCutiRequest $request)
    {
        $jenisCuti = JenisCuti::create($request->validated());

        return redirect()
            ->route('master.jenis-cuti.index')
            ->with(...$this->hasilSinkronisasi($jenisCuti, 'Jenis cuti berhasil ditambahkan.'));
    }

    public function edit(JenisCuti $jenisCuti)
    {
        return view('master.jenis-cuti.edit', ['jenisCuti' => $jenisCuti, 'kategoris' => KategoriCuti::orderBy('nama')->get()]);
    }

    public function update(JenisCutiRequest $request, JenisCuti $jenisCuti)
    {
        $jenisCuti->update($request->validated());

        return redirect()
            ->route('master.jenis-cuti.index')
            ->with(...$this->hasilSinkronisasi($jenisCuti, 'Jenis cuti berhasil diperbarui.'));
    }

    public function status(Request $request, JenisCuti $jenisCuti)
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $jenisCuti->update($validated);

        return redirect()
            ->route('master.jenis-cuti.index')
            ->with(...$this->hasilSinkronisasi($jenisCuti, 'Status jenis cuti berhasil diperbarui.'));
    }

    public function destroy(JenisCuti $jenisCuti)
    {
        if (
            $jenisCuti->kuotaCutis()->exists() ||
            $jenisCuti->pengajuanCutis()->exists() || $jenisCuti->aturanPemicu()->exists() || $jenisCuti->aturanTarget()->exists() || $jenisCuti->riwayatCuti()->exists()
        ) {
            return redirect()
                ->route('master.jenis-cuti.index')
                ->with('error', 'Jenis cuti sudah digunakan. Silakan nonaktifkan jenis cuti tersebut.');
        }

        $jenisCuti->delete();

        return redirect()
            ->route('master.jenis-cuti.index')
            ->with('success', 'Jenis cuti berhasil dihapus.');
    }
    private function hasilSinkronisasi(JenisCuti $jenisCuti, string $pesan): array
    {
        if (!$jenisCuti->is_active || $jenisCuti->periode_kuota === 'per_kejadian') {
            return ['success', $pesan];
        }

        try {
            $status = Artisan::call('cuti:sinkronisasi');
        } catch (\Throwable $e) {
            report($e);
            $status = 1;
        }

        return $status === 0
            ? ['success', $pesan . ' Sinkronisasi kuota selesai.']
            : ['error', $pesan . ' Sebagian sinkronisasi gagal. Jalankan ulang dari halaman kuota.'];
    }
}
