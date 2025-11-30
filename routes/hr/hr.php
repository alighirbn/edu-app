<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HR\AppreciationLetterController;
use App\Http\Controllers\HR\PenaltyController;
use App\Http\Controllers\HR\EmployeePromotionController;
use App\Http\Controllers\HR\AcademicPlacementController;
use App\Http\Controllers\HR\EmployeeSearchController;

Route::middleware(['auth'])->prefix('hr')->name('hr.')->group(function () {

        // ========== مسارات البحث عن الموظفين ==========
        Route::prefix('employees')->name('employees.')->group(function () {
                Route::get('/search', [EmployeeSearchController::class, 'search'])->name('search');
                Route::get('/{id}',   [EmployeeSearchController::class, 'getEmployee'])->name('get');
        });

        // ========== كتب الشكر ==========
        Route::prefix('appreciation-letters')->name('appreciation-letters.')->group(function () {
                Route::get('/', [AppreciationLetterController::class, 'index'])->name('index');

                // فردية
                Route::get('/create-individual',  [AppreciationLetterController::class, 'createIndividual'])->name('create.individual');
                Route::post('/store-individual',  [AppreciationLetterController::class, 'storeIndividual'])->name('store.individual');

                // جماعية
                Route::get('/create-collective',  [AppreciationLetterController::class, 'createCollective'])->name('create.collective');
                Route::post('/store-collective',  [AppreciationLetterController::class, 'storeCollective'])->name('store.collective');

                Route::get('/{id}',               [AppreciationLetterController::class, 'show'])->name('show');
                Route::delete('/{id}',            [AppreciationLetterController::class, 'destroy'])->name('destroy');
                Route::get('/employee/{employeeId}', [AppreciationLetterController::class, 'employeeLetters'])->name('employee');
        });

        // ========== العقوبات ==========
        Route::prefix('penalties')->name('penalties.')->group(function () {
                Route::get('/',        [PenaltyController::class, 'index'])->name('index');            // hr.penalties.index
                Route::get('/create',  [PenaltyController::class, 'create'])->name('create');          // hr.penalties.create
                Route::post('/store',  [PenaltyController::class, 'store'])->name('store');            // hr.penalties.store
                Route::get('/{id}',    [PenaltyController::class, 'show'])->name('show');              // hr.penalties.show

                // إلغاء
                Route::get('/{id}/cancel-form', [PenaltyController::class, 'cancelForm'])->name('cancel.form'); // hr.penalties.cancel.form
                Route::post('/{id}/cancel',     [PenaltyController::class, 'cancel'])->name('cancel');          // hr.penalties.cancel

                Route::delete('/{id}', [PenaltyController::class, 'destroy'])->name('destroy');        // hr.penalties.destroy
                Route::get('/employee/{employeeId}', [PenaltyController::class, 'employeePenalties'])->name('employee'); // hr.penalties.employee
        });

        // ========== العلاوات والترفيعات ==========
        Route::prefix('promotions')->name('promotions.')->group(function () {
                // Dashboard
                Route::get('/dashboard', [EmployeePromotionController::class, 'dashboard'])->name('dashboard'); // hr.promotions.dashboard

                // تفاصيل الموظف
                Route::get('/employee/{employeeId}/eligibility', [EmployeePromotionController::class, 'employeeEligibility'])->name('employee.eligibility');

                // العلاوة
                Route::get('/employee/{employeeId}/allowance-form',        [EmployeePromotionController::class, 'allowanceForm'])->name('allowance.form');
                Route::post('/employee/{employeeId}/execute-allowance',    [EmployeePromotionController::class, 'executeAllowance'])->name('allowance.execute');

                // الترفيع
                Route::get('/employee/{employeeId}/promotion-form',        [EmployeePromotionController::class, 'promotionForm'])->name('promotion.form');
                Route::post('/employee/{employeeId}/execute-promotion',    [EmployeePromotionController::class, 'executePromotion'])->name('promotion.execute');

                // إعادة الحساب
                Route::get('/employee/{employeeId}/recalculate-form',      [EmployeePromotionController::class, 'recalculateForm'])->name('recalculate.form');
                Route::post('/employee/{employeeId}/recalculate',          [EmployeePromotionController::class, 'recalculateEmployee'])->name('recalculate.employee');

                Route::get('/recalculate-all-form',                        [EmployeePromotionController::class, 'recalculateAllForm'])->name('recalculate.all.form');
                Route::post('/recalculate-all',                            [EmployeePromotionController::class, 'recalculateAll'])->name('recalculate.all');

                // معالجة المستحقين
                Route::get('/process-eligible-form',                       [EmployeePromotionController::class, 'processEligibleForm'])->name('process.eligible.form');
                Route::post('/process-eligible',                           [EmployeePromotionController::class, 'processEligible'])->name('process.eligible');

                // قوائم المستحقين
                Route::get('/eligible-for-allowance',                      [EmployeePromotionController::class, 'eligibleForAllowance'])->name('eligible.allowance');
                Route::get('/eligible-for-promotion',                      [EmployeePromotionController::class, 'eligibleForPromotion'])->name('eligible.promotion');

                // السجلات
                Route::get('/employee/{employeeId}/allowance-history',     [EmployeePromotionController::class, 'allowanceHistory'])->name('allowance.history');
                Route::get('/employee/{employeeId}/promotion-history',     [EmployeePromotionController::class, 'promotionHistory'])->name('promotion.history');
        });

        // ========== التسكين الأكاديمي ==========
        Route::prefix('academic-placement')->name('academic-placement.')->group(function () {
                Route::get('/',                         [AcademicPlacementController::class, 'index'])->name('index');
                Route::get('/rules',                    [AcademicPlacementController::class, 'rules'])->name('rules');

                Route::get('/check/{employeeId}',           [AcademicPlacementController::class, 'check'])->name('check');
                Route::get('/placement-form/{employeeId}',  [AcademicPlacementController::class, 'placementForm'])->name('placement.form');
                Route::post('/execute/{employeeId}',        [AcademicPlacementController::class, 'executePlacement'])->name('execute');

                Route::get('/record-update-form/{employeeId}', [AcademicPlacementController::class, 'recordUpdateForm'])->name('record.update.form');
                Route::post('/record-update/{employeeId}',     [AcademicPlacementController::class, 'recordUpdate'])->name('record.update');

                Route::get('/history/{employeeId}',       [AcademicPlacementController::class, 'history'])->name('history');
        });
});
