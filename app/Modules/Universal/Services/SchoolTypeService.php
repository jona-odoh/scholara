<?php

namespace App\Modules\Universal\Services;

use App\Modules\Academics\Models\SchoolClass;
use App\Modules\Core\Models\School;

class SchoolTypeService
{
    public const TYPES = [
        'nursery',
        'primary',
        'secondary',
        'university',
        'vocational',
        'islamic',
        'montessori',
        'special_needs',
        'mixed',
    ];

    /**
     * Resolve effective school type (supports mixed schools with per-class override, defaults null to 'secondary').
     */
    public function resolveEffectiveType(?School $school, ?SchoolClass $schoolClass = null): string
    {
        $schoolType = $school?->school_type ?: 'secondary';

        if ($schoolType === 'mixed' && $schoolClass !== null && ! empty($schoolClass->class_type)) {
            return (string) $schoolClass->class_type;
        }

        return $schoolType === 'mixed' ? 'secondary' : (string) $schoolType;
    }

    /**
     * Return merged grading & structure config for a school (custom grading_config overrides defaults).
     *
     * @return array<string, mixed>
     */
    public function getConfig(int $schoolId): array
    {
        /** @var School $school */
        $school = School::query()->findOrFail($schoolId);
        $type = $school->school_type ?: 'secondary';
        $defaults = $this->getAssessmentModes($type);

        return array_merge($defaults, [
            'school_type' => $type,
            'terminology' => $this->getTerminology($type),
            'custom_grading_config' => $school->grading_config ?? [],
            'academic_structure' => $school->academic_structure ?? [],
        ]);
    }

    /**
     * Return assessment mode and grading strategy definition for any school_type.
     *
     * @return array<string, mixed>
     */
    public function getAssessmentModes(string $schoolType): array
    {
        return match (strtolower($schoolType)) {
            'university' => [
                'mode' => 'gpa',
                'components' => [
                    'coursework' => 40,
                    'exam' => 60,
                ],
                'total_max' => 100,
                'scale' => 5.0,
                'grades' => [
                    ['grade' => 'A', 'min' => 70, 'max' => 100, 'point' => 5.0],
                    ['grade' => 'B', 'min' => 60, 'max' => 69.99, 'point' => 4.0],
                    ['grade' => 'C', 'min' => 50, 'max' => 59.99, 'point' => 3.0],
                    ['grade' => 'D', 'min' => 45, 'max' => 49.99, 'point' => 2.0],
                    ['grade' => 'E', 'min' => 40, 'max' => 44.99, 'point' => 1.0],
                    ['grade' => 'F', 'min' => 0, 'max' => 39.99, 'point' => 0.0],
                ],
                'uses_ranking' => false,
                'uses_gpa' => true,
            ],
            'vocational' => [
                'mode' => 'competency',
                'components' => [
                    'theory' => 40,
                    'practical' => 60,
                ],
                'total_max' => 100,
                'pass_total' => 50,
                'pass_practical' => 30,
                'competency_levels' => ['competent', 'not_yet_competent', 'not_assessed'],
                'uses_ranking' => false,
                'uses_gpa' => false,
            ],
            'montessori' => [
                'mode' => 'observation',
                'components' => [],
                'numeric_scores' => false,
                'levels' => ['introduced', 'developing', 'mastered'],
                'areas' => ['practical_life', 'sensorial', 'language', 'mathematics', 'cultural'],
                'uses_ranking' => false,
                'uses_gpa' => false,
            ],
            'special_needs' => [
                'mode' => 'iep',
                'components' => [],
                'numeric_scores' => false,
                'uses_ranking' => false,
                'uses_gpa' => false,
                'progress_scale' => [0, 100],
            ],
            default => [ // nursery, primary, secondary, islamic, mixed
                'mode' => 'standard_af',
                'components' => [
                    'ca1' => 20,
                    'ca2' => 20,
                    'exam' => 60,
                    'practical' => 20,
                ],
                'total_max' => 100,
                'grades' => [
                    ['grade' => 'A', 'min' => 70, 'max' => 100],
                    ['grade' => 'B', 'min' => 60, 'max' => 69.99],
                    ['grade' => 'C', 'min' => 50, 'max' => 59.99],
                    ['grade' => 'D', 'min' => 40, 'max' => 49.99],
                    ['grade' => 'E', 'min' => 30, 'max' => 39.99],
                    ['grade' => 'F', 'min' => 0, 'max' => 29.99],
                ],
                'uses_ranking' => true,
                'uses_gpa' => false,
                'has_quran_tracking' => strtolower($schoolType) === 'islamic',
            ],
        };
    }

