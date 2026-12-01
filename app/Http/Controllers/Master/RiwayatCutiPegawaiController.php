<?php
namespace App\Http\Controllers\Master;
use App\Http\Controllers\Controller;
use App\Models\RiwayatCutiPegawai;
use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\KuotaCuti;
use App\Models\PengajuanCuti;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
class RiwayatCutiPegawaiController extends Controller
{
    public function index()
    {
        $items = RiwayatCutiPegawai::latest('id')->paginate(15);
        $jenis = JenisCuti::orderBy('nama')->get();
        $pegawai = Pegawai::orderBy('nama')->get();
        return view('master.riwayat-cuti.index', compact('items','jenis','pegawai'));
    }
    private function data(Request $request, ?RiwayatCutiPegawai $item = null): array
    {
        if (KuotaCuti::exists() || PengajuanCuti::where('status', '!=', 'draft')->exists()) {
            throw ValidationException::withMessages(['data' => 'Perubahan diblokir setelah kuota atau pengajuan tercatat. Diperlukan rekonsiliasi terlebih dahulu.']);
        }
        $data = $request->validate(['pegawai_id'=>'required|exists:pegawais,id', 'jenis_cuti_id'=>'required|exists:jenis_cuti,id', 'tanggal_mulai'=>'required|date_format:Y-m-d|before_or_equal:today', 'tanggal_selesai'=>'required|date_format:Y-m-d|after_or_equal:tanggal_mulai|before_or_equal:today', 'nomor_dokumen'=>'nullable|string|max:150', 'keterangan'=>'required|string|max:10000']);
        $data['dicatat_oleh'] = $request->user()->id;
        if (RiwayatCutiPegawai::where('pegawai_id', $data['pegawai_id'])->where('jenis_cuti_id', $data['jenis_cuti_id'])->where('tanggal_mulai', '<=', $data['tanggal_selesai'])->where('tanggal_selesai', '>=', $data['tanggal_mulai'])->when($item, fn($q) => $q->where('id', '!=', $item->id))->exists()) {
            throw ValidationException::withMessages(['tanggal_mulai' => 'Riwayat bertumpang tindih.']);
        }
        return $data;
    }
    public function store(Request $request)
    {
        RiwayatCutiPegawai::create($this->data($request));
        return back()->with('success','Data berhasil ditambahkan.');
    }
    public function update(Request $request, RiwayatCutiPegawai $riwayatCuti)
    {
        $riwayatCuti->update($this->data($request, $riwayatCuti));
        return back()->with('success','Data berhasil diperbarui.');
    }
    public function destroy(RiwayatCutiPegawai $riwayatCuti)
    {
        if (KuotaCuti::exists() || PengajuanCuti::where('status', '!=', 'draft')->exists()) {
            throw ValidationException::withMessages(['data' => 'Perubahan diblokir setelah kuota atau pengajuan tercatat. Diperlukan rekonsiliasi terlebih dahulu.']);
        }
        $riwayatCuti->delete();
        return back()->with('success','Data berhasil dihapus.');
    }
}
