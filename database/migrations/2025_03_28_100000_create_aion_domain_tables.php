<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('freelancer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('budget', 18, 2);
            $table->string('status', 32)->default('draft');
            $table->json('blueprint_data')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'status']);
            $table->index('freelancer_id');
        });

        Schema::create('ai_audits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->unsignedInteger('submission_version');
            $table->json('audit_report')->nullable();
            $table->decimal('quality_score', 5, 2)->nullable();
            $table->boolean('is_passed')->default(false);
            $table->timestamps();

            $table->unique(['project_id', 'submission_version']);
        });

        Schema::create('escrows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->unique()->constrained('projects')->cascadeOnDelete();
            $table->string('smart_contract_address', 128)->nullable();
            $table->string('escrow_status', 32)->default('pending');
            $table->string('transaction_hash', 128)->nullable();
            $table->timestamps();

            $table->index('escrow_status');
            $table->index('transaction_hash');
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->unique()->constrained('projects')->cascadeOnDelete();
            $table->json('message_log')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('run_type', 32);
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('model', 64)->nullable();
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('completion_tokens')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'run_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_runs');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('escrows');
        Schema::dropIfExists('ai_audits');
        Schema::dropIfExists('projects');
    }
};
