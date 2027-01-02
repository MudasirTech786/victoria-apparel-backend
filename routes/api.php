<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\JobCardController;
use App\Http\Controllers\Api\JobCardPersonController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', DashboardController::class);
    Route::get('/job-card-persons/{jobCardPerson}/job-cards', [JobCardPersonController::class, 'jobCards']);
    Route::get('/job-card-suggestions', [JobCardController::class, 'suggestions']);
    Route::get('/job-cards/selection-ids', [JobCardController::class, 'selectionIds']);
    Route::post('/job-cards/bulk-details', [JobCardController::class, 'bulkDetails']);
    Route::apiResource('job-card-persons', JobCardPersonController::class)->parameters(['job-card-persons' => 'jobCardPerson']);
    Route::apiResource('job-cards', JobCardController::class)->parameters(['job-cards' => 'jobCard']);
});
