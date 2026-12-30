<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            // Keep the original enum values in their original order, then append new types.
            // Freeze this list in the migration; future model changes must not rewrite history.
            $table->enum('type', [
                'news', 'article', 'announcement', 'video',
                'interview', 'report', 'statement', 'note', 'photo_report',
            ])->default('news')->change();
        });
    }

    public function down(): void
    {
        // Removing enum values could truncate saved notes/reports. Reverting application
        // code is safe with this expanded column; schema reversals require a forward migration.
        throw new RuntimeException('Use a reviewed forward migration to narrow posts.type without data loss.');
    }
};
