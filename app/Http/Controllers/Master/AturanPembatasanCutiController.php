<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AturanPembatasanCuti;
use App\Models\JenisCuti;
use App\Models\KuotaCuti;
use App\Models\PengajuanCuti;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AturanPembatasanCutiController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'jenis_cuti_pemicu_id' => [
                'nullable',
                'integer',
                'exists:jenis_cuti,id',
            ],
            'jenis_cuti_target_id' => [
                'nullable',
                'integer',
                'exists:jenis_cuti,id',
            ],
            'status' => [
                'nullable',
                Rule::in(['aktif', 'nonaktif']),
            ],
        ]);

        $query = AturanPembatasanCuti::query()
            ->with(['pemicu', 'target'])
            ->when($filter['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereHas('pemicu', function ($query) use ($search) {
                        $query->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%");
                    })->orWhereHas('target', function ($query) use ($search) {
                        $query->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%");
                    });
                });
            })
            ->when(
                $filter['jenis_cuti_pemicu_id'] ?? null,
                function ($query, $id) {
                    $query->where('jenis_cuti_pemicu_id', $id);
                }
            )
            ->when(
                $filter['jenis_cuti_target_id'] ?? null,
                function ($query, $id) {
                    $query->where('jenis_cuti_target_id', $id);
                }
            )
            ->when($filter['status'] ?? null, function ($query, $status) {
                $query->where('is_active', $status === 'aktif');
            });

        $statistik = [
            'total' => AturanPembatasanCuti::query()->count(),
            'aktif' => AturanPembatasanCuti::query()
                ->where('is_active', true)
                ->count(),
            'nonaktif' => AturanPembatasanCuti::query()
                ->where('is_active', false)
                ->count(),
        ];

        $items = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $jenis = JenisCuti::query()
            ->orderBy('nama')
            ->get();

        $isLocked = $this->perubahanDiblokir();

        return view('master.pembatasan-cuti.index', compact(
            'items',
            'jenis',
            'statistik',
            'isLocked'
        ));
    }

    private function perubahanDiblokir(): bool
    {
        return PengajuanCuti::query()
            ->whereNotIn('status', [
                'draft',
                'rejected',
                'cancelled',
            ])
            ->exists()
            || KuotaCuti::query()
            ->where(function ($query) {
                $query->where('kuota_terpakai', '>', 0)
                    ->orWhere('kuota_direservasi', '>', 0)
                    ->orWhere('kuota_hangus', '>', 0);
            })
            ->exists()
            || \App\Models\RiwayatCutiPegawai::query()->exists();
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
        ?AturanPembatasanCuti $item = null
    ): array {
        $this->pastikanDapatDiubah();

        $data = $request->validate([
            'jenis_cuti_pemicu_id' => [
                'required',
                'integer',
                'exists:jenis_cuti,id',
                'different:jenis_cuti_target_id',
            ],
            'jenis_cuti_target_id' => [
                'required',
                'integer',
                'exists:jenis_cuti,id',
            ],
            'is_active' => [
                'required',
                'boolean',
            ],
        ]);

        $data['periode'] = 'tahun_berjalan';
        $data['tindakan'] = 'hilangkan_hak';

        $aturanTersedia = AturanPembatasanCuti::query()
            ->where(
                'jenis_cuti_pemicu_id',
                $data['jenis_cuti_pemicu_id']
            )
            ->where(
                'jenis_cuti_target_id',
                $data['jenis_cuti_target_id']
            )
            ->where('periode', $data['periode'])
            ->where('tindakan', $data['tindakan'])
            ->when($item, function ($query) use ($item) {
                $query->where('id', '!=', $item->id);
            })
            ->exists();

        if ($aturanTersedia) {
            throw ValidationException::withMessages([
                'jenis_cuti_target_id' => 'Aturan pembatasan cuti sudah tersedia.',
            ]);
        }

        return $data;
    }

    public function store(Request $request)
    {
        AturanPembatasanCuti::create(
            $this->data($request)
        );

        return back()->with(
            'success',
            'Aturan pembatasan cuti berhasil ditambahkan.'
        );
    }

    public function update(
        Request $request,
        AturanPembatasanCuti $pembatasanCuti
    ) {
        $pembatasanCuti->update(
            $this->data($request, $pembatasanCuti)
        );

        return back()->with(
            'success',
            'Aturan pembatasan cuti berhasil diperbarui.'
        );
    }

    public function destroy(
        AturanPembatasanCuti $pembatasanCuti
    ) {
        $this->pastikanDapatDiubah();

        $pembatasanCuti->delete();

        return back()->with(
            'success',
            'Aturan pembatasan cuti berhasil dihapus.'
        );
    }
}