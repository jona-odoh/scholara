<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            if (! Schema::hasColumn('schools', 'school_group_id')) {
                $table->foreignId('school_group_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('school_groups')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('schools', 'parent_school_id')) {
                $table->foreignId('parent_school_id')
                    ->nullable()
                    ->after('school_group_id')
                    ->constrained('schools')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('schools', 'branch_code')) {
                $table->string('branch_code', 32)->nullable()->after('code');
            }

            if (! Schema::hasColumn('schools', 'is_main_branch')) {
                $table->boolean('is_main_branch')->default(true)->after('branch_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            foreach (['school_group_id', 'parent_school_id'] as $fk) {
                if (Schema::hasColumn('schools', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            foreach (['branch_code', 'is_main_branch'] as $col) {
                if (Schema::hasColumn('schools', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
