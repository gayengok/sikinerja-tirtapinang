<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_kpis', function (Blueprint $table) {
            $table->decimal('batas_capaian', 6, 2)->default(110)->after('bobot');
        });

        Schema::table('hasil_penilaians', function (Blueprint $table) {
            $table->decimal('tunjangan_kpi', 15, 2)->nullable()->after('total_potongan_presensi');
            $table->decimal('tunjangan_disiplin', 15, 2)->nullable()->after('tunjangan_kpi');
            $table->decimal('potongan_disiplin_nominal', 15, 2)->nullable()->after('tunjangan_disiplin');
            $table->decimal('persentase_kpi_digunakan', 5, 2)->nullable()->after('potongan_disiplin_nominal');
            $table->decimal('persentase_disiplin_digunakan', 5, 2)->nullable()->after('persentase_kpi_digunakan');
            $table->decimal('skor_kpi_maksimum', 8, 2)->nullable()->after('persentase_disiplin_digunakan');
            $table->decimal('base_tukin_digunakan', 15, 2)->nullable()->after('skor_kpi_maksimum');
        });

        Schema::table('penilaian_kpis', function (Blueprint $table) {
            $table->decimal('bobot_digunakan', 5, 2)->nullable()->after('persen_capaian');
            $table->decimal('batas_capaian_digunakan', 6, 2)->nullable()->after('bobot_digunakan');
        });

        DB::table('master_jenis_potongans')->where('nama_potongan', 'Terlambat Ringan')->update([
            'menit_min' => 1,
            'menit_max' => 5,
            'persen_potongan' => 0.5,
            'keterangan' => 'Terlambat 1 sampai 5 menit setelah toleransi jam masuk.',
            'updated_at' => now(),
        ]);
        DB::table('master_jenis_potongans')->where('nama_potongan', 'Terlambat Sedang')->update([
            'menit_min' => 6,
            'menit_max' => 10,
            'persen_potongan' => 1,
            'keterangan' => 'Terlambat 6 sampai 10 menit setelah toleransi jam masuk.',
            'updated_at' => now(),
        ]);
        DB::table('master_jenis_potongans')->where('nama_potongan', 'Terlambat Berat')->update([
            'menit_min' => 11,
            'menit_max' => null,
            'persen_potongan' => 1,
            'keterangan' => 'Terlambat lebih dari 10 menit setelah toleransi jam masuk.',
            'updated_at' => now(),
        ]);
        DB::table('master_jenis_potongans')->where('nama_potongan', 'Tidak Absen')->update([
            'persen_potongan' => 2,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tinjauan_absensi_harians');
        Schema::dropIfExists('koreksi_disiplin_harians');
        Schema::dropIfExists('pengaturan_kinerjas');

        Schema::table('hasil_penilaians', function (Blueprint $table) {
            $table->dropColumn([
                'tunjangan_kpi',
                'tunjangan_disiplin',
                'potongan_disiplin_nominal',
                'persentase_kpi_digunakan',
                'persentase_disiplin_digunakan',
                'skor_kpi_maksimum',
                'base_tukin_digunakan',
            ]);
        });

        Schema::table('penilaian_kpis', function (Blueprint $table) {
            $table->dropColumn(['bobot_digunakan', 'batas_capaian_digunakan']);
        });

        Schema::table('master_kpis', function (Blueprint $table) {
            $table->dropColumn('batas_capaian');
        });
    }
};
