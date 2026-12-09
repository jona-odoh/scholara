<?php

namespace App\Modules\SaaS\Services;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Admission\Models\ParentChild;
use App\Modules\Admission\Models\Student;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class StudentImportService
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected SaaSService $saasService,
    ) {}

    public function csvTemplate(): string
    {
        return "first_name,last_name,gender,dob,class_name,parent_name,parent_email,parent_phone\n"
            ."Chidi,Okafor,male,2012-05-14,JSS1,Mr. Okafor,okafor@example.com,+2348012345678\n";
    }

    /**
     * Import students and parents from CSV content with row-wise validation & error reporting.
     *
     * @return array{imported: int, errors: list<array{row: int, message: string}>}
     */
    public function importCsv(int $schoolId, string $csvContent, ?int $createdBy = null): array
    {
        $lines = preg_split("/\r\n|\n|\r/", trim($csvContent)) ?: [];
        if (count($lines) < 2) {
            return ['imported' => 0, 'errors' => [['row' => 1, 'message' => 'CSV must contain a header row and at least one data row.']]];
        }

        $headers = array_map(fn (string $h): string => strtolower(trim($h)), str_getcsv($lines[0]));
        $imported = 0;
        $errors = [];
        $creatorId = $createdBy ?? Auth::id();
        Role::findOrCreate('parent', 'web');

        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }

            $values = str_getcsv($line);
            $row = [];
            foreach ($headers as $idx => $key) {
                $row[$key] = trim((string) ($values[$idx] ?? ''));
            }

            if (empty($row['first_name']) || empty($row['last_name']) || empty($row['dob']) || empty($row['parent_phone'])) {
                $errors[] = ['row' => $i + 1, 'message' => 'Missing required field (first_name, last_name, dob, or parent_phone).'];

                continue;
            }

            try {
                $this->saasService->enforceQuota($schoolId, 'students');

                $parentEmail = ! empty($row['parent_email'])
                    ? strtolower($row['parent_email'])
                    : 'parent.'.preg_replace('/\D/', '', $row['parent_phone']).'@scholara.local';

                $parent = User::query()->withoutSchoolScope()->firstOrCreate(
                    ['email' => $parentEmail],
                    [
                        'school_id' => $schoolId,
                        'name' => $row['parent_name'] ?: "{$row['last_name']} Guardian",
                        'phone' => $row['parent_phone'],
                        'password' => Hash::make(Str::random(10)),
                        'is_active' => true,
                    ],
                );
                $this->tenantContext->runFor($schoolId, fn () => $parent->assignRole('parent'));

                $class = ! empty($row['class_name'])
                    ? SchoolClass::query()->forSchool($schoolId)->where('name', $row['class_name'])->first()
                    : null;

                $admissionNo = 'SCH-'.date('Y').'-'.strtoupper(Str::random(5));

                $student = Student::query()->forSchool($schoolId)->create([
                    'school_id' => $schoolId,
                    'parent_id' => $parent->getKey(),
                    'admission_no' => $admissionNo,
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'gender' => in_array(strtolower($row['gender'] ?? ''), ['male', 'female', 'other'], true) ? strtolower($row['gender']) : 'other',
                    'dob' => $row['dob'],
                    'class_id' => $class?->getKey(),
                    'admission_date' => now()->toDateString(),
                    'status' => 'active',
                    'address' => 'Imported via CSV',
                    'emergency_contact_name' => $parent->name,
                    'emergency_contact_phone' => $row['parent_phone'],
                    'created_by' => $creatorId,
                ]);

                ParentChild::query()->forSchool($schoolId)->firstOrCreate([
                    'school_id' => $schoolId,
                    'parent_id' => $parent->getKey(),
                    'student_id' => $student->getKey(),
                ], [
                    'relationship' => 'guardian',
                    'is_primary' => true,
                ]);

                $imported++;
            } catch (\Throwable $e) {
                $errors[] = ['row' => $i + 1, 'message' => $e->getMessage()];
            }
        }

        return [
            'imported' => $imported,
            'errors' => $errors,
        ];
    }
}