    /**
     * Return adaptive UI terminology labels for a school type.
     *
     * @return array<string, string>
     */
    public function getTerminology(string $schoolType): array
    {
        return match (strtolower($schoolType)) {
            'university' => [
                'class' => 'Course',
                'classes' => 'Courses',
                'student' => 'Student',
                'students' => 'Students',
                'teacher' => 'Lecturer',
                'teachers' => 'Lecturers',
                'term' => 'Semester',
                'terms' => 'Semesters',
                'subject' => 'Course',
                'subjects' => 'Courses',
                'report_card' => 'Academic Transcript',
            ],
            'montessori' => [
                'class' => 'Environment',
                'classes' => 'Environments',
                'student' => 'Child',
                'students' => 'Children',
                'teacher' => 'Guide',
                'teachers' => 'Guides',
                'term' => 'Cycle',
                'terms' => 'Cycles',
                'subject' => 'Area',
                'subjects' => 'Areas',
                'report_card' => 'Observation Report',
            ],
            'vocational' => [
                'class' => 'Workshop',
                'classes' => 'Workshops',
                'student' => 'Trainee',
                'students' => 'Trainees',
                'teacher' => 'Instructor',
                'teachers' => 'Instructors',
                'term' => 'Cohort',
                'terms' => 'Cohorts',
                'subject' => 'Skill Module',
                'subjects' => 'Skill Modules',
                'report_card' => 'Competency Certificate',
            ],
            'islamic' => [
                'class' => 'Madrasah Class',
                'classes' => 'Madrasah Classes',
                'student' => 'Student',
                'students' => 'Students',
                'teacher' => 'Ustadh / Teacher',
                'teachers' => 'Teachers',
                'term' => 'Term',
                'terms' => 'Terms',
                'subject' => 'Subject',
                'subjects' => 'Subjects',
                'report_card' => 'Term & Quran Report',
            ],
            'special_needs' => [
                'class' => 'Support Room',
                'classes' => 'Support Rooms',
                'student' => 'Learner',
                'students' => 'Learners',
                'teacher' => 'Specialist',
                'teachers' => 'Specialists',
                'term' => 'Review Period',
                'terms' => 'Review Periods',
                'subject' => 'Goal Area',
                'subjects' => 'Goal Areas',
                'report_card' => 'IEP Progress Report',
            ],
            default => [
                'class' => 'Class',
                'classes' => 'Classes',
                'student' => 'Student',
                'students' => 'Students',
                'teacher' => 'Teacher',
                'teachers' => 'Teachers',
                'term' => 'Term',
                'terms' => 'Terms',
                'subject' => 'Subject',
                'subjects' => 'Subjects',
                'report_card' => 'Report Card',
            ],
        };
    }

    /**
     * Map numeric university score (0-100) to Nigerian 5.0 GPA grade & grade point.
     *
     * @return array{grade: string, point: float}
     */
    public function mapUniversityGrade(float $totalScore): array
    {
        return match (true) {
            $totalScore >= 70 => ['grade' => 'A', 'point' => 5.0],
            $totalScore >= 60 => ['grade' => 'B', 'point' => 4.0],
            $totalScore >= 50 => ['grade' => 'C', 'point' => 3.0],
            $totalScore >= 45 => ['grade' => 'D', 'point' => 2.0],
            $totalScore >= 40 => ['grade' => 'E', 'point' => 1.0],
            default => ['grade' => 'F', 'point' => 0.0],
        };
    }
}
