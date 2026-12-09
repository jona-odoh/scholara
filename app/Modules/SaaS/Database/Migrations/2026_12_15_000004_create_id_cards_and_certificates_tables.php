<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('id_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->enum('user_type', ['student', 'staff'])->default('student');
            $table->unsignedBigInteger('user_id');
            $table->string('card_no')->unique();
            $table->string('qr_data');
            $table->enum('template', ['default'])->default('default');
            $table->timestamp('issued_at');
            $table->timestamp('expires_at');
            $table->enum('status', ['active', 'expired', 'revoked'])->default('active');
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'user_type', 'user_id']);
        });

        Schema::create('certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('type', ['transfer', 'testimonial', 'character', 'merit'])->default('testimonial');
            $table->string('certificate_no')->unique();
            $table->text('content')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at');
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('id_cards');
    }
};
