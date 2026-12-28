<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            // Absolute Unix seconds, so a checkout after midnight retains its actual date.
            $table->unsignedBigInteger('lembur_dibuka_timestamp')->nullable();
            $table->unsignedBigInteger('lembur_mulai_timestamp')->nullable();
            $table->unsignedBigInteger('lembur_batas_timestamp')->nullable();
            $table->unsignedBigInteger('lembur_selesai_timestamp')->nullable();
            $table->unsignedBigInteger('lembur_diaktifkan_oleh')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropColumn([
                'lembur_dibuka_timestamp', 'lembur_mulai_timestamp', 'lembur_batas_timestamp',
                'lembur_selesai_timestamp', 'lembur_diaktifkan_oleh',
            ]);
        });
    }
};
