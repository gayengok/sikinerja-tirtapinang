<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\KategoriCuti;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriCutiController extends Controller
{
    public function index()
    {
        $kategoris = KategoriCuti::withCount('jenisCutis')->orderBy('nama')->get();
        return view('master.kategori-cuti.index', compact('kategoris'));
    }

    private function data(Request $request, ?KategoriCuti $kategori = null): array
    {
        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode')))]);
        $unik = Rule::unique('kategori_cuti', 'kode');
        if ($kategori) {
            $unik->ignore($kategori->id);
        }
        return $request->validate([
            'kode' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', $unik],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    public function store(Request $request)
    {
        KategoriCuti::create($this->data($request));
        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, KategoriCuti $kategoriCuti)
    {
        $kategoriCuti->update($this->data($request, $kategoriCuti));
        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(KategoriCuti $kategoriCuti)
    {
        if ($kategoriCuti->jenisCutis()->exists()) {
            return back()->with('error', 'Kategori masih digunakan.');
        }
        $kategoriCuti->delete();
        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
