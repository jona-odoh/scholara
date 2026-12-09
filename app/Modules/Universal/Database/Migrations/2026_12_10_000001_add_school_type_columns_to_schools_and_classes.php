<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            if (! Schema::hasColumn('schools', 'school_type')) {
                $table->enum('school_type', [
                    'nursery',
                    'primary',
                    'secondary',
                    'university',
                    'vocational',
                    'islamic',
                    'montessori',
                    'special_needs',
                    'mixed',
                ])->default('secondary')->after('is_main_branch');
            }

            if (! Schema::hasColumn('schools', 'grading_config')) {
                $table->json('grading_config')->nullable()->after('school_type');
            }

            if (! Schema::hasColumn('schools', 'academic_structure')) {
                $table->json('academic_structure')->nullable()->after('grading_config');
            }
        });

        Schema::table('classes', function (Blueprint $table): void {
            if (! Schema::hasColumn('classes', 'class_type')) {
                $table->enum('class_type', [
                    'nursery',
                    'primary',
                    'secondary',
                    'university',
                    'vocational',
                    'islamic',
                    'montessori',
                    'special_needs',
                ])->nullable()->after('arm');
            }
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table): void {
            if (Schema::hasColumn('classes', 'class_type')) {
                $table->dropColumn('class_type');
            }
        });

        Schema::table('schools', function (Blueprint $table): void {
            foreach (['school_type', 'grading_config', 'academic_structure'] as $col) {
                if (Schema::hasColumn('schools', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
