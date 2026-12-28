<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\MasterHariLibur;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class HariLiburController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2026,2100'],
            'edit' => ['nullable', 'integer', 'min:1'],
        ]);
        $now = Carbon::now('Asia/Jakarta');
        $bulan = (int) ($filter['bulan'] ?? $now->month);
        $tahun = (int) ($filter['tahun'] ?? $now->year);
        $awal = Carbon::create($tahun, $bulan, 1, 0, 0, 0, 'Asia/Jakarta');
        $siap = Schema::hasTable('master_hari_liburs');
        $liburs = $siap ? MasterHariLibur::query()
            ->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
            ->orderBy('tanggal')->get() : collect();
        $edit = isset($filter['edit']) ? $liburs->firstWhere('id', (int) $filter['edit']) : null;

        return view('master.hari-libur.index', compact('bulan', 'tahun', 'awal', 'liburs', 'edit', 'siap'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $libur = MasterHariLibur::create($data);

        return $this->kembali($libur, 'Hari libur berhasil ditambahkan.');
    }

    public function update(Request $request, MasterHariLibur $hariLibur)
    {
        $hariLibur->update($this->validasi($request, $hariLibur));

        return $this->kembali($hariLibur, 'Hari libur berhasil diperbarui.');
    }

    public function destroy(MasterHariLibur $hariLibur)
    {
        $hariLibur->delete();

        return $this->kembali($hariLibur, 'Hari libur berhasil dihapus.');
    }

    private function validasi(Request $request, ?MasterHariLibur $libur = null): array
    {
        $unique = Rule::unique('master_hari_liburs', 'tanggal');
        if ($libur) {
            $unique->ignore($libur->id);
        }

        return $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:2026-01-01', 'before_or_equal:2100-12-31', $unique],
            'jenis' => ['required', Rule::in(array_keys(MasterHariLibur::JENIS))],
            'keterangan' => ['required', 'string', 'max:200'],
            'sumber' => ['required', 'string', 'max:255'],
            'tautan_sumber' => ['nullable', 'url:http,https', 'max:2048'],
            'aktif' => ['required', 'boolean'],
        ], [
            'tanggal.unique' => 'Tanggal ini sudah terdaftar. Silakan ubah data yang ada.',
            'sumber.required' => 'Sumber hari libur wajib diisi.',
        ]);
    }

    private function kembali(MasterHariLibur $libur, string $pesan)
    {
        return to_route('master.hari-libur.index', [
            'bulan' => $libur->tanggal->month,
            'tahun' => $libur->tanggal->year,
        ])->with('success', $pesan);
    }
}
