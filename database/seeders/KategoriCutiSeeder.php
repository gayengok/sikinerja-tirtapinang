<?php

namespace Database\Seeders;

use App\Models\KategoriCuti;
use App\Models\JenisCuti;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KategoriCutiSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $kategori = [
                'CT' => 'Cuti Tahunan',
                'CI' => 'Cuti Melaksanakan Ibadah',
                'CS' => 'Cuti Sakit',
                'CAP' => 'Cuti Karena Alasan Penting',
                'CB' => 'Cuti Bersalin',
                'CLTP' => 'Cuti di Luar Tanggungan Perusahaan',
            ];
            foreach ($kategori as $kode => $nama) {
                KategoriCuti::firstOrCreate(['kode' => $kode], ['nama' => $nama, 'is_active' => true]);
            }
            foreach (['CT-PDAM' => 'CT', 'CH-PDAM' => 'CI'] as $kode => $kategoriKode) {
                JenisCuti::where('kode', $kode)->whereNull('kategori_cuti_id')->update([
                    'kategori_cuti_id' => KategoriCuti::where('kode', $kategoriKode)->firstOrFail()->id,
                ]);
            }
        });
    }
}
