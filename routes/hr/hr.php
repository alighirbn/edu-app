<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HR\AppreciationLetterController;
use App\Http\Controllers\HR\PenaltyController;
use App\Http\Controllers\HR\EmployeePromotionController;
use App\Http\Controllers\HR\AcademicPlacementController;
use App\Http\Controllers\HR\EmployeeSearchAndDetailsController;
use App\Http\Controllers\HR\EmployeeSearchController;

Route::middleware(['auth'])->prefix('hr')->name('hr.')->group(function () {

        // ========== البحث الشامل عن الموظفين وعرض التفاصيل ==========
        Route::prefix('employee-details')->name('employee-details.')->group(function () {
                // صفحة البحث الرئيسية
                Route::get('/', [EmployeeSearchAndDetailsController::class, 'index'])->name('index');

                // البحث AJAX
                Route::get('/search', [EmployeeSearchAndDetailsController::class, 'search'])->name('search');

                // عرض تفاصيل موظف
                Route::get('/{employeeId}', [EmployeeSearchAndDetailsController::class, 'show'])->name('show');

                // طباعة تقرير الموظف
                Route::get('/{employeeId}/print', [EmployeeSearchAndDetailsController::class, 'print'])->name('print');

                // تصدير بيانات الموظف (JSON)
                Route::get('/{employeeId}/export', [EmployeeSearchAndDetailsController::class, 'export'])->name('export');
        });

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
                Route::get('/',        [PenaltyController::class, 'index'])->name('index');
                Route::get('/create',  [PenaltyController::class, 'create'])->name('create');
                Route::post('/store',  [PenaltyController::class, 'store'])->name('store');
                Route::get('/{id}',    [PenaltyController::class, 'show'])->name('show');

                // إلغاء
                Route::get('/{id}/cancel-form', [PenaltyController::class, 'cancelForm'])->name('cancel.form');
                Route::post('/{id}/cancel',     [PenaltyController::class, 'cancel'])->name('cancel');

                Route::delete('/{id}', [PenaltyController::class, 'destroy'])->name('destroy');
                Route::get('/employee/{employeeId}', [PenaltyController::class, 'employeePenalties'])->name('employee');
        });

        // ========== العلاوات والترفيعات ==========
        Route::prefix('promotions')->name('promotions.')->group(function () {
                // Dashboard
                Route::get('/dashboard', [EmployeePromotionController::class, 'dashboard'])->name('dashboard');

                // ✅ تفاصيل الموظف - استحقاق العلاوة/الترفيع
                Route::get('/employee/{employeeId}/eligibility', [EmployeePromotionController::class, 'employeeEligibility'])
                        ->name('employee.eligibility');


                // العلاوة
                Route::get('/employee/{employeeId}/allowance-form', [EmployeePromotionController::class, 'showAllowanceForm'])
                        ->name('allowance.form');

                Route::post('/employee/{employeeId}/execute-allowance', [EmployeePromotionController::class, 'grantAllowance'])
                        ->name('allowance.execute');

                // الترفيع
                Route::get('/employee/{employeeId}/promotion-form', [EmployeePromotionController::class, 'showPromotionForm'])
                        ->name('promotion.form');

                Route::post('/employee/{employeeId}/execute-promotion', [EmployeePromotionController::class, 'promoteEmployee'])
                        ->name('promotion.execute');

                // إعادة الحساب
                Route::get('/employee/{employeeId}/recalculate-form', [EmployeePromotionController::class, 'calculationDetails'])
                        ->name('recalculate.form');

                Route::post('/employee/{employeeId}/recalculate', [EmployeePromotionController::class, 'recalculateEmployee'])
                        ->name('recalculate.employee');

                // نموذج إعادة حساب الكل
                Route::get('/recalculate-all-form', [EmployeePromotionController::class, 'recalculateAllForm'])
                        ->name('recalculate.all.form');

                // تنفيذ إعادة حساب الكل
                Route::post('/recalculate-all', [EmployeePromotionController::class, 'recalculateAll'])
                        ->name('recalculate.all');

                // معالجة المستحقين (علاوات + ترفيعات أوتوماتيكياً)
                Route::get('/process-eligible-form', [EmployeePromotionController::class, 'processEligibleForm'])
                        ->name('process.eligible.form');

                Route::post('/process-eligible', [EmployeePromotionController::class, 'processEligible'])
                        ->name('process.eligible');

                // قوائم المستحقين
                Route::get('/eligible-for-allowance', [EmployeePromotionController::class, 'eligibleForAllowance'])
                        ->name('eligible.allowance');

                Route::get('/eligible-for-promotion', [EmployeePromotionController::class, 'eligibleForPromotion'])
                        ->name('eligible.promotion');
        });

        // ========== التسكين الأكاديمي ==========
        Route::prefix('academic-placement')->name('academic-placement.')->group(function () {
                // ✅ تصحيح المسارات حسب الـ Controller
                Route::get('/', [AcademicPlacementController::class, 'index'])->name('index');

                // نموذج التسكين
                Route::get('/create', [AcademicPlacementController::class, 'create'])->name('create');

                // حفظ التسكين
                Route::post('/store', [AcademicPlacementController::class, 'store'])->name('store');

                // عرض تفاصيل تسكين موظف
                Route::get('/{employeeId}/show', [AcademicPlacementController::class, 'show'])->name('show');

                // سجل التسكينات
                Route::get('/history', [AcademicPlacementController::class, 'history'])->name('history');

                // AJAX endpoints
                Route::get('/suggestions', [AcademicPlacementController::class, 'getSuggestions'])->name('suggestions');
                Route::get('/check-eligibility', [AcademicPlacementController::class, 'checkEligibility'])->name('check.eligibility');
        });
});
