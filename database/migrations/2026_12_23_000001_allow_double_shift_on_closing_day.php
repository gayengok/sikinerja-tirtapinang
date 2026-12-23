<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('jadwal_operator_detail', 'shift_ke')) {
            Schema::table('jadwal_operator_detail', function (Blueprint $table) {
                $table->unsignedTinyInteger('shift_ke')->default(1)->after('kode_shift');
            });
        }

        Schema::table('jadwal_operator_detail', function (Blueprint $table) {
            $table->unique(
                ['jadwal_operator_id', 'tanggal', 'shift_ke'],
                'jadwal_operator_detail_shift_unique'
            );
        });

        Schema::table('jadwal_operator_detail', function (Blueprint $table) {
            $table->dropUnique('jadwal_operator_detail_date_unique');
        });
    }

    public function down(): void
    {
        DB::table('jadwal_operator_detail')
            ->where('shift_ke', '>', 1)
            ->delete();

        Schema::table('jadwal_operator_detail', function (Blueprint $table) {
            $table->dropUnique('jadwal_operator_detail_shift_unique');
            $table->dropColumn('shift_ke');
        });

        Schema::table('jadwal_operator_detail', function (Blueprint $table) {
            $table->unique(['jadwal_operator_id', 'tanggal'], 'jadwal_operator_detail_date_unique');
        });
    }
};
