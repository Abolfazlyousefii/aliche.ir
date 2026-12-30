<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('union_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('union_id')->index();
            $table->unsignedBigInteger('submitted_by')->index();
            $table->string('target_type', 20);
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->json('payload');
            $table->json('files');
            $table->string('baseline', 64)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Requests are an audit trail. Rollback must not silently delete them.
        throw new RuntimeException('Preserve union_change_requests; disable the feature in code instead.');
    }
};
