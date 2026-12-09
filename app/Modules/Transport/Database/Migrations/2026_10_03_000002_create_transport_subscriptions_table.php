<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('bus_route_id')->constrained('bus_routes')->cascadeOnDelete();
            $table->string('pickup_point');
            $table->unsignedBigInteger('fee_kobo');
            $table->foreignId('term_id')->constrained('terms')->cascadeOnDelete();
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->timestamps();

            $table->unique(['school_id', 'student_id', 'term_id'], 'transport_subscriptions_student_term_unique');
            $table->index(['school_id', 'bus_route_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_subscriptions');
    }
};
