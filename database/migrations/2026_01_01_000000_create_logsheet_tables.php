<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->unique()->nullable();
            $table->string('role')->default('Operator');
            $table->boolean('active')->default(true);
        });

        Schema::create('catalog', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            $table->string('code');
            $table->string('name');
            $table->foreignId('parent_id')->nullable()->constrained('catalog')->restrictOnDelete();
            $table->string('note')->nullable();
            $table->text('checklist')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['kind', 'code']);
        });

        Schema::create('jobs_logsheet', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->foreignId('area_id')->constrained('catalog')->restrictOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->date('due_date');
            $table->string('priority');
            $table->string('status')->default('Ditugaskan');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('job_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs_logsheet')->cascadeOnDelete();
            $table->string('status');
            $table->string('actor');
            $table->timestamp('created_at');
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            $table->string('title');
            $table->foreignId('target_id')->constrained('catalog')->restrictOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('catalog')->restrictOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->date('due_date');
            $table->string('frequency');
            $table->string('status')->default('Terjadwal');
            $table->timestamps();
            $table->unique(['kind', 'target_id', 'template_id', 'due_date'], 'plans_occurrence_unique');
        });

        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('catalog')->restrictOnDelete();
            $table->foreignId('parameter_id')->constrained('catalog')->restrictOnDelete();
            $table->decimal('value', 12, 2);
            $table->timestamp('recorded_at');
            $table->unique(['parameter_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        foreach (['readings', 'plans', 'job_events', 'jobs_logsheet', 'catalog'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'role', 'active']);
        });
    }
};
