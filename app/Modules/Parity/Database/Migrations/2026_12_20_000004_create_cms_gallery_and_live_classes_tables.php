<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('galleries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });

        Schema::create('gallery_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('gallery_id')->constrained('galleries')->cascadeOnDelete();
            $table->string('image_path');
            $table->string('caption')->nullable();
            $table->timestamps();
        });

        Schema::create('frontend_pages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('slug');
            $table->string('title');
            $table->longText('content');
            $table->boolean('is_public')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'slug'], 'frontend_pages_school_slug_unique');
        });

        Schema::create('sliders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('title');
            $table->string('image_path');
            $table->string('link')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('email');
            $table->enum('status', ['active', 'unsubscribed'])->default('active');
            $table->timestamps();

            $table->unique(['school_id', 'email'], 'newsletter_school_email_unique');
        });

        Schema::create('live_classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->enum('platform', ['zoom', 'google_meet'])->default('zoom');
            $table->string('meeting_url');
            $table->string('meeting_id')->nullable();
            $table->string('password')->nullable();
            $table->dateTime('scheduled_at');
            $table->unsignedInteger('duration')->default(45);
            $table->enum('status', ['scheduled', 'live', 'completed', 'cancelled'])->default('scheduled');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_classes');
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('sliders');
        Schema::dropIfExists('frontend_pages');
        Schema::dropIfExists('gallery_images');
        Schema::dropIfExists('galleries');
    }
};
