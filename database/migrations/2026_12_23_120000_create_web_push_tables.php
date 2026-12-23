<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('web_push_enabled')->default(true);
        });

        Schema::create('web_push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('endpoint_hash', 64)->unique();
            $table->char('device_hash', 64)->index();
            $table->text('endpoint');
            $table->text('public_key');
            $table->text('auth_token');
            $table->timestamps();
        });

        Schema::create('web_push_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('web_push_subscriptions')->cascadeOnDelete();
            $table->char('event_key', 64);
            $table->string('kind', 24);
            $table->date('work_date')->nullable();
            $table->string('title');
            $table->text('body');
            $table->string('url', 512);
            $table->dateTime('available_at');
            $table->dateTime('expires_at');
            $table->string('status', 16)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();
            $table->unique(['subscription_id', 'event_key']);
            $table->index(['status', 'available_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_push_deliveries');
        Schema::dropIfExists('web_push_subscriptions');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('web_push_enabled'));
    }
};
