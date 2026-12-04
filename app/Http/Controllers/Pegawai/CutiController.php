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
    public function __construct(
        private PengajuanCutiService $service
    ) {}

    private function pegawai(): Pegawai
    {
        return Pegawai::where('user_id', auth()->id())
            ->where('status', 'aktif')
            ->firstOrFail();
    }

    private function milik(int $id): PengajuanCuti
    {
        return PengajuanCuti::where(
            'pegawai_id',
            $this->pegawai()->id
        )->findOrFail($id);
    }

    private function kembali()
    {
        return redirect()
            ->route(auth()->user()->role . '.cuti.index')
            ->with('success', 'Data cuti berhasil diproses.');
    }

    private function daftarKuota(Pegawai $pegawai)
    {
        $tanggal = now()->toDateString();

        return KuotaCuti::query()
            ->pegawai($pegawai->id)
            ->aktif()
            ->berlakuPada($tanggal)
            ->whereHas('jenisCuti', function ($query) {
                $query->aktif();
            })
            ->with('jenisCuti')
            ->get()
            ->sortBy([
                fn($a, $b) => ($a->jenisCuti->periode_kuota === 'tahunan' ? 0 : 1)
                    <=>
                    ($b->jenisCuti->periode_kuota === 'tahunan' ? 0 : 1),
                ['jenis_cuti_id', 'asc'],
                ['tanggal_mulai_periode', 'desc'],
            ])
            ->values()
            ->map(function (KuotaCuti $item) {
                $periode = match (true) {
                    $item->jenisCuti->periode_kuota === 'tahunan'
                        && $item->tahun !== null => (string) $item->tahun,

                    $item->tanggal_akhir_periode !== null =>
                    $item->tanggal_mulai_periode
                        ->copy()
                        ->locale('id')
                        ->translatedFormat('d M Y')
                        . ' – '
                        . $item->tanggal_akhir_periode
                        ->copy()
                        ->locale('id')
                        ->translatedFormat('d M Y'),

                    $item->tanpa_batas => 'Tanpa Batas',

                    default => 'Periode Aktif',
                };

                $total = $item->total_kuota;
                $terpakai = (int) $item->kuota_terpakai;
                $pengajuan = (int) $item->kuota_direservasi;
                $hangus = (int) $item->kuota_hangus;
                $tersedia = $item->sisa_kuota;

                $persentase = [
                    'terpakai' => 0,
                    'pengajuan' => 0,
                    'hangus' => 0,
                    'tersedia' => 0,
                ];

                if (!$item->tanpa_batas && $total > 0) {
                    $sisaPersen = 100;

                    foreach (
                        [
                            'terpakai' => $terpakai,
                            'pengajuan' => $pengajuan,
                            'hangus' => $hangus,
                            'tersedia' => $tersedia,
                        ] as $key => $nilai
                    ) {
                        $persentase[$key] = min(
                            $sisaPersen,
                            max(0, ($nilai / $total) * 100)
                        );

                        $sisaPersen = max(
                            0,
                            $sisaPersen - $persentase[$key]
                        );
                    }
                }

                return [
                    'id' => $item->id,
                    'jenis_cuti_id' => $item->jenis_cuti_id,
                    'nama' => $item->jenisCuti->nama,
                    'kode' => $item->jenisCuti->kode,
                    'periode' => $periode,
                    'kode_periode' => $item->kode_periode,
                    'periode_kuota' => $item->jenisCuti->periode_kuota,
                    'tahun' => $item->tahun,
                    'tanpa_batas' => $item->tanpa_batas,
                    'dasar' => $item->kuota_dasar,
                    'akumulasi' => (int) $item->kuota_akumulasi,
                    'penyesuaian' => (int) $item->kuota_penyesuaian,
                    'total' => $total,
                    'terpakai' => $terpakai,
                    'pengajuan' => $pengajuan,
                    'hangus' => $hangus,
                    'tersedia' => $tersedia,
                    'persentase' => $persentase,
                ];
            });
    }

    public function index(Request $request)
    {
        $pegawai = $this->pegawai();
        $tahun = now()->year;

        $daftarKuota = $this->daftarKuota($pegawai);

        $saldo = KuotaCuti::where('pegawai_id', $pegawai->id)
            ->where('tahun', $tahun)
            ->whereHas('jenisCuti', function ($query) {
                $query->where('periode_kuota', 'tahunan');
            })
            ->get();

        $kuota = [
            'dasar' => $saldo->sum('kuota_dasar'),
            'akumulasi' => $saldo->sum('kuota_akumulasi'),
            'total' => $saldo->sum('total_kuota'),
            'terpakai' => $saldo->sum('kuota_terpakai'),
            'pengajuan' => $saldo->sum('kuota_direservasi'),
            'tersedia' => $saldo
                ->where('is_active', true)
                ->sum('sisa_kuota'),
        ];

        $filter = $request->query('filter', 'semua');

        $daftarFilter = [
            'semua' => 'Semua',
            'draft' => 'Draft',
            'diproses' => 'Diproses',
            'selesai' => 'Selesai',
        ];

        if (
            !is_string($filter) ||
            !array_key_exists($filter, $daftarFilter)
        ) {
            $filter = 'semua';
        }

        $statusDiproses = [
            PengajuanCuti::STATUS_PENDING_ATASAN,
            PengajuanCuti::STATUS_PENDING_KEPALA_BAGIAN,
            PengajuanCuti::STATUS_PENDING_DIREKTUR,
            PengajuanCuti::STATUS_PENDING_KONFIRMASI_PEMOHON,
            PengajuanCuti::STATUS_PENDING_PENERBITAN_SK,
        ];

        $statusSelesai = [
            PengajuanCuti::STATUS_APPROVED,
            PengajuanCuti::STATUS_PARTIALLY_APPROVED,
            PengajuanCuti::STATUS_REJECTED,
            PengajuanCuti::STATUS_CANCELLED,
        ];

        $queryDasar = PengajuanCuti::where(
            'pegawai_id',
            $pegawai->id
        );

        $jumlahPengajuan = [
            'semua' => (clone $queryDasar)->count(),

            'draft' => (clone $queryDasar)
                ->where('status', PengajuanCuti::STATUS_DRAFT)
                ->count(),

            'diproses' => (clone $queryDasar)
                ->whereIn('status', $statusDiproses)
                ->count(),

            'selesai' => (clone $queryDasar)
                ->whereIn('status', $statusSelesai)
                ->count(),
        ];

        $query = (clone $queryDasar)->with('jenisCuti');

        switch ($filter) {
            case 'draft':
                $query->where(
                    'status',
                    PengajuanCuti::STATUS_DRAFT
                );
                break;

            case 'diproses':
                $query->whereIn('status', $statusDiproses);
                break;

            case 'selesai':
                $query->whereIn('status', $statusSelesai);
                break;
        }

        $pengajuan = $query
            ->latest('id')
            ->paginate(5)
            ->appends(['filter' => $filter]);

        return view('pegawai.cuti.index', compact(
            'tahun',
            'kuota',
            'daftarKuota',
            'pengajuan',
            'filter',
            'daftarFilter',
            'jumlahPengajuan'
        ));
    }

    public function show(int $id)
    {
        $item = $this->milik($id)->load([
            'jenisCuti',
            'details',
            'persetujuans.approver',
            'suratPermohonanFinal',
            'skCutiTerbit',
        ]);

        return view('pegawai.cuti.show', [
            'item' => $item,
            'prefix' => auth()->user()->role . '.cuti.',
        ]);
    }

    public function surat(
        int $id,
        \App\Services\Cuti\FileSuratPermohonanCutiService $service
    ) {
        $surat = $this->milik($id)
            ->suratPermohonanFinal()
            ->firstOrFail();

        return $this->pdf(
            $service->bacaSurat($surat),
            'surat-cuti-' . $id . '.pdf'
        );
    }

    public function sk(
        int $id,
        \App\Services\Cuti\SkCutiService $service
    ) {
        $sk = $this->milik($id)
            ->skCutiTerbit()
            ->firstOrFail();

        return $this->pdf(
            $service->bacaSk($sk),
            'sk-cuti-' . $id . '.pdf'
        );
    }

    public function lampiran(int $id)
    {
        $item = $this->milik($id);
        $path = $item->lampiran;
        abort_unless(is_string($path) && str_starts_with($path, 'cuti/lampiran/') && !str_contains($path, '..') && !str_contains($path, '\\'), 404);
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($disk->exists($path), 404);
        $mime = $disk->mimeType($path);
        abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true), 415);
        return $disk->response($path, basename($path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], request()->query('mode') === 'lihat' ? 'inline' : 'attachment');
    }

    private function pdf(string $binary, string $name)
    {
        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->query('mode') === 'lihat' ? 'inline' : 'attachment') . '; filename="' . $name . '"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function create()
    {
        $this->pegawai();

        return view('pegawai.cuti.form', [
            'draft' => null,
            'jenis' => JenisCuti::where('is_active', true)->get(),
            'pegawaiKalender' => $this->pegawai(),
        ]);
    }

    public function edit(int $id)
    {
        $draft = $this->milik($id);

        abort_unless($draft->status === 'draft', 403);

        return view('pegawai.cuti.form', [
            'draft' => $draft,
            'jenis' => JenisCuti::where('is_active', true)->get(),
            'pegawaiKalender' => $this->pegawai(),
        ]);
    }

    private function simpan(
        Request $request,
        ?PengajuanCuti $draft = null
    ) {
        $this->pegawai();

        $data = $request->validate([
            'jenis_cuti_id' => 'required|integer|exists:jenis_cuti,id',
            'tanggal_mulai' => 'required|date_format:Y-m-d',
            'tanggal_selesai' => 'required|date_format:Y-m-d|after_or_equal:tanggal_mulai',
            'alasan' => 'required|string|max:10000',
            'lampiran' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $path = $request->file('lampiran')
            ?->store('cuti/lampiran', 'local');

        if ($request->hasFile('lampiran') && !$path) {
            throw ValidationException::withMessages([
                'lampiran' => 'Gagal menyimpan lampiran.',
            ]);
        }

        $args = [
            (int) $data['jenis_cuti_id'],
            $data['tanggal_mulai'],
            $data['tanggal_selesai'],
            $data['alasan'],
            $path ?: $draft?->lampiran,
        ];

        try {
            if ($draft) {
                $this->service->ubahDraft(
                    auth()->id(),
                    $draft->id,
                    ...$args
                );
            } else {
                $this->service->buatDraft(
                    auth()->id(),
                    ...$args
                );
            }
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        return $this->kembali();
    }

    public function store(Request $request)
    {
        return $this->simpan($request);
    }

    public function update(Request $request, int $id)
    {
        return $this->simpan(
            $request,
            $this->milik($id)
        );
    }

    public function destroy(int $id)
    {
        $this->milik($id);

        $this->service->hapusDraft(
            auth()->id(),
            $id
        );

        return $this->kembali();
    }

    public function ajukan(int $id)
    {
        $this->milik($id);

        $this->service->ajukanDraft(
            auth()->id(),
            $id
        );

        return $this->kembali();
    }

    public function konfirmasi(Request $request, int $id, \App\Services\Cuti\KonfirmasiCutiService $service)
    {
        $this->milik($id);
        $data = $request->validate(['keputusan' => 'required|in:terima,batal', 'alasan' => 'required_if:keputusan,batal|nullable|string|max:10000']);
        if ($data['keputusan'] === 'terima') {
            $service->terima(auth()->id(), $id);
        } else {
            $service->batalkan(auth()->id(), $id, $data['alasan']);
        }
        return redirect()->route(auth()->user()->role . '.cuti.show', $id)->with('success', 'Konfirmasi cuti berhasil disimpan.');
    }

    public function batal(Request $request, int $id)
    {
        $this->milik($id);

        $data = $request->validate([
            'alasan' => 'required|string|max:10000',
        ]);

        $this->service->batalkanPengajuan(
            auth()->id(),
            $id,
            $data['alasan']
        );

        return $this->kembali();
    }
}