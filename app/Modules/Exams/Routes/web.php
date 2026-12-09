<?php

use App\Modules\Exams\Http\Controllers\ResultCheckerController;
use Illuminate\Support\Facades\Route;

Route::get('/results/check', [ResultCheckerController::class, 'index'])->name('results.check');
Route::post('/results/check', [ResultCheckerController::class, 'check'])->name('results.check.submit');
