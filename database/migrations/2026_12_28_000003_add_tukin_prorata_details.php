<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hasil_penilaians', function (Blueprint $table) {
            $table->unsignedSmallInteger('jumlah_laporan_disetujui')->default(0);
            $table->unsignedSmallInteger('hari_kerja_payroll')->default(0);
            $table->decimal('persentase_prorata_tukin', 5, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('hasil_penilaians', function (Blueprint $table) {
            $table->dropColumn([
                'jumlah_laporan_disetujui',
                'hari_kerja_payroll',
                'persentase_prorata_tukin',
            ]);
        });
    }
};
