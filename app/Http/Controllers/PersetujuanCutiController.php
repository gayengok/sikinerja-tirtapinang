<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Services\Cuti\PersetujuanCutiService;
use App\Services\Cuti\SkCutiService;
use App\Services\Cuti\FileSuratPermohonanCutiService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PersetujuanCutiController extends Controller
{
    private function query()
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['atasan', 'kepala_bagian', 'direktur'], true), 403);
        $pegawai = Pegawai::where('user_id', $user->id)->where('status', 'aktif')->firstOrFail();
        return PengajuanCuti::query()->where('pegawai_id', '!=', $pegawai->id)->whereHas('persetujuans', fn ($q) => $q->where('approver_id', $pegawai->id)->where('role_approver', $user->role)->whereNotNull('diterima_pada'));
    }

    private function prefix(): string
    {
        return auth()->user()->role . '.persetujuan-cuti.';
    }

    public function index()
    {
        $items = $this->query()->with(['pegawai', 'jenisCuti'])->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', ['pending_' . auth()->user()->role])->latest('id')->paginate(20);
        return view('persetujuan-cuti.index', ['items' => $items, 'prefix' => $this->prefix()]);
    }

    public function show(int $id)
    {
        $item = $this->query()->with(['pegawai', 'jenisCuti', 'details', 'persetujuans.approver', 'suratPermohonanFinal', 'skCutiTerbit'])->findOrFail($id);
        $aktif = $item->persetujuans->first(fn ($p) => $p->isPending() && $p->role_approver === auth()->user()->role && (int) $p->approver_id === (int) $item->current_approver_id);
        return view('persetujuan-cuti.show', ['item' => $item, 'aktif' => $aktif, 'prefix' => $this->prefix()]);
    }

    public function proses(Request $request, int $id, PersetujuanCutiService $service, SkCutiService $skService)
    {
        $this->query()->findOrFail($id);
        $data = $request->validate(['tanggal_disetujui' => 'nullable|array|max:366', 'tanggal_disetujui.*' => 'required|date_format:Y-m-d|distinct', 'catatan' => 'nullable|string|max:16000', 'keputusan' => 'required|in:proses,tolak']);
        $tanggal = $data['keputusan'] === 'tolak' ? [] : ($data['tanggal_disetujui'] ?? []);
        if ($data['keputusan'] === 'proses' && !$tanggal) {
            throw ValidationException::withMessages(['tanggal_disetujui' => 'Pilih minimal satu tanggal atau gunakan Tolak Seluruhnya.']);
        }
        try {
            if (auth()->user()->role === 'direktur' && $tanggal) {
                $sk = $request->validate(['nomor_sk' => 'required|string|max:150', 'tanggal_sk' => 'required|date_format:Y-m-d', 'file_sk' => 'required|file|mimes:pdf|max:10240']);
                $skService->finalisasi(auth()->id(), $id, $tanggal, $sk['nomor_sk'], $sk['tanggal_sk'], $request->file('file_sk'), $data['catatan'] ?? null);
            } else {
                $service->proses(auth()->id(), $id, $tanggal, $data['catatan'] ?? null);
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['persetujuan' => 'Persetujuan gagal diproses. Periksa tanda tangan aktif dan log aplikasi.']);
        }
        return redirect()->route($this->prefix() . 'show', $id)->with('success', 'Keputusan cuti berhasil disimpan.');
    }

    public function surat(int $id, FileSuratPermohonanCutiService $service)
    {
        $item = $this->query()->findOrFail($id);
        $surat = $item->suratPermohonanFinal()->firstOrFail();
        return $this->pdf($service->bacaSurat($surat), 'surat-cuti-' . $id . '.pdf');
    }

    public function sk(int $id, SkCutiService $service)
    {
        $item = $this->query()->findOrFail($id);
        return $this->pdf($service->bacaSk($item->skCutiTerbit()->firstOrFail()), 'sk-cuti-' . $id . '.pdf');
    }

    private function pdf(string $binary, string $name)
    {
        return response($binary, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="' . $name . '"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
