<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('hostel_room_id')->constrained('hostel_rooms')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->string('bed_no')->nullable();
            $table->dateTime('allocated_at');
            $table->dateTime('vacated_at')->nullable();
            $table->enum('status', ['active', 'vacated'])->default('active');
            $table->timestamps();

            $table->unique(['school_id', 'student_id', 'term_id'], 'hostel_allocations_student_term_unique');
            $table->index(['school_id', 'hostel_room_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostel_allocations');
    }
};
