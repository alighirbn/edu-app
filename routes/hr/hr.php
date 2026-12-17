<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HR\AppreciationLetterController;
use App\Http\Controllers\HR\PenaltyController;
use App\Http\Controllers\HR\EmployeePromotionController;
use App\Http\Controllers\HR\AdministrativeOrderController;
use App\Http\Controllers\HR\AcademicPlacementController;
use App\Http\Controllers\HR\EmployeeSearchAndDetailsController;
use App\Http\Controllers\HR\EmployeeSearchController;
use App\Http\Controllers\HR\HRDashboardController;
use App\Http\Controllers\HR\JobCategoryController;
use App\Http\Controllers\HR\JobTitleRuleController;
use App\Http\Controllers\HR\LeaveController;
use App\Http\Controllers\HR\AbsenceController;
use App\Http\Controllers\HR\RecalculationMonitorController;
use App\Http\Controllers\HR\AccelerationManagementController;
use App\Http\Controllers\Hr\AccelerationImportController;
use App\Http\Controllers\Hr\CorrectionOrderController;
use App\Http\Controllers\HR\TrainingCourseController;
use App\Http\Controllers\HR\SalaryScaleController;

Route::middleware(['auth'])->prefix('hr')->name('hr.')->group(function () {
        // ✅ لوحة تحكم الموارد البشرية
        Route::get('/dashboard', [HRDashboardController::class, 'index'])
                ->middleware('permission:hr-dashboard')
                ->name('dashboard');
        // ========== الفئات الوظيفية - Job Categories ==========
        Route::prefix('job-categories')->name('job-categories.')->group(function () {

                // CRUD الأساسية
                Route::get('/', [JobCategoryController::class, 'index'])
                        ->middleware('permission:hr-job-categories-index')
                        ->name('index');
                Route::get('/create', [JobCategoryController::class, 'create'])
                        ->middleware('permission:hr-job-categories-create')
                        ->name('create');
                Route::post('/', [JobCategoryController::class, 'store'])
                        ->middleware('permission:hr-job-categories-store')
                        ->name('store');
                Route::get('/{id}', [JobCategoryController::class, 'show'])
                        ->middleware('permission:hr-job-categories-show')
                        ->name('show');
                Route::get('/{id}/edit', [JobCategoryController::class, 'edit'])
                        ->middleware('permission:hr-job-categories-edit')
                        ->name('edit');
                Route::put('/{id}', [JobCategoryController::class, 'update'])
                        ->middleware('permission:hr-job-categories-update')
                        ->name('update');
                Route::delete('/{id}', [JobCategoryController::class, 'destroy'])
                        ->middleware('permission:hr-job-categories-destroy')
                        ->name('destroy');

                // ✅ إضافة مسميات جديدة لفئة موجودة
                Route::post('/{id}/add-titles', [JobCategoryController::class, 'addJobTitles'])
                        ->middleware('permission:hr-job-categories-add-titles')
                        ->name('add-titles');

                // ✅ API Endpoints
                Route::get('/{id}/statistics', [JobCategoryController::class, 'getStatistics'])
                        ->middleware('permission:hr-job-categories-statistics')
                        ->name('api.statistics');

                Route::get('/{id}/validate', [JobCategoryController::class, 'validatePath'])
                        ->middleware('permission:hr-job-categories-validate')
                        ->name('api.validate');
        });

        // ========== قواعد المسميات الوظيفية - Job Title Rules ==========
        Route::prefix('job-title-rules')->name('job-title-rules.')->group(function () {

                // CRUD الأساسية
                Route::get('/', [JobTitleRuleController::class, 'index'])
                        ->middleware('permission:hr-job-title-rules-index')
                        ->name('index');
                Route::get('/create', [JobTitleRuleController::class, 'create'])
                        ->middleware('permission:hr-job-title-rules-create')
                        ->name('create');
                Route::post('/', [JobTitleRuleController::class, 'store'])
                        ->middleware('permission:hr-job-title-rules-store')
                        ->name('store');
                Route::get('/{id}', [JobTitleRuleController::class, 'show'])
                        ->middleware('permission:hr-job-title-rules-show')
                        ->name('show');
                Route::get('/{id}/edit', [JobTitleRuleController::class, 'edit'])
                        ->middleware('permission:hr-job-title-rules-edit')
                        ->name('edit');
                Route::put('/{id}', [JobTitleRuleController::class, 'update'])
                        ->middleware('permission:hr-job-title-rules-update')
                        ->name('update');
                Route::delete('/{id}', [JobTitleRuleController::class, 'destroy'])
                        ->middleware('permission:hr-job-title-rules-destroy')
                        ->name('destroy');

                // ✅ عرض مسار الترفيع لعنوان وظيفي
                Route::get('/promotion-path/{jobTitleId}', [JobTitleRuleController::class, 'showPromotionPath'])
                        ->middleware('permission:hr-job-title-rules-promotion-path')
                        ->name('promotion-path');

                // ✅ إحصائيات
                Route::get('/stats/overview', [JobTitleRuleController::class, 'statistics'])
                        ->middleware('permission:hr-job-title-rules-statistics')
                        ->name('statistics');

                // ✅ API Endpoints
                Route::get('/api/next-job-title', [JobTitleRuleController::class, 'getNextJobTitle'])
                        ->middleware('permission:hr-job-title-rules-next-job-title')
                        ->name('api.next-job-title');
        });
        Route::prefix('leaves')->name('leaves.')->group(function () {

                // قائمة الإجازات
                Route::get('/', [LeaveController::class, 'index'])
                        ->middleware('permission:hr-leaves-index')
                        ->name('index');

                // إضافة إجازة
                Route::get('/create', [LeaveController::class, 'create'])
                        ->middleware('permission:hr-leaves-create')
                        ->name('create');
                Route::post('/store', [LeaveController::class, 'store'])
                        ->middleware('permission:hr-leaves-store')
                        ->name('store');

                // ✅ الإجازات في انتظار الانفكاك
                Route::get('/pending-release', [LeaveController::class, 'pendingRelease'])
                        ->middleware('permission:hr-leaves-pending-release')
                        ->name('pending-release');

                // ✅ الإجازات المنفكة وفي انتظار المباشرة
                Route::get('/released-not-returned', [LeaveController::class, 'releasedNotReturned'])
                        ->middleware('permission:hr-leaves-released-not-returned')
                        ->name('released-not-returned');

                // أنواع الإجازات
                Route::prefix('types')->name('types.')->group(function () {
                        Route::get('/', [LeaveController::class, 'typesIndex'])
                                ->middleware('permission:hr-leaves-types-index')
                                ->name('index');
                        Route::get('/create', [LeaveController::class, 'createType'])
                                ->middleware('permission:hr-leaves-types-create')
                                ->name('create');
                        Route::post('/store', [LeaveController::class, 'storeType'])
                                ->middleware('permission:hr-leaves-types-store')
                                ->name('store');
                        Route::get('/{id}/edit', [LeaveController::class, 'editType'])
                                ->middleware('permission:hr-leaves-types-edit')
                                ->name('edit');
                        Route::put('/{id}', [LeaveController::class, 'updateType'])
                                ->middleware('permission:hr-leaves-types-update')
                                ->name('update');
                });

                // إجازات موظف محدد + تقرير
                Route::get('/employee/{employeeId}', [LeaveController::class, 'employeeLeaves'])
                        ->middleware('permission:hr-leaves-employee')
                        ->name('employee');
                Route::get('/employee/{employeeId}/report', [LeaveController::class, 'leaveReport'])
                        ->middleware('permission:hr-leaves-employee-report')
                        ->name('employee.report');

                // عرض تفاصيل إجازة
                Route::get('/{id}', [LeaveController::class, 'show'])
                        ->middleware('permission:hr-leaves-show')
                        ->name('show');

                // ✅ إصدار أمر الانفكاك
                Route::get('/{id}/release-form', [LeaveController::class, 'releaseForm'])
                        ->middleware('permission:hr-leaves-release-form')
                        ->name('release-form');
                Route::post('/{id}/release', [LeaveController::class, 'release'])
                        ->middleware('permission:hr-leaves-release')
                        ->name('release');

                // إنهاء إجازة (المباشرة)
                Route::get('/{id}/end-form', [LeaveController::class, 'endForm'])
                        ->middleware('permission:hr-leaves-end-form')
                        ->name('end-form');
                Route::post('/{id}/end', [LeaveController::class, 'end'])
                        ->middleware('permission:hr-leaves-end')
                        ->name('end');

                // إلغاء إجازة (تغيير الحالة فقط)
                Route::post('/{id}/cancel', [LeaveController::class, 'cancel'])
                        ->middleware('permission:hr-leaves-cancel')
                        ->name('cancel');

                // حذف إجازة نهائياً
                Route::delete('/{id}', [LeaveController::class, 'destroy'])
                        ->middleware('permission:hr-leaves-destroy')
                        ->name('destroy');
        });

        // ========== مسارات الغيابات ==========
        Route::prefix('absences')->name('absences.')->group(function () {

                // قائمة الغيابات
                Route::get('/', [AbsenceController::class, 'index'])
                        ->middleware('permission:hr-absences-index')
                        ->name('index');

                // إضافة غياب
                Route::get('/create', [AbsenceController::class, 'create'])
                        ->middleware('permission:hr-absences-create')
                        ->name('create');
                Route::post('/store', [AbsenceController::class, 'store'])
                        ->middleware('permission:hr-absences-store')
                        ->name('store');

                // غيابات موظف محدد + تقرير
                Route::get('/employee/{employeeId}', [AbsenceController::class, 'employeeAbsences'])
                        ->middleware('permission:hr-absences-employee')
                        ->name('employee');
                Route::get('/employee/{employeeId}/report', [AbsenceController::class, 'absenceReport'])
                        ->middleware('permission:hr-absences-employee-report')
                        ->name('employee.report');

                // عرض تفاصيل غياب
                Route::get('/{id}', [AbsenceController::class, 'show'])
                        ->middleware('permission:hr-absences-show')
                        ->name('show');

                // إنهاء غياب
                Route::get('/{id}/complete-form', [AbsenceController::class, 'completeForm'])
                        ->middleware('permission:hr-absences-complete-form')
                        ->name('complete-form');
                Route::post('/{id}/complete', [AbsenceController::class, 'complete'])
                        ->middleware('permission:hr-absences-complete')
                        ->name('complete');

                // إلغاء غياب بأمر إداري
                Route::get('/{id}/cancel-form', [AbsenceController::class, 'cancelForm'])
                        ->middleware('permission:hr-absences-cancel-form')
                        ->name('cancel-form');
                Route::post('/{id}/cancel', [AbsenceController::class, 'cancel'])
                        ->middleware('permission:hr-absences-cancel')
                        ->name('cancel');

                // حذف غياب نهائياً
                Route::delete('/{id}', [AbsenceController::class, 'destroy'])
                        ->middleware('permission:hr-absences-destroy')
                        ->name('destroy');
        });

        Route::prefix('administrative-orders')->name('administrative-orders.')->group(function () {

                // عرض القوائم
                Route::get('/', [AdministrativeOrderController::class, 'index'])
                        ->middleware('permission:hr-administrative-orders-index')
                        ->name('index');

                // ⚠️ المسارات بمقطع واحد لازم تكون قبل /{id}، وإلا تروح لـ show
                // ✅ API لفحص حالة إعادة الحساب
                Route::get('/check-recalculation', [AdministrativeOrderController::class, 'checkRecalculationStatus'])
                        ->middleware('permission:hr-administrative-orders-index')
                        ->name('check-recalculation');

                // ✅ Dashboard لمراقبة عمليات إعادة الحساب
                Route::get('/recalculation-monitor', [AdministrativeOrderController::class, 'recalculationMonitor'])
                        ->middleware('permission:hr-monitor-recalculation')
                        ->name('recalculation-monitor');

                Route::get('/{id}', [AdministrativeOrderController::class, 'show'])
                        ->whereNumber('id')
                        ->middleware('permission:hr-administrative-orders-show')
                        ->name('show');

                // ✅ إنشاء قوائم جديدة
                Route::get('/allowances/create', [AdministrativeOrderController::class, 'createAllowanceList'])
                        ->middleware('permission:hr-administrative-orders-allowances-create')
                        ->name('allowances.create');
                Route::post('/allowances/store', [AdministrativeOrderController::class, 'storeAllowanceList'])
                        ->middleware('permission:hr-administrative-orders-allowances-store')
                        ->name('allowances.store');

                Route::get('/promotions/create', [AdministrativeOrderController::class, 'createPromotionList'])
                        ->middleware('permission:hr-administrative-orders-promotions-create')
                        ->name('promotions.create');
                Route::post('/promotions/store', [AdministrativeOrderController::class, 'storePromotionList'])
                        ->middleware('permission:hr-administrative-orders-promotions-store')
                        ->name('promotions.store');

                // ✅ طباعة القائمة
                Route::get('/{id}/print', [AdministrativeOrderController::class, 'printList'])
                        ->middleware('permission:hr-administrative-orders-print')
                        ->name('print');

                // ✅ طباعة محضر الترقية والترفيع (الترفيع بس)
                Route::get('/{id}/print-protocol', [AdministrativeOrderController::class, 'printProtocol'])
                        ->middleware('permission:hr-administrative-orders-print')
                        ->name('print-protocol');

                Route::get('/{id}/print-decision', [AdministrativeOrderController::class, 'printDecision'])
                        ->middleware('permission:hr-administrative-orders-print')
                        ->name('print-decision');

                // ✅ إرسال للصادرة
                Route::get('/{id}/send-pending', [AdministrativeOrderController::class, 'sendToPendingForm'])
                        ->middleware('permission:hr-administrative-orders-send-pending')
                        ->name('send-pending-form');
                Route::post('/{id}/send-pending', [AdministrativeOrderController::class, 'sendToPending'])
                        ->middleware('permission:hr-administrative-orders-send-pending')
                        ->name('send-pending');

                // ✅ إصدار الأمر (إضافة رقم وتاريخ)
                Route::get('/{id}/issue', [AdministrativeOrderController::class, 'issueForm'])
                        ->middleware('permission:hr-administrative-orders-issue')
                        ->name('issue-form');
                Route::post('/{id}/issue', [AdministrativeOrderController::class, 'issue'])
                        ->middleware('permission:hr-administrative-orders-issue')
                        ->name('issue');

                // ✅ تنفيذ الأمر
                Route::get('/{id}/execute', [AdministrativeOrderController::class, 'executeForm'])
                        ->middleware('permission:hr-administrative-orders-execute')
                        ->name('execute-form');
                Route::post('/{id}/execute', [AdministrativeOrderController::class, 'execute'])
                        ->middleware('permission:hr-administrative-orders-execute')
                        ->name('execute');

                // ========== مراحل الترفيع ==========
                // المحضر
                Route::get('/{id}/send-to-protocol', [AdministrativeOrderController::class, 'sendToProtocolForm'])
                        ->middleware('permission:hr-administrative-orders-send-protocol')
                        ->name('send-to-protocol-form');
                Route::post('/{id}/send-to-protocol', [AdministrativeOrderController::class, 'sendToProtocol'])
                        ->middleware('permission:hr-administrative-orders-send-protocol')
                        ->name('send-to-protocol');
                Route::get('/{id}/create-protocol', [AdministrativeOrderController::class, 'createProtocolForm'])
                        ->middleware('permission:hr-administrative-orders-create-protocol')
                        ->name('create-protocol-form');
                Route::post('/{id}/create-protocol', [AdministrativeOrderController::class, 'createProtocol'])
                        ->middleware('permission:hr-administrative-orders-create-protocol')
                        ->name('create-protocol');

                // القرار
                Route::get('/{id}/send-to-decision', [AdministrativeOrderController::class, 'sendToDecisionForm'])
                        ->middleware('permission:hr-administrative-orders-send-decision')
                        ->name('send-to-decision-form');
                Route::post('/{id}/send-to-decision', [AdministrativeOrderController::class, 'sendToDecision'])
                        ->middleware('permission:hr-administrative-orders-send-decision')
                        ->name('send-to-decision');
                Route::get('/{id}/issue-decision', [AdministrativeOrderController::class, 'issueDecisionForm'])
                        ->middleware('permission:hr-administrative-orders-issue-decision')
                        ->name('issue-decision-form');
                Route::post('/{id}/issue-decision', [AdministrativeOrderController::class, 'issueDecision'])
                        ->middleware('permission:hr-administrative-orders-issue-decision')
                        ->name('issue-decision');

                // الأمر الإداري
                Route::get('/{id}/send-to-administrative-order', [AdministrativeOrderController::class, 'sendToAdministrativeOrderForm'])
                        ->middleware('permission:hr-administrative-orders-send-order')
                        ->name('send-to-administrative-order-form');
                Route::post('/{id}/send-to-administrative-order', [AdministrativeOrderController::class, 'sendToAdministrativeOrder'])
                        ->middleware('permission:hr-administrative-orders-send-order')
                        ->name('send-to-administrative-order');
                Route::get('/{id}/issue-administrative-order', [AdministrativeOrderController::class, 'issueAdministrativeOrderForm'])
                        ->middleware('permission:hr-administrative-orders-issue-order')
                        ->name('issue-administrative-order-form');
                Route::post('/{id}/issue-administrative-order', [AdministrativeOrderController::class, 'issueAdministrativeOrder'])
                        ->middleware('permission:hr-administrative-orders-issue-order')
                        ->name('issue-administrative-order');

                // حذف
                Route::delete('/{id}', [AdministrativeOrderController::class, 'destroy'])
                        ->whereNumber('id')
                        ->middleware('permission:hr-administrative-orders-delete')
                        ->name('destroy');

                // ✅ البحث
                Route::get('/search/allowances', [AdministrativeOrderController::class, 'searchAllowances'])
                        ->middleware('permission:hr-administrative-orders-search-allowances')
                        ->name('search.allowances');
                Route::get('/search/promotions', [AdministrativeOrderController::class, 'searchPromotions'])
                        ->middleware('permission:hr-administrative-orders-search-promotions')
                        ->name('search.promotions');

                // API للحصول على المستحقين
                Route::get('/api/eligible-allowances', [AdministrativeOrderController::class, 'getEligibleForAllowance'])
                        ->middleware('permission:hr-administrative-orders-api-eligible-allowances')
                        ->name('api.eligible-allowances');
                Route::get('/api/eligible-promotions', [AdministrativeOrderController::class, 'getEligibleForPromotion'])
                        ->middleware('permission:hr-administrative-orders-api-eligible-promotions')
                        ->name('api.eligible-promotions');
        });

        // ========== البحث الشامل عن الموظفين وعرض التفاصيل ==========
        Route::prefix('employee-details')->name('employee-details.')->group(function () {
                // صفحة البحث الرئيسية
                Route::get('/', [EmployeeSearchAndDetailsController::class, 'index'])
                        ->middleware('permission:hr-employee-details-index')
                        ->name('index');

                // البحث AJAX
                Route::get('/search', [EmployeeSearchAndDetailsController::class, 'search'])
                        ->middleware('permission:hr-employee-details-search')
                        ->name('search');

                // عرض تفاصيل موظف
                Route::get('/{employeeId}', [EmployeeSearchAndDetailsController::class, 'show'])
                        ->middleware('permission:hr-employee-details-show')
                        ->name('show');

                // طباعة تقرير الموظف
                Route::get('/{employeeId}/print', [EmployeeSearchAndDetailsController::class, 'print'])
                        ->middleware('permission:hr-employee-details-print')
                        ->name('print');

                // تصدير بيانات الموظف (JSON)
                Route::get('/{employeeId}/export', [EmployeeSearchAndDetailsController::class, 'export'])
                        ->middleware('permission:hr-employee-details-export')
                        ->name('export');
        });

        // ========== مسارات البحث عن الموظفين ==========
        Route::prefix('employees')->name('employees.')->group(function () {
                Route::get('/search', [EmployeeSearchController::class, 'search'])
                        ->middleware('permission:hr-employees-search')
                        ->name('search');
                Route::get('/{id}',   [EmployeeSearchController::class, 'getEmployee'])
                        ->middleware('permission:hr-employees-get')
                        ->name('get');
        });

        // ========== كتب الشكر ==========
        Route::prefix('appreciation-letters')->name('appreciation-letters.')->group(function () {
                Route::get('/', [AppreciationLetterController::class, 'index'])
                        ->middleware('permission:hr-appreciation-list')
                        ->name('index');

                // فردية
                Route::get('/create-individual',  [AppreciationLetterController::class, 'createIndividual'])
                        ->middleware('permission:hr-appreciation-create-individual')
                        ->name('create.individual');
                Route::post('/store-individual',  [AppreciationLetterController::class, 'storeIndividual'])
                        ->middleware('permission:hr-appreciation-create-individual')
                        ->name('store.individual');

                // جماعية
                Route::get('/create-collective',  [AppreciationLetterController::class, 'createCollective'])
                        ->middleware('permission:hr-appreciation-create-collective')
                        ->name('create.collective');
                Route::post('/store-collective',  [AppreciationLetterController::class, 'storeCollective'])
                        ->middleware('permission:hr-appreciation-create-collective')
                        ->name('store.collective');

                Route::get('/{id}',               [AppreciationLetterController::class, 'show'])
                        ->middleware('permission:hr-appreciation-show')
                        ->name('show');

                // ✅ إصدار الكتاب مباشرة (إضافة رقم وتاريخ) - تم حذف مرحلة الإرسال للصادرة
                Route::get('/{id}/issue', [AppreciationLetterController::class, 'issueForm'])
                        ->middleware('permission:hr-appreciation-issue')
                        ->name('issue-form');
                Route::post('/{id}/issue', [AppreciationLetterController::class, 'issue'])
                        ->middleware('permission:hr-appreciation-issue')
                        ->name('issue');

                Route::delete('/{id}',            [AppreciationLetterController::class, 'destroy'])
                        ->middleware('permission:hr-appreciation-delete')
                        ->name('destroy');
                Route::get('/employee/{employeeId}', [AppreciationLetterController::class, 'employeeLetters'])
                        ->middleware('permission:hr-appreciation-employee-letters')
                        ->name('employee');

                // ✅ كتاب شكر متأخر: معاينة وتطبيق على علاوة/ترفيع منفّذ
                Route::get('/{id}/late/{employeeId}', [AppreciationLetterController::class, 'lateForm'])
                        ->whereNumber(['id', 'employeeId'])
                        ->middleware('permission:hr-appreciation-apply-late')
                        ->name('late.form');
                Route::post('/{id}/late/{employeeId}', [AppreciationLetterController::class, 'applyLate'])
                        ->whereNumber(['id', 'employeeId'])
                        ->middleware('permission:hr-appreciation-apply-late')
                        ->name('late.apply');
        });

        // العقوبات - Penalties
        Route::prefix('penalties')->name('penalties.')->group(function () {

                // Routes الأساسية
                Route::get('/', [PenaltyController::class, 'index'])
                        ->middleware('permission:hr-penalties-list')
                        ->name('index');
                Route::get('/create', [PenaltyController::class, 'create'])
                        ->middleware('permission:hr-penalties-create')
                        ->name('create');
                Route::post('/', [PenaltyController::class, 'store'])
                        ->middleware('permission:hr-penalties-store')
                        ->name('store');
                Route::get('/{id}', [PenaltyController::class, 'show'])
                        ->middleware('permission:hr-penalties-show')
                        ->name('show');
                Route::delete('/{id}', [PenaltyController::class, 'destroy'])
                        ->middleware('permission:hr-penalties-delete')
                        ->name('destroy');

                // ✅ إلغاء عادي
                Route::get('/{id}/cancel', [PenaltyController::class, 'cancelForm'])
                        ->middleware('permission:hr-penalties-cancel')
                        ->name('cancel-form');
                Route::post('/{id}/cancel', [PenaltyController::class, 'cancel'])
                        ->middleware('permission:hr-penalties-cancel')
                        ->name('cancel');

                // ✅ إلغاء بالشكر (جديد)
                Route::get('/{id}/cancel-by-appreciation', [PenaltyController::class, 'cancelByAppreciationForm'])
                        ->middleware('permission:hr-penalties-cancel-by-appreciation')
                        ->name('cancel-by-appreciation-form');
                Route::post('/{id}/cancel-by-appreciation', [PenaltyController::class, 'cancelByAppreciation'])
                        ->middleware('permission:hr-penalties-cancel-by-appreciation')
                        ->name('cancel-by-appreciation');

                // عقوبات موظف محدد
                Route::get('/employee/{employeeId}', [PenaltyController::class, 'employeePenalties'])
                        ->middleware('permission:hr-penalties-employee')
                        ->name('employee-penalties');

                // AJAX
                Route::get('/penalty-type/{id}/info', [PenaltyController::class, 'getPenaltyTypeInfo'])
                        ->middleware('permission:hr-penalties-type-info')
                        ->name('penalty-type-info');
        });

        // ========== العلاوات والترفيعات ==========
        Route::prefix('promotions')->name('promotions.')->group(function () {
                // Dashboard
                Route::get('/dashboard', [EmployeePromotionController::class, 'dashboard'])
                        ->middleware('permission:hr-promotions-dashboard')
                        ->name('dashboard');

                // ✅ تفاصيل الموظف - استحقاق العلاوة/الترفيع
                Route::get('/employee/{employeeId}/eligibility', [EmployeePromotionController::class, 'employeeEligibility'])
                        ->middleware('permission:hr-promotions-employee-eligibility')
                        ->name('employee.eligibility');


                // العلاوة
                Route::get('/employee/{employeeId}/allowance-form', [EmployeePromotionController::class, 'showAllowanceForm'])
                        ->middleware('permission:hr-promotions-allowance-form')
                        ->name('allowance.form');

                Route::post('/employee/{employeeId}/execute-allowance', [EmployeePromotionController::class, 'grantAllowance'])
                        ->middleware('permission:hr-promotions-allowance-execute')
                        ->name('allowance.execute');

                // الترفيع
                Route::get('/employee/{employeeId}/promotion-form', [EmployeePromotionController::class, 'showPromotionForm'])
                        ->middleware('permission:hr-promotions-promotion-form')
                        ->name('promotion.form');

                Route::post('/employee/{employeeId}/execute-promotion', [EmployeePromotionController::class, 'promoteEmployee'])
                        ->middleware('permission:hr-promotions-promotion-execute')
                        ->name('promotion.execute');

                // إعادة الحساب
                Route::get('/employee/{employeeId}/recalculate-form', [EmployeePromotionController::class, 'calculationDetails'])
                        ->middleware('permission:hr-promotions-recalculate-form')
                        ->name('recalculate.form');

                Route::post('/employee/{employeeId}/recalculate', [EmployeePromotionController::class, 'recalculateEmployee'])
                        ->middleware('permission:hr-promotions-recalculate-execute')
                        ->name('recalculate.employee');

                // نموذج إعادة حساب الكل
                Route::get('/recalculate-all-form', [EmployeePromotionController::class, 'recalculateAllForm'])
                        ->middleware('permission:hr-promotions-recalculate-all-form')
                        ->name('recalculate.all.form');

                // تنفيذ إعادة حساب الكل
                Route::post('/recalculate-all', [EmployeePromotionController::class, 'recalculateAll'])
                        ->middleware('permission:hr-promotions-recalculate-all')
                        ->name('recalculate.all');

                // معالجة المستحقين (علاوات + ترفيعات أوتوماتيكياً)
                Route::get('/process-eligible-form', [EmployeePromotionController::class, 'processEligibleForm'])
                        ->middleware('permission:hr-promotions-process-eligible-form')
                        ->name('process.eligible.form');

                Route::post('/process-eligible', [EmployeePromotionController::class, 'processEligible'])
                        ->middleware('permission:hr-promotions-process-eligible')
                        ->name('process.eligible');

                // قوائم المستحقين
                Route::get('/eligible-for-allowance', [EmployeePromotionController::class, 'eligibleForAllowance'])
                        ->middleware('permission:hr-promotions-eligible-allowance')
                        ->name('eligible.allowance');

                Route::get('/eligible-for-promotion', [EmployeePromotionController::class, 'eligibleForPromotion'])
                        ->middleware('permission:hr-promotions-eligible-promotion')
                        ->name('eligible.promotion');
        });


        Route::prefix('monitor')->name('monitor.')->group(function () {

                // صفحة المراقبة الرئيسية
                Route::get('/recalculation', [RecalculationMonitorController::class, 'index'])
                        ->middleware('permission:hr-monitor-recalculation')
                        ->name('recalculation');

                // API: إحصائيات مباشرة
                Route::get('/live-stats', [RecalculationMonitorController::class, 'liveStats'])
                        ->middleware('permission:hr-monitor-live-stats')
                        ->name('live-stats');

                // إدارة Jobs الفاشلة
                Route::post('/retry-all-failed', [RecalculationMonitorController::class, 'retryAllFailed'])
                        ->middleware('permission:hr-monitor-retry-all-failed')
                        ->name('retry-all-failed');

                Route::post('/retry-failed/{id}', [RecalculationMonitorController::class, 'retryFailed'])
                        ->middleware('permission:hr-monitor-retry-failed')
                        ->name('retry-failed');

                Route::delete('/delete-all-failed', [RecalculationMonitorController::class, 'deleteAllFailed'])
                        ->middleware('permission:hr-monitor-delete-all-failed')
                        ->name('delete-all-failed');

                Route::delete('/delete-failed/{id}', [RecalculationMonitorController::class, 'deleteFailed'])
                        ->middleware('permission:hr-monitor-delete-failed')
                        ->name('delete-failed');

                // إلغاء Jobs المعلقة
                Route::post('/cancel-pending', [RecalculationMonitorController::class, 'cancelPending'])
                        ->middleware('permission:hr-monitor-cancel-pending')
                        ->name('cancel-pending');

                // عرض تفاصيل Job
                Route::get('/job/{id}/{type}', [RecalculationMonitorController::class, 'showJob'])
                        ->middleware('permission:hr-monitor-show-job')
                        ->name('show-job');

                // تنظيف Jobs القديمة
                Route::post('/cleanup', [RecalculationMonitorController::class, 'cleanup'])
                        ->middleware('permission:hr-monitor-cleanup')
                        ->name('cleanup');

                // تصدير إحصائيات
                Route::get('/export-stats', [RecalculationMonitorController::class, 'exportStats'])
                        ->middleware('permission:hr-monitor-export-stats')
                        ->name('export-stats');

                // إعادة حساب يدوية
                Route::get('/manual-recalculation', [RecalculationMonitorController::class, 'manualRecalculation'])
                        ->middleware('permission:hr-monitor-manual-recalculation')
                        ->name('manual-recalculation');

                Route::post('/manual-recalculation', [RecalculationMonitorController::class, 'executeManualRecalculation'])
                        ->middleware('permission:hr-monitor-execute-manual-recalculation')
                        ->name('execute-manual-recalculation');
        });

        // ========== احتساب الشهادة - Academic Placement ==========
        Route::prefix('academic-placement')->name('academic-placement.')->group(function () {
                // القائمة الرئيسية
                Route::get('/', [AcademicPlacementController::class, 'index'])
                        ->middleware('permission:hr-academic-placement-index')
                        ->name('index');

                // إنشاء قائمة جديدة
                Route::get('/create', [AcademicPlacementController::class, 'create'])
                        ->middleware('permission:hr-academic-placement-create')
                        ->name('create');

                Route::post('/', [AcademicPlacementController::class, 'store'])
                        ->middleware('permission:hr-academic-placement-store')
                        ->name('store');

                // عرض تفاصيل الأمر
                Route::get('/{id}', [AcademicPlacementController::class, 'show'])
                        ->middleware('permission:hr-academic-placement-show')
                        ->name('show');

                // حذف (المسودات فقط)
                Route::delete('/{id}', [AcademicPlacementController::class, 'destroy'])
                        ->middleware('permission:hr-academic-placement-destroy')
                        ->name('destroy');

                // طباعة القائمة
                Route::get('/{id}/print', [AcademicPlacementController::class, 'printList'])
                        ->middleware('permission:hr-academic-placement-print')
                        ->name('print');

                // ✅ API: البحث عن الموظفين المؤهلين
                Route::post('/get-eligible-employees', [AcademicPlacementController::class, 'getEligibleEmployees'])
                        ->middleware('permission:hr-academic-placement-eligible')
                        ->name('get-eligible-employees');

                // ✅ API: حساب العنوان الوظيفي الجديد
                Route::post('/calculate-new-job-title', [AcademicPlacementController::class, 'calculateNewJobTitle'])
                        ->middleware('permission:hr-academic-placement-eligible')
                        ->name('calculate-new-job-title');

                // ========== مراحل المحضر ==========
                Route::get('/{id}/send-to-protocol', [AcademicPlacementController::class, 'sendToProtocolForm'])
                        ->middleware('permission:hr-academic-placement-send-protocol')
                        ->name('send-to-protocol-form');

                Route::post('/{id}/send-to-protocol', [AcademicPlacementController::class, 'sendToProtocol'])
                        ->middleware('permission:hr-academic-placement-send-protocol')
                        ->name('send-to-protocol');

                Route::get('/{id}/create-protocol', [AcademicPlacementController::class, 'createProtocolForm'])
                        ->middleware('permission:hr-academic-placement-create-protocol')
                        ->name('create-protocol-form');

                Route::post('/{id}/create-protocol', [AcademicPlacementController::class, 'createProtocol'])
                        ->middleware('permission:hr-academic-placement-create-protocol')
                        ->name('create-protocol');

                // ========== مراحل القرار ==========
                Route::get('/{id}/send-to-decision', [AcademicPlacementController::class, 'sendToDecisionForm'])
                        ->middleware('permission:hr-academic-placement-send-decision')
                        ->name('send-to-decision-form');

                Route::post('/{id}/send-to-decision', [AcademicPlacementController::class, 'sendToDecision'])
                        ->middleware('permission:hr-academic-placement-send-decision')
                        ->name('send-to-decision');

                Route::get('/{id}/issue-decision', [AcademicPlacementController::class, 'issueDecisionForm'])
                        ->middleware('permission:hr-academic-placement-issue-decision')
                        ->name('issue-decision-form');

                Route::post('/{id}/issue-decision', [AcademicPlacementController::class, 'issueDecision'])
                        ->middleware('permission:hr-academic-placement-issue-decision')
                        ->name('issue-decision');

                // ========== مراحل الأمر الإداري ==========
                Route::get('/{id}/send-to-administrative-order', [AcademicPlacementController::class, 'sendToAdministrativeOrderForm'])
                        ->middleware('permission:hr-academic-placement-send-order')
                        ->name('send-to-administrative-order-form');

                Route::post('/{id}/send-to-administrative-order', [AcademicPlacementController::class, 'sendToAdministrativeOrder'])
                        ->middleware('permission:hr-academic-placement-send-order')
                        ->name('send-to-administrative-order');

                Route::get('/{id}/issue-administrative-order', [AcademicPlacementController::class, 'issueAdministrativeOrderForm'])
                        ->middleware('permission:hr-academic-placement-issue-order')
                        ->name('issue-administrative-order-form');

                Route::post('/{id}/issue-administrative-order', [AcademicPlacementController::class, 'issueAdministrativeOrder'])
                        ->middleware('permission:hr-academic-placement-issue-order')
                        ->name('issue-administrative-order');

                // ========== التنفيذ ==========
                Route::get('/{id}/execute', [AcademicPlacementController::class, 'executeForm'])
                        ->middleware('permission:hr-academic-placement-execute')
                        ->name('execute-form');

                Route::post('/{id}/execute', [AcademicPlacementController::class, 'execute'])
                        ->middleware('permission:hr-academic-placement-execute')
                        ->name('execute');
        });

        // ========== إدارة التسريع والدورات التدريبية - Acceleration Management ==========
        Route::prefix('acceleration')->name('acceleration.')->group(function () {
                // صفحة إدارة التسريع الرئيسية
                Route::get('/', [AccelerationManagementController::class, 'index'])
                        ->middleware('permission:hr-acceleration-index')
                        ->name('index');

                // تسجيل إكمال الدورة التدريبية
                Route::post('/{accelerationId}/mark-training-completed', [AccelerationManagementController::class, 'markTrainingCompleted'])
                        ->middleware('permission:hr-acceleration-mark-training')
                        ->name('mark-training-completed');

                // تنفيذ الترقية بالتسريع
                Route::post('/{accelerationId}/execute', [AccelerationManagementController::class, 'executeAcceleration'])
                        ->middleware('permission:hr-acceleration-execute')
                        ->name('execute');

                // عرض تفاصيل تسريع موظف محدد
                Route::get('/employee/{employeeId}', [AccelerationManagementController::class, 'showEmployeeAcceleration'])
                        ->middleware('permission:hr-acceleration-employee-details')
                        ->name('employee-details');

                // ✅ API: تحديث حالات الترقيات تلقائياً (للـ Cron Job)
                Route::post('/update-statuses', [AccelerationManagementController::class, 'updateEligibleStatuses'])
                        ->middleware('permission:hr-acceleration-update-statuses')
                        ->name('update-statuses');
        });

        // ========== التسريعات المستوردة - Imported Accelerations (قرار 103) - مبسطة ==========
        Route::prefix('acceleration-import')->name('acceleration-import.')->group(function () {
                // 1. القائمة الرئيسية
                Route::get('/', [AccelerationImportController::class, 'index'])
                        ->middleware('permission:hr-acceleration-index')
                        ->name('index');

                // 2. تحديث البيانات
                Route::put('/{id}', [AccelerationImportController::class, 'update'])
                        ->middleware('permission:hr-acceleration-index')
                        ->name('update');

                // 3. إنشاء أمر احتساب شهادة من السجلات المستوردة
                Route::post('/create-placement-order', [AccelerationImportController::class, 'createPlacementOrder'])
                        ->middleware('permission:hr-acceleration-execute')
                        ->name('create-placement-order');

                // 4. تحديث حالة السجلات بعد تنفيذ الأمر
                Route::post('/mark-processed/{orderId}', [AccelerationImportController::class, 'markAsProcessed'])
                        ->middleware('permission:hr-acceleration-execute')
                        ->name('mark-processed');

                // 5. حذف السجل
                Route::delete('/{id}', [AccelerationImportController::class, 'destroy'])
                        ->middleware('permission:hr-acceleration-index')
                        ->name('destroy');
        });

        // ========== الدورات التدريبية - Training Courses ==========
        Route::prefix('training-courses')->name('training-courses.')->group(function () {
                // قائمة الدورات
                Route::get('/', [TrainingCourseController::class, 'index'])
                        ->middleware('permission:hr-training-courses-index')
                        ->name('index');

                // إضافة دورة جديدة
                Route::get('/create', [TrainingCourseController::class, 'create'])
                        ->middleware('permission:hr-training-courses-create')
                        ->name('create');

                Route::post('/', [TrainingCourseController::class, 'store'])
                        ->middleware('permission:hr-training-courses-store')
                        ->name('store');

                // عرض تفاصيل دورة
                Route::get('/{id}', [TrainingCourseController::class, 'show'])
                        ->middleware('permission:hr-training-courses-show')
                        ->name('show');

                // تعديل دورة
                Route::get('/{id}/edit', [TrainingCourseController::class, 'edit'])
                        ->middleware('permission:hr-training-courses-edit')
                        ->name('edit');

                Route::put('/{id}', [TrainingCourseController::class, 'update'])
                        ->middleware('permission:hr-training-courses-update')
                        ->name('update');

                // حذف دورة
                Route::delete('/{id}', [TrainingCourseController::class, 'destroy'])
                        ->middleware('permission:hr-training-courses-destroy')
                        ->name('destroy');

                // ✅ API: تغيير حالة الدورة
                Route::post('/{id}/update-status', [TrainingCourseController::class, 'updateStatus'])
                        ->middleware('permission:hr-training-courses-update-status')
                        ->name('update-status');
        });

        // ========== استيراد الموظفين من Excel - Employee Import ==========
        Route::prefix('employee-import')->name('employee-import.')->group(function () {
                // الصفحة الرئيسية
                Route::get('/', [\App\Http\Controllers\HR\EmployeeImportController::class, 'index'])
                        ->middleware('permission:hr-employee-import-index')
                        ->name('index');

                // رفع ملف واحد
                Route::post('/upload', [\App\Http\Controllers\HR\EmployeeImportController::class, 'upload'])
                        ->middleware('permission:hr-employee-import-upload')
                        ->name('upload');

                // رفع ملفات متعددة
                Route::post('/upload-multiple', [\App\Http\Controllers\HR\EmployeeImportController::class, 'uploadMultiple'])
                        ->middleware('permission:hr-employee-import-upload')
                        ->name('upload-multiple');

                // ⚠️ قبل /{id}، وإلا "history" تنفهم كرقم سجل
                // تاريخ الاستيراد
                Route::get('/history', [\App\Http\Controllers\HR\EmployeeImportController::class, 'history'])
                        ->middleware('permission:hr-employee-import-index')
                        ->name('history');

                // حالة الاستيراد (API)
                Route::get('/status/{batchId}', [\App\Http\Controllers\HR\EmployeeImportController::class, 'status'])
                        ->middleware('permission:hr-employee-import-index')
                        ->name('status');

                // عرض تفاصيل استيراد
                Route::get('/{id}', [\App\Http\Controllers\HR\EmployeeImportController::class, 'show'])
                        ->whereNumber('id')
                        ->middleware('permission:hr-employee-import-index')
                        ->name('show');

                // تنزيل تقرير الأخطاء
                Route::get('/{id}/download-errors', [\App\Http\Controllers\HR\EmployeeImportController::class, 'downloadErrors'])
                        ->whereNumber('id')
                        ->middleware('permission:hr-employee-import-index')
                        ->name('download-errors');

                // حذف سجل
                Route::delete('/{id}', [\App\Http\Controllers\HR\EmployeeImportController::class, 'destroy'])
                        ->whereNumber('id')
                        ->middleware('permission:hr-employee-import-delete')
                        ->name('destroy');
        });

        // ========== تصحيح بيانات الموظفين - Employee Data Correction ==========
        Route::prefix('employee-data-correction')->name('employee-data-correction.')->group(function () {
                // القائمة الرئيسية
                Route::get('/', [\App\Http\Controllers\HR\EmployeeDataCorrectionController::class, 'index'])
                        ->middleware('permission:hr-employee-data-correction-index')
                        ->name('index');

                // تحديث حقل واحد (AJAX)
                Route::patch('/{employee}', [\App\Http\Controllers\HR\EmployeeDataCorrectionController::class, 'update'])
                        ->middleware('permission:hr-employee-data-correction-update')
                        ->name('update');

                // سجل التغييرات لموظف
                Route::get('/{employee}/history', [\App\Http\Controllers\HR\EmployeeDataCorrectionController::class, 'history'])
                        ->middleware('permission:hr-employee-data-correction-history')
                        ->name('history');

                // تصدير Excel
                Route::get('/export', [\App\Http\Controllers\HR\EmployeeDataCorrectionController::class, 'export'])
                        ->middleware('permission:hr-employee-data-correction-export')
                        ->name('export');

                // API: الحصول على العناوين الوظيفية حسب الدرجة
                Route::get('/job-titles-by-grade', [\App\Http\Controllers\HR\EmployeeDataCorrectionController::class, 'getJobTitlesByGrade'])
                        ->middleware('permission:hr-employee-data-correction-index')
                        ->name('job-titles-by-grade');
        });

        // ========== السلم الوظيفي - Salary Scale ==========
        Route::get('/salary-scale', [SalaryScaleController::class, 'index'])
                ->middleware('permission:hr-dashboard')
                ->name('salary-scale.index');

        // ========== إعدادات الـ HR (قيم config/hr.php من الواجهة) ==========
        Route::prefix('settings')->name('settings.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Hr\HrSettingController::class, 'edit'])
                        ->middleware('permission:hr-settings-edit')
                        ->name('edit');
                Route::put('/', [\App\Http\Controllers\Hr\HrSettingController::class, 'update'])
                        ->middleware('permission:hr-settings-update')
                        ->name('update');
                Route::post('/reset', [\App\Http\Controllers\Hr\HrSettingController::class, 'reset'])
                        ->middleware('permission:hr-settings-update')
                        ->name('reset');
        });

        // ========== المسار الوظيفي - Career Timeline (عرض فقط؛ التصويب من أوامر التصويب) ==========
        Route::prefix('career-timeline')->name('career-timeline.')->group(function () {

                // صفحة البحث عن الموظفين
                Route::get('/', [\App\Http\Controllers\HR\CareerTimelineController::class, 'index'])
                        ->middleware('permission:hr-career-timeline-index')
                        ->name('index');

                // عرض المسار الوظيفي للموظف
                Route::get('/employee/{employee}', [\App\Http\Controllers\HR\CareerTimelineController::class, 'show'])
                        ->middleware('permission:hr-career-timeline-show')
                        ->name('show');

                // ملخص المسار الوظيفي
                Route::get('/employee/{employee}/summary', [\App\Http\Controllers\HR\CareerTimelineController::class, 'summary'])
                        ->middleware('permission:hr-career-timeline-show')
                        ->name('summary');

                // عرض تفاصيل مرحلة معينة
                Route::get('/entry/{entry}', [\App\Http\Controllers\HR\CareerTimelineController::class, 'showEntry'])
                        ->middleware('permission:hr-career-timeline-show')
                        ->name('entry.show');

        });

        // ========== أوامر التصويب: تصويب تاريخ استحقاق منفّذ وزحف اللي بعده ==========
        Route::prefix('correction-orders')->name('correction-orders.')->group(function () {
                Route::get('/', [CorrectionOrderController::class, 'index'])
                        ->middleware('permission:hr-correction-orders-index')
                        ->name('index');
                // معاينة بـ ?preview=1 (تطبيق + إعادة حساب داخل transaction يتراجع)
                Route::get('/create', [CorrectionOrderController::class, 'create'])
                        ->middleware('permission:hr-correction-orders-create')
                        ->name('create');
                Route::post('/', [CorrectionOrderController::class, 'store'])
                        ->middleware('permission:hr-correction-orders-create')
                        ->name('store');
                Route::get('/{id}', [CorrectionOrderController::class, 'show'])
                        ->whereNumber('id')
                        ->middleware('permission:hr-correction-orders-show')
                        ->name('show');
                Route::put('/{id}', [CorrectionOrderController::class, 'update'])
                        ->whereNumber('id')
                        ->middleware('permission:hr-correction-orders-create')
                        ->name('update');
                // حذف = تراجع عن الأمر (التواريخ ترجع والكتب تنفك)، لآخر أمر للموظف بس
                Route::delete('/{id}', [CorrectionOrderController::class, 'destroy'])
                        ->whereNumber('id')
                        ->middleware('permission:hr-correction-orders-delete')
                        ->name('destroy');
                Route::get('/{id}/print', [CorrectionOrderController::class, 'print'])
                        ->whereNumber('id')
                        ->middleware('permission:hr-correction-orders-show')
                        ->name('print');
                Route::get('/{id}/excel', [CorrectionOrderController::class, 'excel'])
                        ->whereNumber('id')
                        ->middleware('permission:hr-correction-orders-show')
                        ->name('excel');
        });
});
