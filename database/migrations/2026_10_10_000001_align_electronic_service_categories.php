<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('electronic_services')) {
            return;
        }

        if (DB::table('electronic_services')->whereNotNull('category_id')->whereNotExists(function ($query) {
            $query->selectRaw('1')->from('categories')->whereColumn('categories.id', 'electronic_services.category_id');
        })->exists()) {
            throw new RuntimeException('Electronic service category IDs must be reconciled before aligning their foreign key.');
        }

        foreach (Schema::getForeignKeys('electronic_services') as $foreign) {
            if ($foreign['columns'] !== ['category_id']) {
                continue;
            }
            if ($foreign['foreign_table'] === 'categories') {
                return;
            }
            $key = DB::getDriverName() === 'sqlite' ? ['category_id'] : $foreign['name'];
            Schema::table('electronic_services', fn (Blueprint $table) => $table->dropForeign($key));
        }

        Schema::table('electronic_services', fn (Blueprint $table) => $table
            ->foreign('category_id', 'electronic_services_category_id_foreign')
            ->references('id')->on('categories')->nullOnDelete());
    }

    public function down(): void
    {
        $key = DB::getDriverName() === 'sqlite' ? ['category_id'] : 'electronic_services_category_id_foreign';
        Schema::table('electronic_services', fn (Blueprint $table) => $table->dropForeign($key));
        // Do not restore the legacy reference to post_categories: current IDs belong to categories.
    }
};
