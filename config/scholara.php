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
        'Admission' => env('SCHOLARA_MODULE_ADMISSION', false),
        'Academics' => env('SCHOLARA_MODULE_ACADEMICS', false),
        'Exams' => env('SCHOLARA_MODULE_EXAMS', false),
        'Finance' => env('SCHOLARA_MODULE_FINANCE', false),
        'Attendance' => env('SCHOLARA_MODULE_ATTENDANCE', false),
        'Communication' => env('SCHOLARA_MODULE_COMMUNICATION', false),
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
