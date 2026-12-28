<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_hari_liburs', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('jenis', 30);
            $table->string('keterangan', 200);
            $table->string('sumber', 255);
            $table->string('tautan_sumber', 2048)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Data libur nasional, daerah dan cuti bersama dimasukkan manual oleh admin.
    }

    public function down(): void
    {
        Schema::dropIfExists('master_hari_liburs');
    }
};
