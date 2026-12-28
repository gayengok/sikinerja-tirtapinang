<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('tinjauan_absensi_harians');
        Schema::dropIfExists('koreksi_disiplin_harians');
        Schema::dropIfExists('pengaturan_kinerjas');
    }

    public function down(): void
    {
        // Fitur koreksi manual dan pengaturan kinerja tidak dikembalikan.
    }
};
