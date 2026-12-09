<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('reference_code', 32)->nullable();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->enum('gender', ['male', 'female', 'other']);
            $table->date('dob');
            $table->string('class_applying_for', 64);
            $table->string('term', 64)->nullable();
            $table->string('guardian_name', 150);
            $table->string('guardian_phone', 32);
            $table->string('guardian_email', 150);
            $table->enum('guardian_relationship', ['father', 'mother', 'guardian', 'other'])->default('guardian');
            $table->string('previous_school')->nullable();
            $table->text('address');
            $table->enum('status', [
                'pending',
                'invited_for_test',
                'offered',
                'accepted',
                'enrolled',
                'rejected',
            ])->default('pending');
            $table->decimal('entrance_score', 5, 2)->nullable();
            $table->text('interview_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->json('documents')->nullable();
            $table->timestamp('applied_at')->useCurrent();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'reference_code']);
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'class_applying_for']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
