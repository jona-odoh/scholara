<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('submitted_at')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->unsignedInteger('total_marks')->default(0);
            $table->enum('status', ['in_progress', 'submitted', 'graded', 'timeout'])->default('in_progress');
            $table->json('answers')->nullable();
            $table->integer('time_remaining_seconds')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'quiz_id', 'student_id'], 'quiz_attempts_unique_student');
            $table->index(['school_id', 'quiz_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
