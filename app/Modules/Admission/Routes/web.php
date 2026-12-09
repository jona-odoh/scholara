<?php

use App\Modules\Admission\Http\Controllers\AdmissionController;
use Illuminate\Support\Facades\Route;

Route::prefix('admissions')->name('admission.')->group(function (): void {
    Route::get('/apply', [AdmissionController::class, 'create'])->name('apply');
    Route::post('/apply', [AdmissionController::class, 'store'])->name('store');
    Route::get('/status/{application}', [AdmissionController::class, 'show'])->name('status');
});
