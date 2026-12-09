<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('university_courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('title');
            $table->unsignedTinyInteger('credit_units')->default(3);
            $table->enum('semester', ['first', 'second'])->default('first');
            $table->unsignedSmallInteger('level')->default(100);
            $table->string('department');
            $table->foreignId('lecturer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'code'], 'university_courses_school_code_unique');
        });

        Schema::create('university_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('university_course_id')->constrained('university_courses')->cascadeOnDelete();
            $table->enum('semester', ['first', 'second'])->default('first');
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->decimal('coursework_score', 5, 2)->nullable();
            $table->decimal('exam_score', 5, 2)->nullable();
            $table->decimal('total_score', 5, 2)->nullable();
            $table->string('grade', 4)->nullable();
            $table->decimal('grade_point', 3, 2)->nullable();
            $table->enum('status', ['enrolled', 'completed', 'dropped'])->default('enrolled');
            $table->timestamps();

            $table->unique(
                ['school_id', 'student_id', 'university_course_id', 'semester'],
                'university_enrollments_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('university_enrollments');
        Schema::dropIfExists('university_courses');
    }
};
