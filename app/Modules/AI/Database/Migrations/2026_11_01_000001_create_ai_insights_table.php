<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_insights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->enum('type', [
                'at_risk_student',
                'fee_default_risk',
                'attendance_drop',
                'performance_alert',
                'intervention_suggestion',
            ]);
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->string('title');
            $table->text('description');
            $table->decimal('confidence_score', 3, 2)->default(0.75);
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->json('data')->nullable();
            $table->boolean('is_read')->default(false);
            $table->boolean('is_actioned')->default(false);
            $table->text('action_taken')->nullable();
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->index(['school_id', 'type', 'severity']);
            $table->index(['school_id', 'related_type', 'related_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_insights');
    }
};
