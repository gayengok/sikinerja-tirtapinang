<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\TemplateSuratCuti;
use App\Services\Cuti\TemplateSuratCutiService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TemplateSuratCutiController extends Controller
{
    public function __construct(private TemplateSuratCutiService $service) {}

    public function index()
    {
        $templates = TemplateSuratCuti::query()->permohonanCuti()->terbaru()->paginate(10);
        return view('master.template-surat-cuti.index', compact('templates'));
    }

    public function create()
    {
        return view('master.template-surat-cuti.form', ['template' => new TemplateSuratCuti(), 'versiBaru' => false]);
    }

    public function edit(TemplateSuratCuti $templateSuratCuti)
    {
        return view('master.template-surat-cuti.form', ['template' => $templateSuratCuti, 'versiBaru' => $templateSuratCuti->is_active || $templateSuratCuti->diaktifkan_pada !== null || $templateSuratCuti->sudahDigunakan()]);
    }

    private function data(Request $request): array
    {
        $data = $request->only(['nama_template','nama_perusahaan','alamat_perusahaan','telepon_perusahaan','email_perusahaan','website_perusahaan','judul_surat','format_nomor_surat','isi_pembuka','isi_penutup','tempat_terbit','footer_surat']);
        $request->validate(['pengaturan_json' => 'required|string', 'tindakan_logo' => 'required|in:tetap,tanpa_logo,bawaan,upload', 'logo' => 'nullable|file|max:5120']);
        $pengaturan = json_decode($request->pengaturan_json, true);
        if (!is_array($pengaturan)) {
            throw ValidationException::withMessages(['pengaturan_json' => 'Pengaturan JSON tidak valid.']);
        }
        $data['pengaturan_tampilan'] = $pengaturan;
        return $data;
    }

    public function store(Request $request)
    {
        $this->service->buatTemplate(auth()->id(), $this->data($request), $request->tindakan_logo, $request->file('logo'));
        return redirect()->route('master.template-surat-cuti.index')->with('success', 'Template dibuat.');
    }

    public function update(Request $request, TemplateSuratCuti $templateSuratCuti)
    {
        $this->service->ubahTemplate(auth()->id(), $templateSuratCuti->id, $this->data($request), $request->tindakan_logo, $request->file('logo'));
        return redirect()->route('master.template-surat-cuti.index')->with('success', 'Template diperbarui.');
    }

    public function versi(Request $request, TemplateSuratCuti $templateSuratCuti)
    {
        $this->service->buatVersiBaru(auth()->id(), $templateSuratCuti->id, $this->data($request), $request->tindakan_logo, $request->file('logo'));
        return redirect()->route('master.template-surat-cuti.index')->with('success', 'Versi baru dibuat.');
    }

    public function status(Request $request, TemplateSuratCuti $templateSuratCuti)
    {
        $request->validate(['aktif' => 'required|boolean']);
        if ($request->boolean('aktif')) {
            $this->service->aktifkan(auth()->id(), $templateSuratCuti->id);
        } else {
            $this->service->nonaktifkan(auth()->id(), $templateSuratCuti->id);
        }
        return back()->with('success', 'Status diperbarui.');
    }

    public function destroy(TemplateSuratCuti $templateSuratCuti)
    {
        $this->service->hapusTemplate(auth()->id(), $templateSuratCuti->id);
        return back()->with('success', 'Template dihapus.');
    }
}
