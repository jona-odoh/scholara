<?php

namespace App\Modules\Universal\Filament\Resources\UniversityEnrollmentResource\Pages;

use App\Modules\Universal\Filament\Resources\UniversityEnrollmentResource;
use App\Modules\Universal\Services\UniversityService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUniversityEnrollment extends CreateRecord
{
    protected static string $resource = UniversityEnrollmentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(UniversityService::class)->enrollStudent(
            studentId: (int) $data['student_id'],
            courseId: (int) $data['university_course_id'],
            semester: (string) $data['semester'],
            academicYearId: (int) $data['academic_year_id'],
            courseworkScore: isset($data['coursework_score']) && $data['coursework_score'] !== '' ? (float) $data['coursework_score'] : null,
            examScore: isset($data['exam_score']) && $data['exam_score'] !== '' ? (float) $data['exam_score'] : null,
        );
    }
}
