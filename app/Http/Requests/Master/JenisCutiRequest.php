<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JenisCutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'master';
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['kode' => strtoupper(trim((string) $this->input('kode'))), 'nama' => trim((string) $this->input('nama'))]);
    }

    public function rules(): array
    {
        $unik = Rule::unique('jenis_cuti', 'kode');
        if ($jenis = $this->route('jenisCuti')) {
            $unik->ignore($jenis->getKey());
        }
        return [
            'kebijakan' => ['required', 'array'],
            'kebijakan.khusus_pegawai_tetap' => ['required', 'boolean'],
            'kebijakan.boleh_pengajuan_mundur' => ['required', 'boolean'],
            'kebijakan.boleh_pengajuan_terlambat' => ['required', 'boolean'],
            'kebijakan.boleh_mendesak' => ['required', 'boolean'],
            'kebijakan.boleh_bertahap' => ['required', 'boolean'],
            'kebijakan.boleh_cuti_sejenis_dalam_bulan' => ['required', 'boolean'],
            'kebijakan.boleh_cuti_berbeda_dalam_bulan' => ['required', 'boolean'],
            'kebijakan.wajib_serah_terima' => ['required', 'boolean'],
            'kebijakan.wajib_lapor_kembali' => ['required', 'boolean'],
            'kebijakan.wajib_persetujuan_direktur' => ['required', 'boolean'],
            'kebijakan.tembusan_kepegawaian' => ['required', 'boolean'],
            'kebijakan.perlu_verifikasi_manual' => ['required', 'boolean'],
            'kebijakan.perlu_verifikasi_hukum' => ['required', 'boolean'],
            'kebijakan.minimal_durasi_hari' => ['nullable', 'integer', 'between:1,3660'],
            'kebijakan.maksimal_frekuensi' => ['nullable', 'integer', 'between:1,3660'],
            'kebijakan.minimal_riwayat_pengambilan' => ['nullable', 'integer', 'between:1,3660'],
            'kebijakan.panjang_siklus_masa_kerja_bulan' => ['nullable', 'integer', 'between:1,3660'],
            'kebijakan.minimal_durasi_bulan' => ['nullable', 'integer', 'between:1,3660'],
            'kebijakan.maksimal_durasi_bulan' => ['nullable', 'integer', 'between:1,3660'],
            'kebijakan.satuan_batas_pengajuan' => ['required', Rule::in(['hari_kerja', 'hari_kalender'])],
            'kebijakan.satuan_durasi' => ['required', Rule::in(['hari', 'bulan'])],
            'kebijakan.periode_frekuensi' => ['nullable', Rule::in(['seumur_kerja', 'siklus_masa_kerja'])],
            'kebijakan.kelompok_frekuensi' => ['nullable', 'string', 'max:100'],
            'kategori_cuti_id' => ['required', 'integer', 'exists:kategori_cuti,id'],
            'dasar_peraturan' => ['nullable', 'string', 'max:150'],
            'kode' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', $unik],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'periode_kuota' => ['required', Rule::in(['tahunan', 'per_kejadian', 'seumur_kerja', 'tanpa_batas'])],
            'kuota_hari' => ['exclude_if:periode_kuota,tanpa_batas', 'required', 'integer', 'min:1', 'max:4294967295'],
            'minimal_hari_pengajuan' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'maksimal_hari_pengajuan' => ['nullable', 'integer', 'between:1,366'],
            'boleh_hari_h' => ['required', 'boolean'],
            'metode_hitung_hari' => ['required', Rule::in(['hari_kerja', 'hari_kalender'])],
            'minimal_masa_kerja_bulan' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'bisa_akumulasi' => ['required', 'boolean', function ($attribute, $value, $fail) {
                if ($this->boolean('bisa_akumulasi') && $this->input('periode_kuota') !== 'tahunan') {
                    $fail('Akumulasi hanya berlaku untuk cuti tahunan.');
                }
            }],
            'tambahan_akumulasi_hari' => ['exclude_unless:bisa_akumulasi,1', 'required', 'integer', 'min:1', 'max:4294967295'],
            'maksimal_tahun_akumulasi' => ['exclude_unless:bisa_akumulasi,1', 'required', 'integer', 'min:1', 'max:4294967295'],
            'tahun_awal_siklus' => ['exclude_unless:bisa_akumulasi,1', 'required', 'integer', 'between:1900,9999'],
            'wajib_lampiran' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated();
        $lama = $this->route('jenisCuti')?->kebijakan ?? [];
        $baru = [];
        foreach (
            [
                'khusus_pegawai_tetap',
                'boleh_pengajuan_mundur',
                'boleh_pengajuan_terlambat',
                'boleh_mendesak',
                'boleh_bertahap',
                'wajib_serah_terima',
                'wajib_lapor_kembali',
                'wajib_persetujuan_direktur',
                'tembusan_kepegawaian',
                'perlu_verifikasi_manual',
                'perlu_verifikasi_hukum',
                'minimal_durasi_hari',
                'maksimal_frekuensi',
                'minimal_riwayat_pengambilan',
                'panjang_siklus_masa_kerja_bulan',
                'minimal_durasi_bulan',
                'maksimal_durasi_bulan',
                'satuan_batas_pengajuan',
                'satuan_durasi',
                'periode_frekuensi',
                'kelompok_frekuensi',
                'boleh_cuti_sejenis_dalam_bulan',
                'boleh_cuti_berbeda_dalam_bulan'
            ] as $field
        ) {
            $baru[$field] = $data['kebijakan'][$field] ?? null;
        }
        foreach (
            [
                'khusus_pegawai_tetap',
                'boleh_pengajuan_mundur',
                'boleh_pengajuan_terlambat',
                'boleh_mendesak',
                'boleh_bertahap',
                'wajib_serah_terima',
                'wajib_lapor_kembali',
                'wajib_persetujuan_direktur',
                'tembusan_kepegawaian',
                'perlu_verifikasi_manual',
                'perlu_verifikasi_hukum',
                'boleh_cuti_sejenis_dalam_bulan',
                'boleh_cuti_berbeda_dalam_bulan'
            ] as $field
        ) {
            $baru[$field] = (bool) $baru[$field];
        }
        $data['kebijakan'] = array_replace($lama, $baru);
        if (($lama['perlu_verifikasi_hukum'] ?? false) === true) {
            $data['kebijakan']['perlu_verifikasi_hukum'] = true;
        }
        $data['kuota_hari'] = $data['periode_kuota'] === 'tanpa_batas' ? null : $data['kuota_hari'];
        $data['deskripsi'] = $data['deskripsi'] ?? null;
        $data['maksimal_hari_pengajuan'] = $data['maksimal_hari_pengajuan'] ?? null;
        if (!$this->boolean('bisa_akumulasi')) {
            $data['tambahan_akumulasi_hari'] = 0;
            $data['maksimal_tahun_akumulasi'] = 0;
            $data['tahun_awal_siklus'] = null;
        }
        return data_get($data, $key, $default);
    }
}