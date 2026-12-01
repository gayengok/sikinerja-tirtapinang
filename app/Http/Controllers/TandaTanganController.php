<?php

namespace App\Http\Controllers;

use App\Services\Cuti\TandaTanganPenggunaService;
use Illuminate\Http\Request;

class TandaTanganController extends Controller
{
    public function __construct(
        private TandaTanganPenggunaService $service
    ) {}

    private function pengguna(Request $request): int
    {
        abort_unless(
            in_array(
                $request->user()->role,
                ['pegawai', 'atasan', 'kepala_bagian', 'direktur'],
                true
            ),
            403
        );

        $id = (int) $request->user()->id;

        $this->service->validasiPengguna($id);

        return $id;
    }

    private function halamanTujuan(Request $request): string
    {
        return match ($request->user()->role) {
            'pegawai' => route('pegawai.profile.index') . '#tanda-tangan',
            'atasan', 'kepala_bagian', 'direktur' => route('profile.index') . '#tanda-tangan',
            default => abort(403),
        };
    }

    public function index(Request $request)
    {
        $this->pengguna($request);

        return redirect()->to($this->halamanTujuan($request));
    }

    public function store(Request $request)
    {
        $id = $this->pengguna($request);

        $request->validate([
            'gambar' => [
                'required',
                'file',
                'max:5120',
                'mimes:png,jpg,jpeg',
            ],
        ]);

        if ($this->service->riwayat($id)->isEmpty()) {
            $this->service->simpanDariUpload(
                $id,
                $request->file('gambar')
            );
        } else {
            $this->service->gantiDariUpload(
                $id,
                $request->file('gambar')
            );
        }

        return redirect()
            ->to($this->halamanTujuan($request))
            ->with('success', 'Tanda tangan berhasil disimpan.');
    }

    public function status(Request $request, int $id)
    {
        $userId = $this->pengguna($request);

        $request->validate([
            'aktif' => ['required', 'boolean'],
        ]);

        if ($request->boolean('aktif')) {
            $this->service->aktifkan($userId, $id);
        } else {
            $this->service->nonaktifkan($userId, $id);
        }

        return redirect()
            ->to($this->halamanTujuan($request))
            ->with('success', 'Status tanda tangan diperbarui.');
    }

    public function gambar(Request $request, int $id)
    {
        return response(
            $this->service->bacaFile(
                $this->pengguna($request),
                $id
            ),
            200,
            [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}