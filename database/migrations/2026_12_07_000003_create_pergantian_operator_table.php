<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pergantian_operator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_operator_id')
                ->constrained('jadwal_operator')
                ->cascadeOnDelete();
            $table->foreignId('operator_asli_id')->constrained('pegawais')->restrictOnDelete();
            $table->foreignId('operator_pengganti_id')->constrained('pegawais')->restrictOnDelete();
            $table->foreignId('dicatat_oleh')->constrained('pegawais')->restrictOnDelete();
            $table->date('tanggal');
            $table->string('shift_digantikan', 3);
            $table->text('alasan');
            $table->timestamps();

            $table->unique(
                ['jadwal_operator_id', 'operator_asli_id', 'tanggal', 'shift_digantikan'],
                'pergantian_operator_shift_unique'
            );
            $table->index(['operator_pengganti_id', 'tanggal'], 'pergantian_operator_replacement_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pergantian_operator');
    }
};
