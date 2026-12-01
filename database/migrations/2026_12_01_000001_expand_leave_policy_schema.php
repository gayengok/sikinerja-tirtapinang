<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_cuti', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('pegawais', function (Blueprint $table) {
            $table->string('status_kepegawaian', 30)->nullable();
        });
        Schema::table('jenis_cuti', function (Blueprint $table) {
            $table->foreignId('kategori_cuti_id')->nullable()->constrained('kategori_cuti')->restrictOnDelete();
            $table->json('kebijakan')->nullable();
            $table->string('dasar_peraturan', 150)->nullable();
        });
        Schema::create('aturan_pembatasan_cuti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_cuti_pemicu_id')->constrained('jenis_cuti')->restrictOnDelete();
            $table->foreignId('jenis_cuti_target_id')->constrained('jenis_cuti')->restrictOnDelete();
            $table->string('periode', 30);
            $table->string('tindakan', 30);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['jenis_cuti_pemicu_id', 'jenis_cuti_target_id', 'periode', 'tindakan'], 'aturan_cuti_unique');
        });
        Schema::create('riwayat_cuti_pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawais')->restrictOnDelete();
            $table->foreignId('jenis_cuti_id')->constrained('jenis_cuti')->restrictOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('nomor_dokumen', 150)->nullable();
            $table->text('keterangan');
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['pegawai_id', 'jenis_cuti_id', 'tanggal_mulai'], 'riwayat_cuti_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_cuti_pegawai');
        Schema::dropIfExists('aturan_pembatasan_cuti');
        Schema::table('jenis_cuti', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kategori_cuti_id');
            $table->dropColumn(['kebijakan', 'dasar_peraturan']);
        });
        Schema::table('pegawais', function (Blueprint $table) {
            $table->dropColumn('status_kepegawaian');
        });
        Schema::dropIfExists('kategori_cuti');
    }
};
