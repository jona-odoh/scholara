<?php

use App\Modules\Universal\Services\SchoolTypeService;

it('returns correct assessment modes and terminology for each school type', function (): void {
    $service = app(SchoolTypeService::class);

    expect($service->getAssessmentModes('secondary')['mode'])->toBe('standard_af')
        ->and($service->getAssessmentModes('university')['mode'])->toBe('gpa')
        ->and($service->getAssessmentModes('university')['scale'])->toBe(5.0)
        ->and($service->getAssessmentModes('vocational')['mode'])->toBe('competency')
        ->and($service->getAssessmentModes('montessori')['mode'])->toBe('observation')
        ->and($service->getAssessmentModes('montessori')['numeric_scores'])->toBeFalse()
        ->and($service->getAssessmentModes('special_needs')['mode'])->toBe('iep')
        ->and($service->getAssessmentModes('special_needs')['uses_ranking'])->toBeFalse();

    expect($service->getTerminology('university')['teacher'])->toBe('Lecturer')
        ->and($service->getTerminology('university')['term'])->toBe('Semester')
        ->and($service->getTerminology('montessori')['teacher'])->toBe('Guide')
        ->and($service->getTerminology('montessori')['class'])->toBe('Environment');
});
