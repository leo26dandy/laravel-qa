<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite needs the index gone before the column.
        Schema::table('questions', function (Blueprint $table) {
            $table->dropUnique(['slug']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }

    public function down(): void
    {
        // Old values cannot be restored. Unique still allows many NULLs and lets up() run again.
        Schema::table('questions', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique();
        });
    }
};
