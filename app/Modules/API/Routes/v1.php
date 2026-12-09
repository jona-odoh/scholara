<?php

use App\Modules\API\Http\Controllers\V1\AIController;
use App\Modules\API\Http\Controllers\V1\AnnouncementController;
use App\Modules\API\Http\Controllers\V1\AuthController;
use App\Modules\API\Http\Controllers\V1\FeeController;
use App\Modules\API\Http\Controllers\V1\MessageController;
use App\Modules\API\Http\Controllers\V1\StudentController;
use App\Modules\API\Http\Controllers\V1\TimetableController;
use Illuminate\Support\Facades\Route;

// Public Auth endpoints (login throttled at 5 attempts/minute)
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
    ->middleware('throttle:5,1')
    ->name('forgot-password');

// Authenticated Sanctum endpoints (rate limited 60/min)
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Children / Student data
    Route::get('/children', [StudentController::class, 'children'])->name('children.index');
    Route::get('/children/{id}/attendance', [StudentController::class, 'attendance'])->name('children.attendance');
    Route::get('/children/{id}/fees', [StudentController::class, 'fees'])->name('children.fees');
    Route::get('/children/{id}/results', [StudentController::class, 'results'])->name('children.results');
    Route::get('/children/{id}/timetable', [StudentController::class, 'timetable'])->name('children.timetable');
    Route::get('/children/{id}/assignments', [StudentController::class, 'assignments'])->name('children.assignments');

    // Fees & Paystack
    Route::get('/fees/{invoice}', [FeeController::class, 'show'])->name('fees.show');
    Route::post('/fees/{invoice}/pay', [FeeController::class, 'pay'])->name('fees.pay');
    Route::get('/fees/{invoice}/receipt', [FeeController::class, 'receipt'])->name('fees.receipt');

    // Messages, Timetable, Announcements
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable.index');
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');

    // Scoped AI
    Route::get('/ai/insights', [AIController::class, 'insights'])->name('ai.insights');
    Route::post('/ai/ask', [AIController::class, 'ask'])->name('ai.ask');
});
