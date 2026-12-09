<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->decimal('average', 5, 2)->default(0);
            $table->unsignedInteger('position')->nullable();
            $table->unsignedInteger('total_students')->default(0);
            $table->decimal('attendance_percentage', 5, 2)->default(100);
            $table->text('teacher_remark')->nullable();
            $table->text('principal_remark')->nullable();
            $table->json('psychomotor')->nullable();
            $table->string('pdf_path')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->unique(['school_id', 'student_id', 'term_id', 'class_id'], 'report_cards_unique_row');
            $table->index(['school_id', 'class_id', 'term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_cards');
    }
};
