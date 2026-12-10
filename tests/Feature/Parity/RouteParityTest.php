<?php

use Illuminate\Support\Facades\Route;

it('maps all 52 legacy explicit routes to verified Laravel equivalents', function (): void {
    $registeredUris = collect(Route::getRoutes()->getRoutes())
        ->map(fn ($route): string => '/'.ltrim($route->uri(), '/'))
        ->unique()
        ->values()
        ->all();

    $legacyToLaravelMap = [
        'dashboard' => '/admin',
        'schools' => '/admin/schools',
        'school_groups' => '/admin/school-groups',
        'group_report' => '/admin/group-report',
        'users' => '/admin/users',
        'academic_years' => '/admin/academic-years',
        'terms' => '/admin/terms',
        'classes' => '/admin/classes',
        'sections' => '/admin/sections',
        'subjects' => '/admin/subjects',
        'timetables' => '/admin/timetable-slots',
        'timetable_grid' => '/admin/timetable-grid-page',
        'lesson_plans' => '/admin/lesson-plans',
        'live_classes' => '/admin/live-classes',
        'applications' => '/admin/applications',
        'public_apply' => '/admissions/apply',
        'students' => '/admin/students',
        'parents' => '/admin/parents',
        'attendance' => '/admin/attendances',
        'staff_attendance' => '/admin/staff-attendances',
        'leaves' => '/admin/leaves',
        'assessments' => '/admin/assessments',
        'score_entry' => '/admin/score-entry',
        'results' => '/admin/results',
        'report_cards' => '/admin/report-cards',
        'result_pins' => '/admin/result-pins',
        'broadsheets' => '/admin/broadsheets',
        'public_result_check' => '/results/check',
        'fee_structures' => '/admin/fee-structures',
        'discounts' => '/admin/discounts',
        'invoices' => '/admin/invoices',
        'payments' => '/admin/payments',
        'expenses' => '/admin/expenses',
        'scratch_cards' => '/admin/scratch-cards',
        'staff_profiles' => '/admin/staff-profiles',
        'payrolls' => '/admin/payrolls',
        'appraisals' => '/admin/appraisals',
        'job_postings' => '/admin/job-postings',
        'lessons' => '/admin/lessons',
        'assignments' => '/admin/assignments',
        'quizzes' => '/admin/quizzes',
        'books' => '/admin/books',
        'book_loans' => '/admin/book-loans',
        'bus_routes' => '/admin/bus-routes',
        'hostels' => '/admin/hostels',
        'visitors' => '/admin/visitors',
        'complaints' => '/admin/complaints',
        'id_cards' => '/admin/id-cards',
        'certificates' => '/admin/certificates',
        'galleries' => '/admin/galleries',
        'frontend_pages' => '/admin/frontend-pages',
        'reports_hub' => '/admin/reports',
    ];

    expect($legacyToLaravelMap)->toHaveCount(52);

    $missing = [];
    foreach ($legacyToLaravelMap as $legacyKey => $expectedUri) {
        if (! in_array($expectedUri, $registeredUris, true)) {
            $missing[$legacyKey] = $expectedUri;
        }
    }

    expect($missing)->toBeEmpty();
});
