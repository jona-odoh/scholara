<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('key', 64);
            $table->string('subject', 200)->nullable();
            $table->text('body');
            $table->enum('channel', ['sms', 'whatsapp', 'email'])->default('sms');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'key', 'channel'], 'message_templates_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_templates');
    }
};
