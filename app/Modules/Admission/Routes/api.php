<?php

use App\Modules\Admission\Http\Controllers\AdmissionController;
use Illuminate\Support\Facades\Route;

Route::post('/apply', [AdmissionController::class, 'store'])->name('apply');
