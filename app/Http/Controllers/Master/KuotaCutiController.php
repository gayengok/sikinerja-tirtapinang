<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\JenisCuti;
use App\Models\KuotaCuti;
use App\Models\Pegawai;
use App\Services\Cuti\KuotaCutiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use LogicException;

class KuotaCutiController extends Controller
{
    public function __construct(
        protected KuotaCutiService $kuotaService
    ) {}

    public function index(Request $request)
    {
        $filter = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'pegawai_id' => ['nullable', 'integer', Rule::exists(Pegawai::class, 'id')],
            'jenis_cuti_id' => ['nullable', 'integer', 'exists:jenis_cuti,id'],
            'tahun' => ['nullable', 'integer', 'between:1900,9999'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $kuotaCutis = KuotaCuti::query()
            ->with(['pegawai', 'jenisCuti'])
            ->when($filter['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereHas('pegawai', function ($query) use ($search) {
                        $query->where('nama', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    })->orWhereHas('jenisCuti', function ($query) use ($search) {
                        $query->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%");
                    });
                });
            })
            ->when($filter['pegawai_id'] ?? null, function ($query, $id) {
                $query->where('pegawai_id', $id);
            })
            ->when($filter['jenis_cuti_id'] ?? null, function ($query, $id) {
                $query->where('jenis_cuti_id', $id);
            })
            ->when($filter['tahun'] ?? null, function ($query, $tahun) {
                $query->where('tahun', $tahun);
            })
            ->when($filter['status'] ?? null, function ($query, $status) {
                $query->where('is_active', $status === 'aktif');
            })
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $pegawais = Pegawai::query()
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get();

        $jenisCutis = JenisCuti::query()
            ->orderBy('nama')
            ->get();

        return view('master.kuota-cuti.index', compact(
            'kuotaCutis',
            'pegawais',
            'jenisCutis'
        ));
    }

    public function store(Request $request)
    {
        try {
            $status = Artisan::call('cuti:sinkronisasi');
        } catch (\Throwable $e) {
            report($e);
            $status = 1;
        }

        return redirect()->route('master.kuota-cuti.index')->with(
            $status === 0 ? 'success' : 'error',
            $status === 0
                ? 'Sinkronisasi kuota selesai. Kuota yang sudah tersedia tidak ditimpa.'
                : 'Sebagian sinkronisasi gagal. Silakan coba kembali atau periksa log aplikasi.'
        );
    }

    public function manual(Request $request)
    {
        $data = $request->validate([
            'pegawai_id' => ['required', 'integer', Rule::exists(Pegawai::class, 'id')],
            'jenis_cuti_id' => ['required', 'integer', 'exists:jenis_cuti,id'],
            'tahun' => ['required', 'integer', 'in:' . now()->year],
        ]);

        try {
            $jenis = JenisCuti::findOrFail($data['jenis_cuti_id']);
            if ($jenis->periode_kuota !== 'tahunan') {
                throw new LogicException('Pemberian manual hanya untuk kuota tahunan.');
            }
            $kuota = $this->kuotaService->berikanKuotaTahunan(
                (int) $data['pegawai_id'],
                (int) $data['jenis_cuti_id'],
                (int) $data['tahun'],
                (int) $request->user()->id
            );
            if (!$kuota->is_active) {
                throw new LogicException('Kuota periode ini tidak aktif.');
            }
        } catch (InvalidArgumentException | LogicException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Kuota tersedia. Gunakan penyesuaian untuk mengubah saldo.');
    }

    public function penyesuaian(
        Request $request,
        KuotaCuti $kuotaCuti
    ) {
        $data = $request->validate([
            'jenis_penyesuaian' => [
                'required',
                Rule::in(['tambah', 'kurang']),
            ],
            'jumlah_hari' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],
            'alasan' => [
                'required',
                'string',
                'max:1000',
            ],
            'referensi' => [
                'required',
                'uuid',
            ],
        ]);

        try {
            if ($data['jenis_penyesuaian'] === 'tambah') {
                $this->kuotaService->penambahanKuota(
                    (int) $kuotaCuti->id,
                    (int) $data['jumlah_hari'],
                    $data['alasan'],
                    $data['referensi'],
                    (int) $request->user()->id
                );
            } else {
                $this->kuotaService->penguranganKuota(
                    (int) $kuotaCuti->id,
                    (int) $data['jumlah_hari'],
                    $data['alasan'],
                    $data['referensi'],
                    (int) $request->user()->id
                );
            }
        } catch (InvalidArgumentException | LogicException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            'Penyesuaian kuota berhasil diproses.'
        );
    }

    public function destroy(Request $request, KuotaCuti $kuotaCuti)
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:1000']]);
        try {
            $this->kuotaService->hapusManual((int) $kuotaCuti->id, (int) $request->user()->id, $data['alasan']);
        } catch (InvalidArgumentException | LogicException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Kuota berhasil dihapus secara administratif.');
    }

    public function tutup(KuotaCuti $kuotaCuti)
    {
        try {
            $this->kuotaService->tutupPeriodeKuota(
                (int) $kuotaCuti->id
            );
        } catch (InvalidArgumentException | LogicException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            'Periode kuota berhasil ditutup.'
        );
    }
}
