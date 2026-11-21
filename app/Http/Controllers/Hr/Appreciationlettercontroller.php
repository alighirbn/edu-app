<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\HR\AppreciationLetter;
use App\Services\EmployeeCalculation\AppreciationService;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class AppreciationLetterController extends Controller
{
    protected AppreciationService $service;
    protected EmployeeRecalculationService $recalculationService;

    public function __construct()
    {
        $this->service = new AppreciationService();
        $this->recalculationService = new EmployeeRecalculationService();
    }

    /**
     * ⚡ عرض قائمة كتب الشكر (محسّن - حقول محددة + pagination)
     */
    public function index(Request $request)
    {
        // ⚡ تحديد الحقول المطلوبة فقط لتقليل البيانات المنقولة
        $query = AppreciationLetter::select([
                'id',
                'title',
                'letter_number',
                'letter_date',
                'year',
                'type',
                'letter_category',
                'created_at'
            ])
            ->withCount('employees'); // ⚡ عدد الموظفين بدلاً من جلبهم جميعاً

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('year')) {
            $query->where('year', $request->year);
        }

        $letters = $query->orderBy('letter_date', 'desc')->paginate(20);

        return view('hr.appreciation_letters.index', compact('letters'));
    }

    /**
     * ⚡ عرض صفحة إضافة كتاب شكر فردي (محسّن مع Cache)
     */
    public function createIndividual(Request $request)
    {
        // ⚡ Cache للموظفين لمدة ساعة (بيانات نسبياً ثابتة)
        $employees = Cache::remember('employees_list_for_appreciation', 3600, function () {
            return Employee::select('id', 'full_name', 'job_number')
                ->orderBy('full_name')
                ->get();
        });

        // إذا تم تمرير employee_id، جلب بيانات الموظف
        $preselectedEmployee = null;
        if ($request->has('employee_id')) {
            $preselectedEmployee = Employee::select('id', 'full_name', 'job_number', 'job_title_id')
                ->with('get_job_title:id,job_title')
                ->find($request->employee_id);
        }

        return view('hr.appreciation_letters.create_individual', compact('employees', 'preselectedEmployee'));
    }

    /**
     * ✅ حفظ كتاب شكر فردي (محدّث)
     */
    public function storeIndividual(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'           => 'required|string|max:255',
            // ✅ إزالة required من letter_number و letter_date - سيُضافان عند الإصدار
            'year'            => 'required|integer',
            'letter_category' => 'required|in:regular,prime_minister',
            'employee_ids'    => 'required|array|min:1',
            'employee_ids.*'  => 'exists:employees,id',
            'notes'           => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // ⚡ إنشاء كتاب الشكر كمسودة
        $letter = $this->service->createIndividualLetter(
            $request->only(['title', 'year', 'letter_category', 'notes']),
            $request->employee_ids
        );

        // ملاحظة: لا نعيد حساب الموظفين الآن، سيتم ذلك عند الإصدار النهائي

        return redirect()->route('hr.appreciation-letters.show', $letter->id)
            ->with('success', 'تم حفظ كتاب الشكر كمسودة بنجاح. يمكنك الآن إصداره مباشرة.');
    }

    /**
     * ⚡ عرض صفحة إضافة كتاب شكر جماعي (محسّن مع Cache)
     */
    public function createCollective()
    {
        // ⚡ Cache للبيانات الثابتة لمدة 24 ساعة
        // استخدام all() لتجنب مشاكل أسماء الأعمدة المختلفة بين الجداول
        $job_titles = Cache::remember('job_titles_lookup', 86400, fn() =>
            \App\Models\Basic\Employee\Job_Title::all()
        );

        $facilities = Cache::remember('facilities_lookup', 86400, fn() =>
            \App\Models\Basic\Facility\Facility::all()
        );

        $employment_types = Cache::remember('employment_types_lookup', 86400, fn() =>
            \App\Models\Basic\Employee\Employment_Type::all()
        );

        $job_grades = Cache::remember('job_grades_lookup', 86400, fn() =>
            \App\Models\Basic\Employee\Job_Grade::all()
        );

        $genders = Cache::remember('genders_lookup', 86400, fn() =>
            \App\Models\Basic\Employee\Gender::all()
        );

        $contract_types = Cache::remember('contract_types_lookup', 86400, fn() =>
            \App\Models\Basic\Employee\Contract_Type::all()
        );

        return view('hr.appreciation_letters.create_collective', compact(
            'job_titles',
            'facilities',
            'employment_types',
            'job_grades',
            'genders',
            'contract_types'
        ));
    }

    /**
     * ✅ حفظ كتاب شكر جماعي (محدّث - معالجة خلفية)
     */
    public function storeCollective(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'           => 'required|string|max:255',
            // ✅ إزالة required من letter_number و letter_date - سيُضافان عند الإصدار
            'year'            => 'required|integer',
            'letter_category' => 'required|in:regular,prime_minister',
            'criteria'        => 'required|array|min:1',
            'criteria.*.type' => 'required|in:all,job_title,facility,employment_type,job_grade,gender,contract_type',
            'criteria.*.value' => 'nullable',
            'notes'           => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $letter = $this->service->createCollectiveLetter(
            $request->only(['title', 'year', 'letter_category', 'notes']),
            $request->criteria
        );

        // ملاحظة: لا نعيد حساب الموظفين الآن، سيتم ذلك عند الإصدار النهائي

        return redirect()->route('hr.appreciation-letters.show', $letter->id)
            ->with('success', 'تم إضافة كتاب الشكر الجماعي كمسودة بنجاح. يمكنك الآن إصداره مباشرة.');
    }

    /**
     * ⚡ عرض تفاصيل كتاب شكر (محسّن - حقول محددة + pagination للموظفين)
     */
    public function show($id)
    {
        $letter = AppreciationLetter::with([
            // ⚡ جلب المعايير فقط للكتب الجماعية
            'criteria',
        ])->findOrFail($id);

        // ⚡ pagination للموظفين بدلاً من جلبهم جميعاً (للكتب الفردية الكبيرة)
        if ($letter->type === 'individual') {
            $employees = $letter->employees()
                ->select(['employees.id', 'employees.full_name', 'employees.job_number'])
                ->paginate(50);
        } else {
            $employees = null; // للكتب الجماعية نعرض المعايير فقط
        }

        return view('hr.appreciation_letters.show', compact('letter', 'employees'));
    }

    /**
     * ⚡ حذف كتاب شكر (محسّن - جلب IDs فقط)
     */
    public function destroy($id)
    {
        // ⚡ جلب IDs فقط بدلاً من كل البيانات
        $letter = AppreciationLetter::select('id', 'type')->findOrFail($id);

        // ✅ التحقق من عدم استخدام الكتاب قبل الحذف (قيد إداري وقانوني)
        $usageCount = $letter->usages()->count();

        if ($usageCount > 0) {
            return redirect()->route('hr.appreciation-letters.index')
                ->with('error', 'لا يمكن حذف كتاب الشكر لأنه مستخدم في سجلات الموظفين (' . $usageCount . ' استخدام). الحذف غير مسموح لأسباب إدارية وقانونية.');
        }

        // حفظ معرفات الموظفين المتأثرين قبل الحذف
        $affectedEmployeeIds = [];

        if ($letter->type === 'individual') {
            // ⚡ كتاب فردي - جلب IDs فقط
            $affectedEmployeeIds = $letter->employees()->pluck('employee_id')->toArray();
            // حذف السجلات المحورية
            $letter->employees()->detach();
        }

        // حذف المعايير (للكتب الجماعية)
        $letter->criteria()->delete();

        // حذف الكتاب
        $letter->delete();

        // ✅ إعادة حساب تواريخ الاستحقاق في الخلفية
        if ($letter->type === 'individual' && !empty($affectedEmployeeIds)) {
            // كتاب فردي - إعادة حساب الموظفين المحددين فقط
            $result = $this->recalculationService->recalculateSpecificEmployees(
                $affectedEmployeeIds,
                async: true
            );
            $message = 'تم حذف كتاب الشكر بنجاح. ' . ($result['message'] ?? '');
        } else {
            // كتاب جماعي - إعادة حساب الكل
            $result = $this->recalculationService->recalculateAllEmployees(
                reason: "delete_letter:{$id}",
                async: true
            );
            $message = 'تم حذف كتاب الشكر بنجاح. ' . $result['message'];
        }

        return redirect()->route('hr.appreciation-letters.index')
            ->with('success', $message);
    }

    /**
     * عرض كتب شكر موظف محدد
     */
    public function employeeLetters($employeeId, Request $request)
    {
        $employee = Employee::findOrFail($employeeId);

        $year    = $request->get('year', now()->year);
        $purpose = $request->get('purpose', 'allowance');

        // ✅ تحويل السنة إلى تاريخ بداية تلك السنة
        $fromDate = \Carbon\Carbon::createFromDate($year, 1, 1);
        $letters = $this->service->getEmployeeAppreciationLetters($employee, $fromDate, $purpose);

        $effectiveMonths = $this->service->calculateAdvancementMonthsForYear(
            $employee,
            $year,
            $purpose,
            true
        );

        // ✅ الكتب الصادرة غير المستعملة وتاريخها قبل المرحلة الحالية = متأخرة (تعود لحدث منفّذ)
        $late = new \App\Services\EmployeeCalculation\LateAppreciationLetterService();
        $lateStatuses = collect($letters)
            ->filter(fn ($letter) => ($letter['status'] ?? null) === 'issued' && empty($letter['usage']['is_used']))
            ->mapWithKeys(fn ($letter) => [$letter['id'] => $late->plan($employee, AppreciationLetter::find($letter['id']))])
            ->filter(fn ($plan) => in_array($plan['status'], ['applicable', 'over_cap'], true));

        return view('hr.appreciation_letters.employee_letters', compact(
            'employee',
            'letters',
            'year',
            'effectiveMonths',
            'lateStatuses'
        ));
    }

    /**
     * ⚡ عرض صفحة إصدار الكتاب
     */
    public function issueForm($id)
    {
        $letter = AppreciationLetter::findOrFail($id);

        // التحقق من أن الكتاب في حالة مسودة
        if (!$letter->isDraft()) {
            return redirect()->route('hr.appreciation-letters.show', $letter->id)
                ->with('error', 'لا يمكن إصدار هذا الكتاب. الحالة الحالية: ' . $letter->status);
        }

        // جلب أول 100 موظف فقط للعرض
        if ($letter->type === 'individual') {
            $letter->load(['employees' => function ($query) {
                $query->select('employees.id', 'employees.full_name', 'employees.job_number')
                    ->limit(100);
            }]);
        }

        return view('hr.appreciation_letters.issue', compact('letter'));
    }

    /**
     * ⚡ إصدار الكتاب (إضافة رقم وتاريخ)
     */
    public function issue($id, Request $request)
    {
        $letter = AppreciationLetter::findOrFail($id);

        // التحقق من أن الكتاب في حالة مسودة
        if (!$letter->isDraft()) {
            return redirect()->route('hr.appreciation-letters.show', $letter->id)
                ->with('error', 'لا يمكن إصدار هذا الكتاب. الحالة الحالية: ' . $letter->status);
        }

        // التحقق من وجود موظفين
        if ($letter->type === 'individual') {
            $employeeCount = $letter->employees()->count();
            if ($employeeCount === 0) {
                return redirect()->back()
                    ->with('error', 'لا يمكن إصدار كتاب شكر فارغ (لا يحتوي على موظفين)');
            }
        }

        $validator = Validator::make($request->all(), [
            'letter_number' => 'required|string|max:100',
            'letter_date'   => 'required|date',
        ], [
            'letter_number.required' => 'رقم الكتاب مطلوب',
            'letter_date.required'   => 'تاريخ الكتاب مطلوب',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // إصدار الكتاب
        $letter->issue($request->letter_number, $request->letter_date);

        // ✅ إعادة حساب الموظفين المتأثرين
        if ($letter->type === 'individual') {
            $employeeIds = $letter->employees()->pluck('employee_id')->toArray();
            $result = $this->recalculationService->recalculateSpecificEmployees(
                $employeeIds,
                async: true
            );
            $message = 'تم إصدار كتاب الشكر بنجاح. ' . ($result['message'] ?? '');

            // ✅ تنبيه: الكتاب يعود لعلاوة/ترفيع منفّذ لبعض الموظفين (ما ينحسب تلقائياً، يحتاج تطبيق)
            $late = new \App\Services\EmployeeCalculation\LateAppreciationLetterService();
            $letter->refresh();
            $lateNames = Employee::whereIn('id', $employeeIds)->get()
                ->filter(fn ($employee) => $late->plan($employee, $letter)['status'] === 'applicable')
                ->pluck('full_name');
            if ($lateNames->isNotEmpty()) {
                $message .= ' ⚠️ الكتاب يعود لعلاوة أو ترفيع منفّذ لـ: ' . $lateNames->implode('، ')
                    . '. طبّقه من صفحة كتب الشكر لكل موظف (زر "تطبيق على حدث سابق").';
            }
        } else {
            $result = $this->recalculationService->recalculateAllEmployees(
                reason: "issue_letter:{$id}",
                async: true
            );
            $message = 'تم إصدار كتاب الشكر بنجاح. ' . $result['message'];
        }

        return redirect()->route('hr.appreciation-letters.show', $letter->id)
            ->with('success', $message);
    }

    /**
     * كتاب شكر متأخر: معاينة الأثر على العلاوات/الترفيعات المنفّذة قبل التطبيق
     */
    public function lateForm($id, $employeeId)
    {
        $letter = AppreciationLetter::findOrFail($id);
        $employee = Employee::findOrFail($employeeId);
        $plan = (new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->plan($employee, $letter);

        return view('hr.appreciation_letters.late', compact('letter', 'employee', 'plan'));
    }

    /**
     * كتاب شكر متأخر: التطبيق (يزيح الحدث وكل اللي بعده ويعيد الحساب)
     */
    public function applyLate(Request $request, $id, $employeeId)
    {
        $validated = $request->validate([
            'order_number' => 'nullable|string|max:100',
            'order_date' => 'nullable|date',
        ]);

        $letter = AppreciationLetter::findOrFail($id);
        $employee = Employee::findOrFail($employeeId);

        $result = (new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->apply(
            $employee,
            $letter,
            auth()->id(),
            $validated['order_number'] ?? null,
            $validated['order_date'] ?? null
        );

        // نجح التطبيق: انخلق أمر تصويب، فنفتحه للطباعة
        if ($result['success'] && auth()->user()->can('hr-correction-orders-show')) {
            return redirect()->route('hr.correction-orders.show', $result['correction_order_id'])
                ->with('success', $result['message']);
        }

        return redirect()->route('hr.appreciation-letters.employee', [
            'employeeId' => $employee->id,
            'year' => \Carbon\Carbon::parse($letter->letter_date)->year,
        ])->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}
