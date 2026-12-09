<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->string('class_name_backup', 64)->nullable()->after('dob');
            $table->foreignId('class_id_new')
                ->nullable()
                ->after('class_name_backup')
                ->constrained('classes')
                ->nullOnDelete();
        });

        // Preserve existing string class_id values into class_name_backup and map matching classes
        $students = DB::table('students')->select(['id', 'school_id', 'class_id', 'arm'])->get();

        foreach ($students as $student) {
            if ($student->class_id === null || $student->class_id === '') {
                continue;
            }

            $matchedClassId = null;

            if (is_numeric($student->class_id)) {
                $exists = DB::table('classes')
                    ->where('id', (int) $student->class_id)
                    ->where('school_id', $student->school_id)
                    ->exists();
                if ($exists) {
                    $matchedClassId = (int) $student->class_id;
                }
            } else {
                $matchedClassId = DB::table('classes')
                    ->where('school_id', $student->school_id)
                    ->where('name', $student->class_id)
                    ->when($student->arm, fn ($q) => $q->where('arm', $student->arm))
                    ->value('id')
                    ?? DB::table('classes')
                        ->where('school_id', $student->school_id)
                        ->where('name', $student->class_id)
                        ->value('id');
            }

            DB::table('students')
                ->where('id', $student->id)
                ->update([
                    'class_name_backup' => (string) $student->class_id,
                    'class_id_new' => $matchedClassId,
                ]);
        }

        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex(['school_id', 'class_id']);
            $table->dropColumn('class_id');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->renameColumn('class_id_new', 'class_id');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->index(['school_id', 'class_id']);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex(['school_id', 'class_id']);
            $table->dropConstrainedForeignId('class_id');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->string('class_id', 64)->nullable()->after('dob');
            $table->index(['school_id', 'class_id']);
        });

        DB::table('students')->update([
            'class_id' => DB::raw('class_name_backup'),
        ]);

        Schema::table('students', function (Blueprint $table): void {
            $table->dropColumn('class_name_backup');
        });
    }
};
