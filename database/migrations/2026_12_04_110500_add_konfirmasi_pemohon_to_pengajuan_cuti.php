<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::table('pengajuan_cuti', function (Blueprint $table) {
                $table->enum('status', [
                    'draft', 'pending_atasan', 'pending_kepala_bagian', 'pending_direktur',
                    'approved', 'partially_approved', 'rejected', 'cancelled',
                    'pending_konfirmasi_pemohon', 'pending_penerbitan_sk',
                ])->default('draft')->change();
            });
        } else {
            DB::statement("ALTER TABLE pengajuan_cuti MODIFY COLUMN status ENUM('draft','pending_atasan','pending_kepala_bagian','pending_direktur','approved','partially_approved','rejected','cancelled','pending_konfirmasi_pemohon','pending_penerbitan_sk') NOT NULL DEFAULT 'draft'");
        }
        Schema::table('pengajuan_cuti', function (Blueprint $table) {
            $table->timestamp('dikonfirmasi_pada')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('pengajuan_cuti')->whereIn('status', ['pending_konfirmasi_pemohon', 'pending_penerbitan_sk'])->exists() || DB::table('pengajuan_cuti')->whereNotNull('dikonfirmasi_pada')->exists()) {
            throw new \LogicException('Rollback ditolak karena terdapat riwayat alur konfirmasi pemohon.');
        }
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::table('pengajuan_cuti', function (Blueprint $table) {
                $table->enum('status', [
                    'draft', 'pending_atasan', 'pending_kepala_bagian', 'pending_direktur',
                    'approved', 'partially_approved', 'rejected', 'cancelled',
                ])->default('draft')->change();
            });
        } else {
            DB::statement("ALTER TABLE pengajuan_cuti MODIFY COLUMN status ENUM('draft','pending_atasan','pending_kepala_bagian','pending_direktur','approved','partially_approved','rejected','cancelled') NOT NULL DEFAULT 'draft'");
        }
        Schema::table('pengajuan_cuti', function (Blueprint $table) {
            $table->dropColumn('dikonfirmasi_pada');
        });
    }
};
