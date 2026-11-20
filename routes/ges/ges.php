<?php

use App\Http\Controllers\Ges\StaffingController;
use Illuminate\Support\Facades\Route;

/*
 * التعليم العام والملاك (ges): موديول مستقل عن الـ HR. التوثيق: docs/ges.md
 * كل route عليه permission:، والمقاطع الثابتة قبل /{id}.
 */
Route::middleware(['auth'])->prefix('ges')->name('ges.')->group(function () {
        Route::get('/', [StaffingController::class, 'index'])
                ->middleware('permission:dashboard-ges')->name('index');
        Route::get('/facility', [StaffingController::class, 'facility'])
                ->middleware('permission:ges-facility')->name('facility');
        // تصحيح الملاك جماعياً (تصحيح أخطاء إدخال، بدون أمر نقل)
        Route::get('/facility-correction', [StaffingController::class, 'facilityCorrection'])
                ->middleware('permission:ges-facility-correction')->name('facility-correction');
        Route::post('/facility-correction', [StaffingController::class, 'facilityCorrectionStore'])
                ->middleware('permission:ges-facility-correction-store')->name('facility-correction.store');
        Route::get('/employees/search', [StaffingController::class, 'searchEmployees'])
                ->middleware('permission:ges-employees-search')->name('employees.search');

        // النقل / التكليف / التنسيب
        Route::prefix('movements')->name('movements.')->group(function () {
                Route::get('/', [StaffingController::class, 'movementsIndex'])
                        ->middleware('permission:ges-movements-index')->name('index');
                Route::get('/create', [StaffingController::class, 'movementsCreate'])
                        ->middleware('permission:ges-movements-create')->name('create');
                Route::post('/', [StaffingController::class, 'movementsStore'])
                        ->middleware('permission:ges-movements-store')->name('store');
                Route::get('/{id}', [StaffingController::class, 'movementsShow'])
                        ->whereNumber('id')->middleware('permission:ges-movements-show')->name('show');
                Route::post('/{id}/release', [StaffingController::class, 'movementsRelease'])
                        ->whereNumber('id')->middleware('permission:ges-movements-release')->name('release');
                Route::post('/{id}/commence', [StaffingController::class, 'movementsCommence'])
                        ->whereNumber('id')->middleware('permission:ges-movements-commence')->name('commence');
                Route::post('/{id}/end', [StaffingController::class, 'movementsEnd'])
                        ->whereNumber('id')->middleware('permission:ges-movements-end')->name('end');
                Route::post('/{id}/cancel', [StaffingController::class, 'movementsCancel'])
                        ->whereNumber('id')->middleware('permission:ges-movements-cancel')->name('cancel');
        });

        // تكليف الإدارة / المعاون
        Route::prefix('positions')->name('positions.')->group(function () {
                Route::get('/', [StaffingController::class, 'positionsIndex'])
                        ->middleware('permission:ges-positions-index')->name('index');
                Route::get('/create', [StaffingController::class, 'positionsCreate'])
                        ->middleware('permission:ges-positions-create')->name('create');
                Route::post('/', [StaffingController::class, 'positionsStore'])
                        ->middleware('permission:ges-positions-store')->name('store');
                Route::post('/{id}/commence', [StaffingController::class, 'positionsCommence'])
                        ->whereNumber('id')->middleware('permission:ges-positions-commence')->name('commence');
                Route::post('/{id}/end', [StaffingController::class, 'positionsEnd'])
                        ->whereNumber('id')->middleware('permission:ges-positions-end')->name('end');
                Route::post('/{id}/cancel', [StaffingController::class, 'positionsCancel'])
                        ->whereNumber('id')->middleware('permission:ges-positions-cancel')->name('cancel');
        });
});
