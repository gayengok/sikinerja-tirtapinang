<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawais', function (Blueprint $table) {
            $table->string('jenis_pegawai', 20)->default('pegawai')->after('status_kepegawaian');
            $table->unsignedTinyInteger('shift_operator')->nullable()->after('jenis_pegawai');
        });

        DB::table('pegawais')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('absensis')
                    ->whereColumn('absensis.pegawai_id', 'pegawais.id')
                    ->whereIn('absensis.status', ['shift_1', 'shift_2', 'shift_3']);
            })
            ->update(['jenis_pegawai' => 'operator']);

        DB::table('pegawais')
            ->where('jenis_pegawai', 'operator')
            ->update([
                'shift_operator' => DB::raw("(SELECT CASE absensis.status WHEN 'shift_1' THEN 1 WHEN 'shift_2' THEN 2 WHEN 'shift_3' THEN 3 END FROM absensis WHERE absensis.pegawai_id = pegawais.id AND absensis.status IN ('shift_1', 'shift_2', 'shift_3') ORDER BY absensis.tanggal DESC, absensis.id DESC LIMIT 1)"),
            ]);
    }

    public function down(): void
    {
        Schema::table('pegawais', function (Blueprint $table) {
            $table->dropColumn(['jenis_pegawai', 'shift_operator']);
        });
    }
};
