<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_discounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('type', ['staff_child', 'sibling', 'merit', 'scholarship', 'other'])->default('other');
            $table->unsignedTinyInteger('percentage')->nullable();
            $table->unsignedBigInteger('amount_kobo')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
        });

        Schema::create('expense_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('income_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('category');
            $table->unsignedBigInteger('amount_kobo');
            $table->string('description');
            $table->date('income_date');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('disciplinary_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('incident_date');
            $table->enum('type', ['late', 'misconduct', 'fighting', 'truancy', 'dress_code', 'other'])->default('misconduct');
            $table->text('description');
            $table->text('action_taken')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_id']);
        });

        Schema::create('extracurriculars', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->default('Club');
            $table->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('student_extracurricular', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('extracurricular_id')->constrained('extracurriculars')->cascadeOnDelete();
            $table->string('role')->default('Member');
            $table->timestamps();

            $table->unique(['student_id', 'extracurricular_id'], 'student_extracurricular_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_extracurricular');
        Schema::dropIfExists('extracurriculars');
        Schema::dropIfExists('disciplinary_records');
        Schema::dropIfExists('income_records');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('fee_discounts');
    }
};
