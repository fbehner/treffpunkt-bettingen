<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aufbauprojekt (Bereich /projektteam): Organigramm, Phasen, Meilensteine,
 * Aufgaben (Kanban/Gantt) und Dateiablage.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Organigramm: Gremien, Projektleitung, Arbeitspakete, Partner
        Schema::create('project_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('project_units')->nullOnDelete();
            $table->string('kind', 20)->default('arbeitspaket');
            $table->string('code', 20)->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('planned_size')->nullable();
            $table->text('external_people')->nullable();
            $table->string('color', 20)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('project_unit_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['project_unit_id', 'user_id']);
        });

        Schema::create('project_phases', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('number');
            $table->string('name');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable();
            $table->string('name');
            $table->date('due_on')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_done')->default(false);
            $table->timestamps();
        });

        Schema::create('project_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('offen');
            $table->foreignId('project_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_phase_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('starts_on')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['status', 'due_on']);
        });

        Schema::create('project_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('project_folders')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('project_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_folder_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('path');
            $table->string('mime', 150)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->text('description')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_files');
        Schema::dropIfExists('project_folders');
        Schema::dropIfExists('project_tasks');
        Schema::dropIfExists('project_milestones');
        Schema::dropIfExists('project_phases');
        Schema::dropIfExists('project_unit_user');
        Schema::dropIfExists('project_units');
    }
};
