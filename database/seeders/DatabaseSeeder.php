<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            DivisiSeeder::class,
            JabatanSeeder::class,
            PegawaiSeeder::class,
            KepalaBagianSeeder::class,
            DirekturSeeder::class,
            PeriodePenilaianSeeder::class,
            MasterKpiSeeder::class,
            MasterKompetensiSeeder::class,
            TemplateLaporanSeeder::class,
            JamKerjaSeeder::class,
            JenisPotonganSeeder::class,
            JadwalOperatorSeeder::class,
        ]);

        Pegawai::where('status', 'aktif')
            ->update(['status_kepegawaian' => 'tetap']);

        $this->call(JenisCutiSeeder::class);
    }
}