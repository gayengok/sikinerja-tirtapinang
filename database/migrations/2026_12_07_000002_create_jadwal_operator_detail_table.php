<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_operator_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_operator_id')
                ->constrained('jadwal_operator')
                ->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('kode_shift', 3);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['jadwal_operator_id', 'tanggal'], 'jadwal_operator_detail_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_operator_detail');
    }
};
