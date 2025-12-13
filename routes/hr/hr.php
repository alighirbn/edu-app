<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HR\AppreciationLetterController;
use App\Http\Controllers\HR\PenaltyController;
use App\Http\Controllers\HR\EmployeePromotionController;
use App\Http\Controllers\HR\AcademicPlacementController;
use App\Http\Controllers\HR\AdministrativeOrderController;
use App\Http\Controllers\HR\EmployeeSearchAndDetailsController;
use App\Http\Controllers\HR\EmployeeSearchController;
use App\Http\Controllers\HR\HRDashboardController;
use App\Http\Controllers\HR\JobCategoryController;
use App\Http\Controllers\HR\JobTitleRuleController;
use App\Http\Controllers\HR\LeaveController;
use App\Http\Controllers\HR\AbsenceController;
use App\Http\Controllers\HR\RecalculationMonitorController;

Route::middleware(['auth'])->prefix('hr')->name('hr.')->group(function () {
        // ✅ لوحة تحكم الموارد البشرية
        Route::get('/dashboard', [HRDashboardController::class, 'index'])->name('dashboard');
        // ========== الفئات الوظيفية - Job Categories ==========
        Route::prefix('job-categories')->name('job-categories.')->group(function () {

                // CRUD الأساسية
                Route::get('/', [JobCategoryController::class, 'index'])->name('index');
                Route::get('/create', [JobCategoryController::class, 'create'])->name('create');
                Route::post('/', [JobCategoryController::class, 'store'])->name('store');
                Route::get('/{id}', [JobCategoryController::class, 'show'])->name('show');
                Route::get('/{id}/edit', [JobCategoryController::class, 'edit'])->name('edit');
                Route::put('/{id}', [JobCategoryController::class, 'update'])->name('update');
                Route::delete('/{id}', [JobCategoryController::class, 'destroy'])->name('destroy');

                // ✅ إضافة مسميات جديدة لفئة موجودة
                Route::post('/{id}/add-titles', [JobCategoryController::class, 'addJobTitles'])
                        ->name('add-titles');

                // ✅ API Endpoints
                Route::get('/{id}/statistics', [JobCategoryController::class, 'getStatistics'])
                        ->name('api.statistics');

                Route::get('/{id}/validate', [JobCategoryController::class, 'validatePath'])
                        ->name('api.validate');
        });

        // ========== قواعد المسميات الوظيفية - Job Title Rules ==========
        Route::prefix('job-title-rules')->name('job-title-rules.')->group(function () {

                // CRUD الأساسية
                Route::get('/', [JobTitleRuleController::class, 'index'])->name('index');
                Route::get('/create', [JobTitleRuleController::class, 'create'])->name('create');
                Route::post('/', [JobTitleRuleController::class, 'store'])->name('store');
                Route::get('/{id}', [JobTitleRuleController::class, 'show'])->name('show');
                Route::get('/{id}/edit', [JobTitleRuleController::class, 'edit'])->name('edit');
                Route::put('/{id}', [JobTitleRuleController::class, 'update'])->name('update');
                Route::delete('/{id}', [JobTitleRuleController::class, 'destroy'])->name('destroy');

                // ✅ عرض مسار الترفيع لعنوان وظيفي
                Route::get('/promotion-path/{jobTitleId}', [JobTitleRuleController::class, 'showPromotionPath'])
                        ->name('promotion-path');

                // ✅ إحصائيات
                Route::get('/stats/overview', [JobTitleRuleController::class, 'statistics'])
                        ->name('statistics');

                // ✅ API Endpoints
                Route::get('/api/next-job-title', [JobTitleRuleController::class, 'getNextJobTitle'])
                        ->name('api.next-job-title');
        });
        Route::prefix('leaves')->name('leaves.')->group(function () {

                // قائمة الإجازات
                Route::get('/', [LeaveController::class, 'index'])->name('index');

                // إضافة إجازة
                Route::get('/create', [LeaveController::class, 'create'])->name('create');
                Route::post('/store', [LeaveController::class, 'store'])->name('store');

                // ✅ الإجازات في انتظار الانفكاك
                Route::get('/pending-release', [LeaveController::class, 'pendingRelease'])->name('pending-release');

                // ✅ الإجازات المنفكة وفي انتظار المباشرة
                Route::get('/released-not-returned', [LeaveController::class, 'releasedNotReturned'])->name('released-not-returned');

                // أنواع الإجازات
                Route::prefix('types')->name('types.')->group(function () {
                        Route::get('/', [LeaveController::class, 'typesIndex'])->name('index');
                        Route::get('/create', [LeaveController::class, 'createType'])->name('create');
                        Route::post('/store', [LeaveController::class, 'storeType'])->name('store');
                        Route::get('/{id}/edit', [LeaveController::class, 'editType'])->name('edit');
                        Route::put('/{id}', [LeaveController::class, 'updateType'])->name('update');
                });

                // إجازات موظف محدد + تقرير
                Route::get('/employee/{employeeId}', [LeaveController::class, 'employeeLeaves'])->name('employee');
                Route::get('/employee/{employeeId}/report', [LeaveController::class, 'leaveReport'])->name('employee.report');

                // عرض تفاصيل إجازة
                Route::get('/{id}', [LeaveController::class, 'show'])->name('show');

                // ✅ إصدار أمر الانفكاك
                Route::get('/{id}/release-form', [LeaveController::class, 'releaseForm'])->name('release-form');
                Route::post('/{id}/release', [LeaveController::class, 'release'])->name('release');

                // إنهاء إجازة (المباشرة)
                Route::get('/{id}/end-form', [LeaveController::class, 'endForm'])->name('end-form');
                Route::post('/{id}/end', [LeaveController::class, 'end'])->name('end');

                // إلغاء إجازة (تغيير الحالة فقط)
                Route::post('/{id}/cancel', [LeaveController::class, 'cancel'])->name('cancel');

                // حذف إجازة نهائياً
                Route::delete('/{id}', [LeaveController::class, 'destroy'])->name('destroy');
        });

        // ========== مسارات الغيابات ==========
        Route::prefix('absences')->name('absences.')->group(function () {

                // قائمة الغيابات
                Route::get('/', [AbsenceController::class, 'index'])->name('index');

                // إضافة غياب
                Route::get('/create', [AbsenceController::class, 'create'])->name('create');
                Route::post('/store', [AbsenceController::class, 'store'])->name('store');

                // غيابات موظف محدد + تقرير
                Route::get('/employee/{employeeId}', [AbsenceController::class, 'employeeAbsences'])->name('employee');
                Route::get('/employee/{employeeId}/report', [AbsenceController::class, 'absenceReport'])->name('employee.report');

                // عرض تفاصيل غياب
                Route::get('/{id}', [AbsenceController::class, 'show'])->name('show');

                // إنهاء غياب
                Route::get('/{id}/complete-form', [AbsenceController::class, 'completeForm'])->name('complete-form');
                Route::post('/{id}/complete', [AbsenceController::class, 'complete'])->name('complete');

                // إلغاء غياب بأمر إداري
                Route::get('/{id}/cancel-form', [AbsenceController::class, 'cancelForm'])->name('cancel-form');
                Route::post('/{id}/cancel', [AbsenceController::class, 'cancel'])->name('cancel');

                // حذف غياب نهائياً
                Route::delete('/{id}', [AbsenceController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('administrative-orders')->name('administrative-orders.')->group(function () {

                // عرض القوائم
                Route::get('/', [AdministrativeOrderController::class, 'index'])->name('index');
                Route::get('/{id}', [AdministrativeOrderController::class, 'show'])->name('show');

                // ✅ إنشاء قوائم جديدة
                Route::get('/allowances/create', [AdministrativeOrderController::class, 'createAllowanceList'])->name('allowances.create');
                Route::post('/allowances/store', [AdministrativeOrderController::class, 'storeAllowanceList'])->name('allowances.store');

                Route::get('/promotions/create', [AdministrativeOrderController::class, 'createPromotionList'])->name('promotions.create');
                Route::post('/promotions/store', [AdministrativeOrderController::class, 'storePromotionList'])->name('promotions.store');

                // ✅ طباعة القائمة
                Route::get('/{id}/print', [AdministrativeOrderController::class, 'printList'])->name('print');

                // ✅ إرسال للصادرة
                Route::get('/{id}/send-pending', [AdministrativeOrderController::class, 'sendToPendingForm'])->name('send-pending-form');
                Route::post('/{id}/send-pending', [AdministrativeOrderController::class, 'sendToPending'])->name('send-pending');

                // ✅ إصدار الأمر (إضافة رقم وتاريخ)
                Route::get('/{id}/issue', [AdministrativeOrderController::class, 'issueForm'])->name('issue-form');
                Route::post('/{id}/issue', [AdministrativeOrderController::class, 'issue'])->name('issue');

                // ✅ تنفيذ الأمر
                Route::get('/{id}/execute', [AdministrativeOrderController::class, 'executeForm'])->name('execute-form');
                Route::post('/{id}/execute', [AdministrativeOrderController::class, 'execute'])->name('execute');

                // ========== مراحل الترفيع ==========
                // المحضر
                Route::get('/{id}/send-to-protocol', [AdministrativeOrderController::class, 'sendToProtocolForm'])->name('send-to-protocol-form');
                Route::post('/{id}/send-to-protocol', [AdministrativeOrderController::class, 'sendToProtocol'])->name('send-to-protocol');
                Route::get('/{id}/create-protocol', [AdministrativeOrderController::class, 'createProtocolForm'])->name('create-protocol-form');
                Route::post('/{id}/create-protocol', [AdministrativeOrderController::class, 'createProtocol'])->name('create-protocol');

                // القرار
                Route::get('/{id}/send-to-decision', [AdministrativeOrderController::class, 'sendToDecisionForm'])->name('send-to-decision-form');
                Route::post('/{id}/send-to-decision', [AdministrativeOrderController::class, 'sendToDecision'])->name('send-to-decision');
                Route::get('/{id}/issue-decision', [AdministrativeOrderController::class, 'issueDecisionForm'])->name('issue-decision-form');
                Route::post('/{id}/issue-decision', [AdministrativeOrderController::class, 'issueDecision'])->name('issue-decision');

                // الأمر الإداري
                Route::get('/{id}/send-to-administrative-order', [AdministrativeOrderController::class, 'sendToAdministrativeOrderForm'])->name('send-to-administrative-order-form');
                Route::post('/{id}/send-to-administrative-order', [AdministrativeOrderController::class, 'sendToAdministrativeOrder'])->name('send-to-administrative-order');
                Route::get('/{id}/issue-administrative-order', [AdministrativeOrderController::class, 'issueAdministrativeOrderForm'])->name('issue-administrative-order-form');
                Route::post('/{id}/issue-administrative-order', [AdministrativeOrderController::class, 'issueAdministrativeOrder'])->name('issue-administrative-order');

                // حذف
                Route::delete('/{id}', [AdministrativeOrderController::class, 'destroy'])->name('destroy');

                // ✅ البحث
                Route::get('/search/allowances', [AdministrativeOrderController::class, 'searchAllowances'])->name('search.allowances');
                Route::get('/search/promotions', [AdministrativeOrderController::class, 'searchPromotions'])->name('search.promotions');

                // API للحصول على المستحقين
                Route::get('/api/eligible-allowances', [AdministrativeOrderController::class, 'getEligibleForAllowance'])->name('api.eligible-allowances');
                Route::get('/api/eligible-promotions', [AdministrativeOrderController::class, 'getEligibleForPromotion'])->name('api.eligible-promotions');

                // ✅ API لفحص حالة إعادة الحساب
                Route::get('/check-recalculation', [AdministrativeOrderController::class, 'checkRecalculationStatus'])
                        ->name('check-recalculation');

                // ✅ Dashboard لمراقبة عمليات إعادة الحساب
                Route::get('/recalculation-monitor', [AdministrativeOrderController::class, 'recalculationMonitor'])
                        ->name('recalculation-monitor');
        });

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

                // ✅ إصدار الكتاب مباشرة (إضافة رقم وتاريخ) - تم حذف مرحلة الإرسال للصادرة
                Route::get('/{id}/issue', [AppreciationLetterController::class, 'issueForm'])->name('issue-form');
                Route::post('/{id}/issue', [AppreciationLetterController::class, 'issue'])->name('issue');

                Route::delete('/{id}',            [AppreciationLetterController::class, 'destroy'])->name('destroy');
                Route::get('/employee/{employeeId}', [AppreciationLetterController::class, 'employeeLetters'])->name('employee');
        });


        // العقوبات - Penalties
        Route::prefix('penalties')->name('penalties.')->group(function () {

                // Routes الأساسية
                Route::get('/', [PenaltyController::class, 'index'])->name('index');
                Route::get('/create', [PenaltyController::class, 'create'])->name('create');
                Route::post('/', [PenaltyController::class, 'store'])->name('store');
                Route::get('/{id}', [PenaltyController::class, 'show'])->name('show');
                Route::delete('/{id}', [PenaltyController::class, 'destroy'])->name('destroy');

                // ✅ إلغاء عادي
                Route::get('/{id}/cancel', [PenaltyController::class, 'cancelForm'])->name('cancel-form');
                Route::post('/{id}/cancel', [PenaltyController::class, 'cancel'])->name('cancel');

                // ✅ إلغاء بالشكر (جديد)
                Route::get('/{id}/cancel-by-appreciation', [PenaltyController::class, 'cancelByAppreciationForm'])
                        ->name('cancel-by-appreciation-form');
                Route::post('/{id}/cancel-by-appreciation', [PenaltyController::class, 'cancelByAppreciation'])
                        ->name('cancel-by-appreciation');

                // عقوبات موظف محدد
                Route::get('/employee/{employeeId}', [PenaltyController::class, 'employeePenalties'])
                        ->name('employee-penalties');

                // AJAX
                Route::get('/penalty-type/{id}/info', [PenaltyController::class, 'getPenaltyTypeInfo'])
                        ->name('penalty-type-info');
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

        Route::prefix('monitor')->name('monitor.')->group(function () {

                // صفحة المراقبة الرئيسية
                Route::get('/recalculation', [RecalculationMonitorController::class, 'index'])
                        ->name('recalculation');

                // API: إحصائيات مباشرة
                Route::get('/live-stats', [RecalculationMonitorController::class, 'liveStats'])
                        ->name('live-stats');

                // إدارة Jobs الفاشلة
                Route::post('/retry-all-failed', [RecalculationMonitorController::class, 'retryAllFailed'])
                        ->name('retry-all-failed');

                Route::post('/retry-failed/{id}', [RecalculationMonitorController::class, 'retryFailed'])
                        ->name('retry-failed');

                Route::delete('/delete-all-failed', [RecalculationMonitorController::class, 'deleteAllFailed'])
                        ->name('delete-all-failed');

                Route::delete('/delete-failed/{id}', [RecalculationMonitorController::class, 'deleteFailed'])
                        ->name('delete-failed');

                // إلغاء Jobs المعلقة
                Route::post('/cancel-pending', [RecalculationMonitorController::class, 'cancelPending'])
                        ->name('cancel-pending');

                // عرض تفاصيل Job
                Route::get('/job/{id}/{type}', [RecalculationMonitorController::class, 'showJob'])
                        ->name('show-job');

                // تنظيف Jobs القديمة
                Route::post('/cleanup', [RecalculationMonitorController::class, 'cleanup'])
                        ->name('cleanup');

                // تصدير إحصائيات
                Route::get('/export-stats', [RecalculationMonitorController::class, 'exportStats'])
                        ->name('export-stats');

                // إعادة حساب يدوية
                Route::get('/manual-recalculation', [RecalculationMonitorController::class, 'manualRecalculation'])
                        ->name('manual-recalculation');

                Route::post('/manual-recalculation', [RecalculationMonitorController::class, 'executeManualRecalculation'])
                        ->name('execute-manual-recalculation');
        });
});
