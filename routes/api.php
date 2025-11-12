<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TemplateController;

//Route::prefix('v1')->middleware('verify.token')->group(function () {
Route::prefix('v1')->group(function () {
    Route::get('/templates', [TemplateController::class, 'index']);
    Route::post('/templates', [TemplateController::class, 'store']);
    Route::get('/templates/{code}', [TemplateController::class, 'show']);
    Route::get('/templates/{template}/view', [TemplateController::class, 'view']);
    Route::put('/templates/{template}/update', [TemplateController::class, 'update']);
    Route::delete('/templates/{template}/delete', [TemplateController::class, 'destroy']);
});
Route::get('/health', [HealthController::class, 'health']);
