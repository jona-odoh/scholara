<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_postings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('department', 64);
            $table->text('description');
            $table->text('requirements');
            $table->string('salary_range', 120)->nullable();
            $table->date('deadline');
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'status', 'deadline']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_postings');
    }
};
