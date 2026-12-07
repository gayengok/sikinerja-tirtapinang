<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_jadwal_operator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_operator_id')
                ->constrained('jadwal_operator')
                ->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('pegawais')->restrictOnDelete();
            $table->string('aksi', 40);
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->timestamps();

            $table->index(['jadwal_operator_id', 'created_at'], 'riwayat_jadwal_operator_history_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_jadwal_operator');
    }
};
