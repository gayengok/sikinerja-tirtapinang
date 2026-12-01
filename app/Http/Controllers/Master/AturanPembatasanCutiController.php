<?php
namespace App\Http\Controllers\Master;
use App\Http\Controllers\Controller;
use App\Models\AturanPembatasanCuti;
use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\KuotaCuti;
use App\Models\PengajuanCuti;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
class AturanPembatasanCutiController extends Controller
{
    public function index()
    {
        $items = AturanPembatasanCuti::latest('id')->paginate(15);
        $jenis = JenisCuti::orderBy('nama')->get();
        $pegawai = Pegawai::orderBy('nama')->get();
        return view('master.pembatasan-cuti.index', compact('items','jenis','pegawai'));
    }
    private function data(Request $request, ?AturanPembatasanCuti $item = null): array
    {
        if (KuotaCuti::exists() || PengajuanCuti::where('status', '!=', 'draft')->exists()) {
            throw ValidationException::withMessages(['data' => 'Perubahan diblokir setelah kuota atau pengajuan tercatat. Diperlukan rekonsiliasi terlebih dahulu.']);
        }
        $data = $request->validate(['jenis_cuti_pemicu_id'=>'required|exists:jenis_cuti,id|different:jenis_cuti_target_id', 'jenis_cuti_target_id'=>'required|exists:jenis_cuti,id', 'is_active'=>'required|boolean']);
        $data['periode'] = 'tahun_berjalan';
        $data['tindakan'] = 'hilangkan_hak';
        if (AturanPembatasanCuti::where('jenis_cuti_pemicu_id', $data['jenis_cuti_pemicu_id'])->where('jenis_cuti_target_id', $data['jenis_cuti_target_id'])->where('periode', $data['periode'])->where('tindakan', $data['tindakan'])->when($item, fn($q) => $q->where('id', '!=', $item->id))->exists()) {
            throw ValidationException::withMessages(['jenis_cuti_target_id' => 'Aturan sudah tersedia.']);
        }
        return $data;
    }
    public function store(Request $request)
    {
        AturanPembatasanCuti::create($this->data($request));
        return back()->with('success','Data berhasil ditambahkan.');
    }
    public function update(Request $request, AturanPembatasanCuti $pembatasanCuti)
    {
        $pembatasanCuti->update($this->data($request, $pembatasanCuti));
        return back()->with('success','Data berhasil diperbarui.');
    }
    public function destroy(AturanPembatasanCuti $pembatasanCuti)
    {
        if (KuotaCuti::exists() || PengajuanCuti::where('status', '!=', 'draft')->exists()) {
            throw ValidationException::withMessages(['data' => 'Perubahan diblokir setelah kuota atau pengajuan tercatat. Diperlukan rekonsiliasi terlebih dahulu.']);
        }
        $pembatasanCuti->delete();
        return back()->with('success','Data berhasil dihapus.');
    }
}
