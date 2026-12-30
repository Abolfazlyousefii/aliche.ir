<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->foreignId('revision_of_id')->nullable()->constrained('posts')->cascadeOnDelete();
            $table->string('revision_base_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        // Retain role assignments and revision data when rolling application code back.
        // This additive migration deliberately has no destructive rollback.
    }
};
