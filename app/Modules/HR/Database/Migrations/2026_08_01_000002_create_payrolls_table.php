<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('month', 7); // YYYY-MM
            $table->unsignedBigInteger('basic_salary_kobo');
            $table->unsignedBigInteger('allowances_kobo')->default(0);
            $table->json('allowances_breakdown')->nullable();
            $table->unsignedBigInteger('deductions_kobo')->default(0);
            $table->json('deductions_breakdown')->nullable();
            $table->unsignedBigInteger('gross_kobo');
            $table->unsignedBigInteger('net_kobo');
            $table->enum('status', ['draft', 'approved', 'paid', 'cancelled'])->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->string('payslip_pdf_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'user_id', 'month']);
            $table->index(['school_id', 'month', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
