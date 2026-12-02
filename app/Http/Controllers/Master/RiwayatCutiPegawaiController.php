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
    public function index(Request $request)
    {
        $filter = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawais,id'],
            'jenis_cuti_id' => ['nullable', 'integer', 'exists:jenis_cuti,id'],
            'tahun' => ['nullable', 'integer', 'between:1900,9999'],
        ]);

        $query = RiwayatCutiPegawai::query()
            ->with(['pegawai', 'jenisCuti'])
            ->when($filter['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereHas('pegawai', function ($query) use ($search) {
                        $query->where('nama', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    })
                        ->orWhereHas('jenisCuti', function ($query) use ($search) {
                            $query->where('nama', 'like', "%{$search}%")
                                ->orWhere('kode', 'like', "%{$search}%");
                        })
                        ->orWhere('nomor_dokumen', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->when($filter['pegawai_id'] ?? null, function ($query, $id) {
                $query->where('pegawai_id', $id);
            })
            ->when($filter['jenis_cuti_id'] ?? null, function ($query, $id) {
                $query->where('jenis_cuti_id', $id);
            })
            ->when($filter['tahun'] ?? null, function ($query, $tahun) {
                $query->where('tanggal_mulai', '<=', sprintf('%04d-12-31', $tahun))
                    ->where('tanggal_selesai', '>=', sprintf('%04d-01-01', $tahun));
            });

        $statistik = [
            'total' => (clone $query)->count(),
            'pegawai' => (clone $query)
                ->distinct()
                ->count('pegawai_id'),
            'jenis_cuti' => (clone $query)
                ->distinct()
                ->count('jenis_cuti_id'),
        ];

        $items = (clone $query)
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $jenis = JenisCuti::query()
            ->orderBy('nama')
            ->get();

        $pegawai = Pegawai::query()
            ->orderBy('nama')
            ->get();

        $tahunTersedia = RiwayatCutiPegawai::query()
            ->selectRaw('MIN(tanggal_mulai) as tanggal_awal')
            ->selectRaw('MAX(tanggal_selesai) as tanggal_akhir')
            ->first();

        $tahunAwal = $tahunTersedia?->tanggal_awal
            ? (int) substr($tahunTersedia->tanggal_awal, 0, 4)
            : now()->year;

        $tahunAkhir = $tahunTersedia?->tanggal_akhir
            ? max(now()->year, (int) substr($tahunTersedia->tanggal_akhir, 0, 4))
            : now()->year;

        $daftarTahun = range($tahunAkhir, $tahunAwal);

        $isLocked = $this->perubahanDiblokir();

        return view('master.riwayat-cuti.index', compact(
            'items',
            'jenis',
            'pegawai',
            'statistik',
            'daftarTahun',
            'isLocked'
        ));
    }

    private function perubahanDiblokir(): bool
    {
        return KuotaCuti::exists()
            || PengajuanCuti::where('status', '!=', 'draft')->exists();
    }

    private function pastikanDapatDiubah(): void
    {
        if ($this->perubahanDiblokir()) {
            throw ValidationException::withMessages([
                'data' => 'Perubahan diblokir setelah kuota atau pengajuan tercatat. Diperlukan rekonsiliasi terlebih dahulu.',
            ]);
        }
    }

    private function data(
        Request $request,
        ?RiwayatCutiPegawai $item = null
    ): array {
        $this->pastikanDapatDiubah();

        $data = $request->validate([
            'pegawai_id' => [
                'required',
                'integer',
                'exists:pegawais,id',
            ],
            'jenis_cuti_id' => [
                'required',
                'integer',
                'exists:jenis_cuti,id',
            ],
            'tanggal_mulai' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'tanggal_selesai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:tanggal_mulai',
                'before_or_equal:today',
            ],
            'nomor_dokumen' => [
                'nullable',
                'string',
                'max:150',
            ],
            'keterangan' => [
                'required',
                'string',
                'max:10000',
            ],
        ]);

        $data['dicatat_oleh'] = $request->user()->id;

        $bertumpangTindih = RiwayatCutiPegawai::query()
            ->where('pegawai_id', $data['pegawai_id'])
            ->where('jenis_cuti_id', $data['jenis_cuti_id'])
            ->where('tanggal_mulai', '<=', $data['tanggal_selesai'])
            ->where('tanggal_selesai', '>=', $data['tanggal_mulai'])
            ->when($item, function ($query) use ($item) {
                $query->where('id', '!=', $item->id);
            })
            ->exists();

        if ($bertumpangTindih) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Riwayat bertumpang tindih.',
            ]);
        }

        return $data;
    }

    public function store(Request $request)
    {
        RiwayatCutiPegawai::create(
            $this->data($request)
        );

        return back()->with(
            'success',
            'Data riwayat cuti berhasil ditambahkan.'
        );
    }

    public function update(
        Request $request,
        RiwayatCutiPegawai $riwayatCuti
    ) {
        $riwayatCuti->update(
            $this->data($request, $riwayatCuti)
        );

        return back()->with(
            'success',
            'Data riwayat cuti berhasil diperbarui.'
        );
    }

    public function destroy(
        RiwayatCutiPegawai $riwayatCuti
    ) {
        $this->pastikanDapatDiubah();

        $riwayatCuti->delete();

        return back()->with(
            'success',
            'Data riwayat cuti berhasil dihapus.'
        );
    }
}