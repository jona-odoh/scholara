<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('visitor_name');
            $table->string('phone', 32);
            $table->string('purpose');
            $table->string('whom_to_see');
            $table->dateTime('check_in');
            $table->dateTime('check_out')->nullable();
            $table->string('entry_pass_no', 32);
            $table->enum('status', ['checked_in', 'checked_out'])->default('checked_in');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });

        Schema::create('phone_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('caller_name');
            $table->string('phone', 32);
            $table->enum('type', ['incoming', 'outgoing'])->default('incoming');
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('logged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('postal_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->enum('type', ['dispatch', 'receive'])->default('receive');
            $table->string('sender_receiver');
            $table->string('subject');
            $table->string('tracking_no')->nullable();
            $table->date('date');
            $table->string('status', 32)->default('logged');
            $table->timestamps();
        });

        Schema::create('complaints', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('complainant_name');
            $table->enum('complainant_type', ['parent', 'student', 'staff', 'visitor'])->default('parent');
            $table->string('subject');
            $table->text('description');
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('postal_logs');
        Schema::dropIfExists('phone_logs');
        Schema::dropIfExists('visitors');
    }
};
