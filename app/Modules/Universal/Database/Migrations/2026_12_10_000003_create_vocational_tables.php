<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skill_modules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('title');
            $table->string('trade');
            $table->unsignedSmallInteger('duration_weeks')->default(12);
            $table->enum('level', ['beginner', 'intermediate', 'advanced'])->default('beginner');
            $table->timestamps();

            $table->index(['school_id', 'trade']);
        });

        Schema::create('skill_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('skill_module_id')->constrained('skill_modules')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('theory_score', 5, 2)->nullable();
            $table->decimal('practical_score', 5, 2)->nullable();
            $table->decimal('total', 5, 2)->default(0);
            $table->enum('competency', ['competent', 'not_yet_competent', 'not_assessed'])->default('not_assessed');
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'competency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_assessments');
        Schema::dropIfExists('skill_modules');
    }
};
