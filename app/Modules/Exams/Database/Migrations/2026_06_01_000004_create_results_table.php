<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->decimal('ca1', 5, 2)->nullable();
            $table->decimal('ca2', 5, 2)->nullable();
            $table->decimal('exam', 5, 2)->nullable();
            $table->decimal('practical', 5, 2)->nullable();
            $table->decimal('total', 5, 2)->default(0);
            $table->decimal('average', 5, 2)->nullable();
            $table->string('grade', 4)->default('F');
            $table->unsignedInteger('position')->nullable();
            $table->text('remark')->nullable();
            $table->boolean('is_published')->default(false);
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'student_id', 'term_id', 'class_id', 'subject_id'], 'results_unique_row');
            $table->index(['school_id', 'class_id', 'term_id', 'is_published'], 'results_class_term_pub_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('results');
    }
};
