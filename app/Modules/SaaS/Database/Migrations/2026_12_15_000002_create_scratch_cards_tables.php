<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scratch_card_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('batch_no')->unique();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('value_kobo');
            $table->unsignedBigInteger('total_value_kobo');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'batch_no']);
        });

        Schema::create('scratch_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('batch_no');
            $table->string('pin_code', 32)->unique();
            $table->string('serial_no', 64)->unique();
            $table->unsignedBigInteger('value_kobo');
            $table->enum('status', ['unused', 'active', 'depleted'])->default('unused');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('used_by_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'batch_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scratch_cards');
        Schema::dropIfExists('scratch_card_batches');
    }
};
