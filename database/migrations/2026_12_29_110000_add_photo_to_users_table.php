<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Standalone accounts (e.g. Master) have no employee row.
        if (! Schema::hasColumn('users', 'foto')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('foto')->nullable());
        }
    }

    public function down(): void
    {
        // Preserve photo references during rollback, including pre-existing hosting columns.
    }
};
