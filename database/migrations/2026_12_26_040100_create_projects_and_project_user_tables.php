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
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 6)->unique();
            $table->string('name');
            $table->text('objective')->nullable();
            $table->unsignedSmallInteger('team_size');
            $table->unsignedSmallInteger('duration_weeks');
            $table->boolean('external_customer')->default(false);
            $table->boolean('has_signed_contract')->default(false);
            $table->string('criticality', 10)->default('low');
            $table->string('suggested_profile', 12);
            $table->string('profile', 12);
            $table->boolean('profile_overridden')->default(false);
            $table->string('status', 12)->default('draft');
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'profile']);
            $table->index('owner_id');
        });

        Schema::create('project_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('project_role')->nullable()->default('member');
            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_user');
        Schema::dropIfExists('projects');
    }
};
