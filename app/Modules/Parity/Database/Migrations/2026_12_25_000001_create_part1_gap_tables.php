<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Domain 2: Academic (subject_type, syllabi, study_materials, student_promotions)
        Schema::table('subjects', function (Blueprint $table): void {
            if (! Schema::hasColumn('subjects', 'subject_type')) {
                $table->enum('subject_type', ['core', 'elective', 'theory', 'practical'])->default('core')->after('is_core');
            }
        });

        Schema::create('syllabi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('study_materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('student_promotions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('from_academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('to_academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('from_class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('to_class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('promoted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Domain 3: Student & Guardian (roll_no, medical_history, student_category, guardian_feedbacks)
        Schema::table('students', function (Blueprint $table): void {
            if (! Schema::hasColumn('students', 'roll_no')) {
                $table->string('roll_no', 32)->nullable()->after('admission_no');
            }
            if (! Schema::hasColumn('students', 'medical_history')) {
                $table->text('medical_history')->nullable()->after('medical_notes');
            }
            if (! Schema::hasColumn('students', 'student_category')) {
                $table->enum('student_category', ['day', 'boarding', 'scholarship'])->default('day')->after('status');
            }
        });

        Schema::create('guardian_feedbacks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject');
            $table->text('message');
            $table->text('admin_reply')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('replied_at')->nullable();
            $table->enum('status', ['open', 'replied', 'closed'])->default('open');
            $table->timestamps();
        });

        // Domain 5: Configurable Grading Scales
        Schema::create('grading_scales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('grade', 8);
            $table->decimal('min_score', 5, 2);
            $table->decimal('max_score', 5, 2);
            $table->decimal('grade_point', 3, 2)->default(0);
            $table->string('remark')->nullable();
            $table->timestamps();
        });

        // Domain 10 & 13: id_cards.emergency_contact, complaints.ticket_no
        Schema::table('id_cards', function (Blueprint $table): void {
            if (! Schema::hasColumn('id_cards', 'emergency_contact')) {
                $table->string('emergency_contact', 64)->nullable()->after('qr_data');
            }
        });

        Schema::table('complaints', function (Blueprint $table): void {
            if (! Schema::hasColumn('complaints', 'ticket_no')) {
                $table->string('ticket_no', 32)->nullable()->after('school_id');
            }
        });

        // Domain 15: Events Calendar
        Schema::create('school_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('location')->nullable();
            $table->enum('audience', ['all', 'teachers', 'parents', 'students'])->default('all');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Domain 18: Activity / Audit Logs
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 64);
            $table->string('module', 64);
            $table->text('description');
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['school_id', 'module', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('school_events');
        Schema::dropIfExists('grading_scales');
        Schema::dropIfExists('guardian_feedbacks');
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('study_materials');
        Schema::dropIfExists('syllabi');
    }
};
