<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            if (! Schema::hasColumn('schools', 'locale')) {
                $table->string('locale', 10)->default('en')->after('academic_structure');
            }
            if (! Schema::hasColumn('schools', 'branding')) {
                $table->json('branding')->nullable()->after('locale');
            }
        });

        Schema::create('saas_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedBigInteger('price_kobo')->default(0);
            $table->enum('billing_cycle', ['monthly', 'termly', 'yearly'])->default('monthly');
            $table->unsignedInteger('duration_days')->default(30);
            $table->unsignedInteger('max_students')->default(100);
            $table->unsignedInteger('max_staff')->default(20);
            $table->unsignedInteger('max_storage_mb')->default(500);
            $table->unsignedInteger('max_branches')->default(1);
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('saas_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('saas_plan_id')->constrained('saas_plans')->cascadeOnDelete();
            $table->enum('status', ['trialing', 'active', 'past_due', 'expired', 'canceled'])->default('trialing');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->boolean('auto_renew')->default(true);
            $table->timestamp('last_payment_at')->nullable();
            $table->timestamp('next_billing_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });

        Schema::create('saas_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('saas_subscription_id')->constrained('saas_subscriptions')->cascadeOnDelete();
            $table->string('invoice_no')->unique();
            $table->unsignedBigInteger('amount_kobo');
            $table->enum('status', ['pending', 'paid', 'failed', 'overdue'])->default('pending');
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->enum('payment_method', ['paystack', 'flutterwave', 'bank_transfer'])->default('bank_transfer');
            $table->string('payment_reference')->nullable();
            $table->string('receipt_path')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });

        Schema::create('saas_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('saas_invoice_id')->constrained('saas_invoices')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_kobo');
            $table->string('provider', 32);
            $table->string('reference')->unique();
            $table->string('status', 32)->default('paid');
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });

        Schema::create('saas_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('event');
            $table->text('message');
            $table->json('context')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_logs');
        Schema::dropIfExists('saas_payments');
        Schema::dropIfExists('saas_invoices');
        Schema::dropIfExists('saas_subscriptions');
        Schema::dropIfExists('saas_plans');

        Schema::table('schools', function (Blueprint $table): void {
            foreach (['locale', 'branding'] as $col) {
                if (Schema::hasColumn('schools', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
