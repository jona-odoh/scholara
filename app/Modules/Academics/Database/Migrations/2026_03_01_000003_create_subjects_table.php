<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('code', 32);
            $table->enum('department', ['Science', 'Arts', 'Commercial', 'General'])->default('General');
            $table->boolean('is_core')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'code']);
            $table->index(['school_id', 'department']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
