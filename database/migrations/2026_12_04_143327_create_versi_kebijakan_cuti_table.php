<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('versi_kebijakan_cuti', function (Blueprint $table) {
            $table->id();

            $table->foreignId('jenis_cuti_id')
                ->constrained('jenis_cuti')
                ->restrictOnDelete();

            $table->unsignedInteger('versi');
            $table->json('snapshot');
            $table->dateTime('berlaku_mulai')->nullable();
            $table->dateTime('berlaku_sampai')->nullable();
            $table->enum('status', [
                'draft',
                'aktif',
                'arsip',
            ])->default('draft');

            $table->text('dasar_peraturan')->nullable();
            $table->text('alasan_perubahan')->nullable();

            $table->foreignId('dibuat_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['jenis_cuti_id', 'versi']);
            $table->index(['jenis_cuti_id', 'status']);
        });

        Schema::create('versi_aturan_pembatasan_cuti', function (Blueprint $table) {
            $table->id();

            $table->foreignId('aturan_pembatasan_cuti_id')
                ->constrained('aturan_pembatasan_cuti')
                ->restrictOnDelete();

            $table->unsignedInteger('versi');
            $table->json('snapshot');
            $table->dateTime('berlaku_mulai')->nullable();
            $table->dateTime('berlaku_sampai')->nullable();

            $table->enum('status', [
                'draft',
                'aktif',
                'arsip',
            ])->default('draft');

            $table->text('dasar_peraturan')->nullable();
            $table->text('alasan_perubahan')->nullable();

            $table->foreignId('dibuat_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['aturan_pembatasan_cuti_id', 'versi'],
                'versi_aturan_cuti_unique'
            );

            $table->index(
                ['aturan_pembatasan_cuti_id', 'status'],
                'versi_aturan_cuti_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versi_aturan_pembatasan_cuti');
        Schema::dropIfExists('versi_kebijakan_cuti');
    }
};