<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Basic\DocumentController;
use App\Http\Controllers\Basic\EmployeeController;


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/employees/search', [EmployeeController::class, 'search']);
    Route::get('/employees/cache', [EmployeeController::class, 'cache']);
    Route::post('/documents/upload', [DocumentController::class, 'upload']);
});

Route::post('/login', [AuthenticatedSessionController::class, 'apiscan']);
