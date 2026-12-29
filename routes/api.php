<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\JobCardController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::apiResource('job-cards', JobCardController::class)->parameters(['job-cards' => 'jobCard']);
});
