<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Scholara Modules Configuration
    |--------------------------------------------------------------------------
    |
    | Enable or disable Scholara HMVC modules here. Each enabled module located
    | under app/Modules/{Module} will be automatically booted by the
    | ModuleServiceProvider registered in bootstrap/providers.php.
    |
    */
    'modules' => [
        'Core' => env('SCHOLARA_MODULE_CORE', true),
        'Admission' => env('SCHOLARA_MODULE_ADMISSION', true),
        'Academics' => env('SCHOLARA_MODULE_ACADEMICS', true),
        'Exams' => env('SCHOLARA_MODULE_EXAMS', true),
        'Finance' => env('SCHOLARA_MODULE_FINANCE', true),
        'Attendance' => env('SCHOLARA_MODULE_ATTENDANCE', true),
        'Communication' => env('SCHOLARA_MODULE_COMMUNICATION', true),
        'Portal' => env('SCHOLARA_MODULE_PORTAL', true),
        'HR' => env('SCHOLARA_MODULE_HR', true),
        'ELearning' => env('SCHOLARA_MODULE_ELEARNING', true),
        'Timetable' => env('SCHOLARA_MODULE_TIMETABLE', true),
        'Library' => env('SCHOLARA_MODULE_LIBRARY', true),
        'Transport' => env('SCHOLARA_MODULE_TRANSPORT', true),
        'Hostel' => env('SCHOLARA_MODULE_HOSTEL', true),
        'AI' => env('SCHOLARA_MODULE_AI', true),
        'API' => env('SCHOLARA_MODULE_API', true),
        'Universal' => env('SCHOLARA_MODULE_UNIVERSAL', true),
        'SaaS' => env('SCHOLARA_MODULE_SAAS', true),
        'Parity' => env('SCHOLARA_MODULE_PARITY', true),
        'Operations' => env('SCHOLARA_MODULE_OPERATIONS', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Tenancy Settings
    |--------------------------------------------------------------------------
    */
    'tenancy' => [
        'column' => 'school_id',
        'header' => 'X-School-ID',
        'session_key' => 'scholara.current_school_id',
    ],
];
