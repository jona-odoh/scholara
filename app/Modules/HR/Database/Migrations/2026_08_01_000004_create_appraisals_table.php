<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appraisals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('period', 64);
            $table->unsignedTinyInteger('punctuality_score');
            $table->unsignedTinyInteger('syllabus_coverage_score');
            $table->unsignedTinyInteger('student_pass_rate_score');
            $table->unsignedTinyInteger('discipline_score');
            $table->decimal('overall_score', 3, 2);
            $table->text('comments')->nullable();
            $table->enum('status', ['draft', 'submitted', 'approved'])->default('draft');
            $table->timestamps();

            $table->index(['school_id', 'user_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appraisals');
    }
};
