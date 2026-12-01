<?php
namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\{Pegawai, JenisCuti, KuotaCuti, PengajuanCuti};
use App\Services\Cuti\PengajuanCutiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CutiController extends Controller
{
    public function __construct(private PengajuanCutiService $service) {}

    private function pegawai(): Pegawai
    {
        return Pegawai::where('user_id', auth()->id())->where('status', 'aktif')->firstOrFail();
    }

    private function milik(int $id): PengajuanCuti
    {
        return PengajuanCuti::where('pegawai_id', $this->pegawai()->id)->findOrFail($id);
    }

    private function kembali()
    {
        return redirect()->route(auth()->user()->role . '.cuti.index')->with('success', 'Data cuti berhasil diproses.');
    }

    public function index()
    {
        $pegawai = $this->pegawai();
        $tahun = now()->year;
        $saldo = KuotaCuti::where('pegawai_id', $pegawai->id)->where('tahun', $tahun)->whereHas('jenisCuti', fn ($q) => $q->where('periode_kuota', 'tahunan'))->get();
        $kuota = ['dasar' => $saldo->sum('kuota_dasar'), 'akumulasi' => $saldo->sum('kuota_akumulasi'), 'total' => $saldo->sum('total_kuota'), 'terpakai' => $saldo->sum('kuota_terpakai'), 'pengajuan' => $saldo->sum('kuota_direservasi'), 'tersedia' => $saldo->where('is_active', true)->sum('sisa_kuota')];
        $pengajuan = PengajuanCuti::where('pegawai_id', $pegawai->id)->with('jenisCuti')->latest('id')->paginate(15);
        return view('pegawai.cuti.index', compact('tahun', 'kuota', 'pengajuan'));
    }

    public function show(int $id)
    {
        $item = $this->milik($id)->load(['jenisCuti', 'details', 'persetujuans.approver', 'suratPermohonanFinal', 'skCutiTerbit']);
        return view('pegawai.cuti.show', ['item' => $item, 'prefix' => auth()->user()->role . '.cuti.']);
    }

    public function surat(int $id, \App\Services\Cuti\FileSuratPermohonanCutiService $service)
    {
        $surat = $this->milik($id)->suratPermohonanFinal()->firstOrFail();
        return $this->pdf($service->bacaSurat($surat), 'surat-cuti-' . $id . '.pdf');
    }

    public function sk(int $id, \App\Services\Cuti\SkCutiService $service)
    {
        $sk = $this->milik($id)->skCutiTerbit()->firstOrFail();
        return $this->pdf($service->bacaSk($sk), 'sk-cuti-' . $id . '.pdf');
    }

    private function pdf(string $binary, string $name)
    {
        return response($binary, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="' . $name . '"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function create()
    {
        $this->pegawai();
        return view('pegawai.cuti.form', ['draft' => null, 'jenis' => JenisCuti::where('is_active', true)->get()]);
    }

    public function edit(int $id)
    {
        $draft = $this->milik($id);
        abort_unless($draft->status === 'draft', 403);
        return view('pegawai.cuti.form', ['draft' => $draft, 'jenis' => JenisCuti::where('is_active', true)->get()]);
    }

    private function simpan(Request $request, ?PengajuanCuti $draft = null)
    {
        $this->pegawai();
        $data = $request->validate(['jenis_cuti_id' => 'required|integer|exists:jenis_cuti,id', 'tanggal_mulai' => 'required|date_format:Y-m-d', 'tanggal_selesai' => 'required|date_format:Y-m-d|after_or_equal:tanggal_mulai', 'alasan' => 'required|string|max:10000', 'lampiran' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240']);
        $path = $request->file('lampiran')?->store('cuti/lampiran', 'local');
        if ($request->hasFile('lampiran') && !$path) throw ValidationException::withMessages(['lampiran' => 'Gagal menyimpan lampiran.']);
        $args = [(int) $data['jenis_cuti_id'], $data['tanggal_mulai'], $data['tanggal_selesai'], $data['alasan'], $path ?: $draft?->lampiran];
        try {
            if ($draft) $this->service->ubahDraft(auth()->id(), $draft->id, ...$args);
            else $this->service->buatDraft(auth()->id(), ...$args);
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }
        return $this->kembali();
    }

    public function store(Request $request) { return $this->simpan($request); }
    public function update(Request $request, int $id) { return $this->simpan($request, $this->milik($id)); }
    public function destroy(int $id) { $this->milik($id); $this->service->hapusDraft(auth()->id(), $id); return $this->kembali(); }
    public function ajukan(int $id) { $this->milik($id); $this->service->ajukanDraft(auth()->id(), $id); return $this->kembali(); }
    public function batal(Request $request, int $id) { $this->milik($id); $data = $request->validate(['alasan' => 'required|string|max:10000']); $this->service->batalkanPengajuan(auth()->id(), $id, $data['alasan']); return $this->kembali(); }
}
