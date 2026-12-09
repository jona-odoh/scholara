<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quran_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('surah_name');
            $table->unsignedTinyInteger('surah_no');
            $table->unsignedSmallInteger('ayah_from')->default(1);
            $table->unsignedSmallInteger('ayah_to')->default(1);
            $table->enum('status', ['memorizing', 'memorized', 'revision'])->default('memorizing');
            $table->timestamp('memorized_at')->nullable();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'status']);
        });

        Schema::create('islamic_levels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('order')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('islamic_levels');
        Schema::dropIfExists('quran_progress');
    }
};
