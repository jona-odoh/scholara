<?php

use App\Modules\HR\Http\Controllers\CareersController;
use Illuminate\Support\Facades\Route;

Route::get('/{schoolSlug}/careers', [CareersController::class, 'index'])
    ->name('hr.careers');

Route::post('/{schoolSlug}/careers/{jobPosting}/apply', [CareersController::class, 'apply'])
    ->name('hr.careers.apply');
