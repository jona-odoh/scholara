<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('montessori_observations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('area', ['practical_life', 'sensorial', 'language', 'mathematics', 'cultural']);
            $table->string('activity');
            $table->enum('level', ['introduced', 'developing', 'mastered'])->default('introduced');
            $table->date('observation_date');
            $table->text('notes')->nullable();
            $table->foreignId('guide_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'area']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('montessori_observations');
    }
};
