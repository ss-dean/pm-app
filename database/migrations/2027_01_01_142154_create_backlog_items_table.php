<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('backlog_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('epic_id')->nullable()->constrained('backlog_items')->nullOnDelete();
            $table->string('key', 20)->unique();
            $table->string('type', 16);
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('acceptance_criteria')->nullable();
            $table->unsignedSmallInteger('story_points')->nullable();
            $table->string('priority', 12)->default('medium');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('todo');
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('column_entered_at')->useCurrent();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->unsignedInteger('reopened_count')->default(0);
            $table->string('blocked_reason')->nullable();
            $table->foreignId('blocked_owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('blocked_since')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'position']);
            $table->index(['project_id', 'status', 'position']);
            $table->index(['project_id', 'epic_id']);
            $table->index(['project_id', 'type']);
            $table->index('assignee_id');
            $table->index('blocked_owner_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backlog_items');
    }
};
