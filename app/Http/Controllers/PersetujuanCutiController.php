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
    private function pegawai(): Pegawai
    {
        $user = auth()->user();

        abort_unless(
            in_array($user->role, [
                'atasan',
                'kepala_bagian',
                'direktur',
            ], true),
            403
        );

        return Pegawai::where('user_id', $user->id)
            ->where('status', 'aktif')
            ->firstOrFail();
    }

    private function query()
    {
        $user = auth()->user();
        $pegawai = $this->pegawai();

        return PengajuanCuti::query()
            ->where('pegawai_id', '!=', $pegawai->id)
            ->whereHas('persetujuans', function ($query) use ($pegawai, $user) {
                $query->where('approver_id', $pegawai->id)
                    ->where('role_approver', $user->role)
                    ->whereNotNull('diterima_pada');
            });
    }

    private function prefix(): string
    {
        return auth()->user()->role . '.persetujuan-cuti.';
    }

    private function menungguQuery($query, Pegawai $pegawai, string $role)
    {
        return $query
            ->where('status', 'pending_' . $role)
            ->where('current_approver_id', $pegawai->id)
            ->whereHas('persetujuans', function ($query) use ($pegawai, $role) {
                $query->where('approver_id', $pegawai->id)
                    ->where('role_approver', $role)
                    ->where('status', 'pending')
                    ->whereNotNull('diterima_pada');
            });
    }

    public function index(Request $request)
    {
        $pegawai = $this->pegawai();
        $role = auth()->user()->role;

        $daftarFilter = [
            'semua' => 'Semua Status',
            'menunggu' => 'Menunggu',
            'diproses' => 'Diproses',
        ];

        $filter = $request->query('filter', 'semua');

        if (
            !is_string($filter) ||
            !array_key_exists($filter, $daftarFilter)
        ) {
            $filter = 'semua';
        }

        $search = $request->query('search', '');

        $search = is_string($search)
            ? mb_substr(trim($search), 0, 150)
            : '';

        $queryDasar = $this->query();

        $jumlahSemua = (clone $queryDasar)->count();

        $jumlahMenunggu = $this->menungguQuery(
            clone $queryDasar,
            $pegawai,
            $role
        )->count();

        $ringkasan = [
            'semua' => $jumlahSemua,
            'menunggu' => $jumlahMenunggu,
            'diproses' => $jumlahSemua - $jumlahMenunggu,
        ];

        $queryPencarian = clone $queryDasar;

        if ($search !== '') {
            $kataKunci = '%' . $search . '%';

            $queryPencarian->where(function ($query) use ($kataKunci) {
                $query->where('nomor_pengajuan', 'like', $kataKunci)
                    ->orWhereHas('pegawai', function ($query) use ($kataKunci) {
                        $query->where(function ($query) use ($kataKunci) {
                            $query->where('nama', 'like', $kataKunci)
                                ->orWhere('nip', 'like', $kataKunci)
                                ->orWhereHas('jabatan', function ($query) use ($kataKunci) {
                                    $query->where('nama', 'like', $kataKunci);
                                });
                        });
                    })
                    ->orWhereHas('jenisCuti', function ($query) use ($kataKunci) {
                        $query->where('nama', 'like', $kataKunci);
                    });
            });
        }

        $jumlahHasilSemua = (clone $queryPencarian)->count();

        $jumlahHasilMenunggu = $this->menungguQuery(
            clone $queryPencarian,
            $pegawai,
            $role
        )->count();

        $jumlahFilter = [
            'semua' => $jumlahHasilSemua,
            'menunggu' => $jumlahHasilMenunggu,
            'diproses' => $jumlahHasilSemua - $jumlahHasilMenunggu,
        ];

        $query = (clone $queryPencarian)->with([
            'pegawai.jabatan',
            'jenisCuti',
            'persetujuans' => function ($query) use ($pegawai, $role) {
                $query->where('approver_id', $pegawai->id)
                    ->where('role_approver', $role)
                    ->whereNotNull('diterima_pada');
            },
        ]);

        $queryMenunggu = $this->menungguQuery(
            clone $queryDasar,
            $pegawai,
            $role
        )->select('id');

        switch ($filter) {
            case 'menunggu':
                $query->whereIn('id', clone $queryMenunggu);
                break;

            case 'diproses':
                $query->whereNotIn('id', clone $queryMenunggu);
                break;
        }

        $items = $query
            ->orderByRaw(
                'CASE WHEN status = ? AND current_approver_id = ? THEN 0 ELSE 1 END',
                [
                    'pending_' . $role,
                    $pegawai->id,
                ]
            )
            ->latest('id')
            ->paginate(10)
            ->appends([
                'filter' => $filter,
                'search' => $search,
            ]);

        $items->getCollection()->each(function ($item) use ($pegawai, $role) {
            $persetujuan = $item->persetujuans->first();

            $menunggu = $persetujuan &&
                $persetujuan->isPending() &&
                $item->status === 'pending_' . $role &&
                (int) $item->current_approver_id === (int) $pegawai->id;

            $item->setAttribute(
                'menunggu_keputusan_saya',
                (bool) $menunggu
            );

            $item->setAttribute(
                'status_persetujuan_saya',
                $persetujuan?->status
            );

            $item->setAttribute(
                'label_persetujuan_saya',
                $persetujuan?->status_label
            );
        });

        return view('persetujuan-cuti.index', [
            'items' => $items,
            'prefix' => $this->prefix(),
            'role' => $role,
            'filter' => $filter,
            'search' => $search,
            'daftarFilter' => $daftarFilter,
            'ringkasan' => $ringkasan,
            'jumlahFilter' => $jumlahFilter,
        ]);
    }

    public function show(int $id)
    {
        $pegawai = $this->pegawai();
        $role = auth()->user()->role;

        $item = $this->query()
            ->with([
                'pegawai.jabatan',
                'jenisCuti',
                'details',
                'persetujuans.approver',
                'suratPermohonanFinal',
                'skCutiTerbit',
            ])
            ->findOrFail($id);

        $aktif = $item->persetujuans->first(
            fn($p) =>
            $p->isPending() &&
                $p->role_approver === $role &&
                (int) $p->approver_id === (int) $pegawai->id &&
                (int) $p->approver_id === (int) $item->current_approver_id
        );

        return view('persetujuan-cuti.show', [
            'item' => $item,
            'aktif' => $aktif,
            'prefix' => $this->prefix(),
        ]);
    }

    public function proses(
        Request $request,
        int $id,
        PersetujuanCutiService $service,
        SkCutiService $skService
    ) {
        $this->query()->findOrFail($id);

        $data = $request->validate([
            'tanggal_disetujui' => 'nullable|array|max:366',
            'tanggal_disetujui.*' => 'required|date_format:Y-m-d|distinct',
            'catatan' => 'nullable|string|max:16000',
            'keputusan' => 'required|in:proses,tolak',
        ]);

        $tanggal = $data['keputusan'] === 'tolak'
            ? []
            : ($data['tanggal_disetujui'] ?? []);

        if ($data['keputusan'] === 'proses' && !$tanggal) {
            throw ValidationException::withMessages([
                'tanggal_disetujui' => 'Pilih minimal satu tanggal atau gunakan Tolak Seluruhnya.',
            ]);
        }

        try {
            if (auth()->user()->role === 'direktur' && $tanggal) {
                $sk = $request->validate([
                    'nomor_sk' => 'required|string|max:150',
                    'tanggal_sk' => 'required|date_format:Y-m-d',
                    'file_sk' => 'required|file|mimes:pdf|max:10240',
                ]);

                $skService->finalisasi(
                    auth()->id(),
                    $id,
                    $tanggal,
                    $sk['nomor_sk'],
                    $sk['tanggal_sk'],
                    $request->file('file_sk'),
                    $data['catatan'] ?? null
                );
            } else {
                $service->proses(
                    auth()->id(),
                    $id,
                    $tanggal,
                    $data['catatan'] ?? null
                );
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors([
                    'persetujuan' => 'Persetujuan gagal diproses. Periksa tanda tangan aktif dan log aplikasi.',
                ]);
        }

        return redirect()
            ->route($this->prefix() . 'show', $id)
            ->with('success', 'Keputusan cuti berhasil disimpan.');
    }

    public function surat(
        int $id,
        FileSuratPermohonanCutiService $service
    ) {
        $item = $this->query()->findOrFail($id);

        $surat = $item->suratPermohonanFinal()
            ->firstOrFail();

        return $this->pdf(
            $service->bacaSurat($surat),
            'surat-cuti-' . $id . '.pdf'
        );
    }

    public function sk(
        int $id,
        SkCutiService $service
    ) {
        $item = $this->query()->findOrFail($id);

        return $this->pdf(
            $service->bacaSk(
                $item->skCutiTerbit()->firstOrFail()
            ),
            'sk-cuti-' . $id . '.pdf'
        );
    }

    private function pdf(string $binary, string $name)
    {
        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}