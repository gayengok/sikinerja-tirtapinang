<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_operator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('atasan_id')->constrained('pegawais')->restrictOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawais')->restrictOnDelete();
            $table->string('lokasi_ipa', 20);
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->string('status', 20)->default('draft');
            $table->decimal('jam_lembur', 6, 2)->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['atasan_id', 'pegawai_id', 'lokasi_ipa', 'tahun', 'bulan'],
                'jadwal_operator_monthly_unique'
            );
            $table->index(['lokasi_ipa', 'tahun', 'bulan', 'status'], 'jadwal_operator_period_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_operator');
    }
};
