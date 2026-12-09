<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timetables', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->enum('day_of_week', ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']);
            $table->unsignedTinyInteger('period');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('room', 64)->nullable();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'class_id', 'term_id', 'day_of_week', 'period'], 'timetables_class_slot_unique');
            $table->unique(['school_id', 'teacher_id', 'term_id', 'day_of_week', 'period'], 'timetables_teacher_slot_unique');
            $table->index(['school_id', 'term_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetables');
    }
};
