<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('payment_id')->unique()->constrained('payments')->cascadeOnDelete();
            $table->string('receipt_no', 64)->unique();
            $table->string('pdf_path');
            $table->timestamps();

            $table->index(['school_id', 'receipt_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
