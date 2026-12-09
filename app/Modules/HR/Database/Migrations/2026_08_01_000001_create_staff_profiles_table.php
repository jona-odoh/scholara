<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('staff_no', 32);
            $table->enum('department', ['Academic', 'Admin', 'Non-Academic'])->default('Academic');
            $table->string('position', 64);
            $table->string('qualification', 64)->nullable();
            $table->enum('employment_type', ['full_time', 'part_time', 'contract'])->default('full_time');
            $table->date('date_joined');
            $table->unsignedBigInteger('basic_salary_kobo')->default(0);
            $table->string('bank_name', 120)->nullable();
            $table->string('account_number', 32)->nullable();
            $table->string('account_name', 150)->nullable();
            $table->string('pension_pfa', 120)->nullable();
            $table->string('tax_id', 64)->nullable();
            $table->json('documents')->nullable();
            $table->enum('status', ['active', 'on_leave', 'suspended', 'terminated'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'staff_no']);
            $table->index(['school_id', 'department', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_profiles');
    }
};
