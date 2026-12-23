<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('web_push_deliveries', function (Blueprint $table) {
            $table->foreignId('attendance_id')->nullable()->constrained('absensis')->nullOnDelete();
        });

        Schema::create('web_push_review_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->dateTime('next_due_at');
            $table->dateTime('last_due_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'work_date']);
            $table->index(['closed_at', 'next_due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_push_review_cycles');

        Schema::table('web_push_deliveries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('attendance_id');
        });
    }
};
