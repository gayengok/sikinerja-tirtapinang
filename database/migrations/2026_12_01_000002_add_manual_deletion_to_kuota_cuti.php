<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('kuota_cuti', function (Blueprint $table) {
            $table->timestamp('dihapus_manual_pada')->nullable();
            $table->text('alasan_hapus_manual')->nullable();
            $table->unsignedBigInteger('dihapus_manual_oleh')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kuota_cuti', function (Blueprint $table) {
            $table->dropColumn(['dihapus_manual_pada', 'alasan_hapus_manual', 'dihapus_manual_oleh']);
        });
    }
};
