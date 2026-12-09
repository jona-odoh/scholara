<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iep_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('disability_type');
            $table->text('support_needs');
            $table->string('therapist_name')->nullable();
            $table->json('accommodations')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['active', 'completed'])->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'status']);
        });

        Schema::create('iep_goals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('iep_plan_id')->constrained('iep_plans')->cascadeOnDelete();
            $table->string('goal_title');
            $table->unsignedTinyInteger('target_percentage')->default(100);
            $table->unsignedTinyInteger('current_percentage')->default(0);
            $table->enum('status', ['not_started', 'in_progress', 'achieved'])->default('not_started');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'iep_plan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iep_goals');
        Schema::dropIfExists('iep_plans');
    }
};
