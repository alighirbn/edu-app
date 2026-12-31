<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\AdministrativeOrder;
use App\Models\HR\RecalculationLock;
use App\Services\EmployeeCalculation\AdministrativeOrderService;
use App\Services\EmployeeCalculation\AllowanceCalculationService;
use App\Services\EmployeeCalculation\PromotionCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AdministrativeOrderController extends Controller
{
    protected AdministrativeOrderService $service;

    public function __construct()
    {
        $this->service = new AdministrativeOrderService();
    }

    /**
     * عرض قائمة الأوامر الإدارية
     */
    public function index(Request $request)
    {
        $query = AdministrativeOrder::with(['details', 'creator']);

        // تصفية حسب النوع
        if ($request->has('type')) {
            if ($request->type === 'allowance') {
                $query->allowances();
            } elseif ($request->type === 'promotion') {
                $query->promotions();
            }
        }

        // تصفية حسب الحالة
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // تصفية حسب السنة
        if ($request->has('year')) {
            $query->whereYear('created_date', $request->year);
        }

        $orders = $query->orderBy('created_date', 'desc')->paginate(20);
        $statistics = $this->service->getOrdersStatistics();

        return view('hr.administrative_orders.index', compact('orders', 'statistics'));
    }

    /**
     * صفحة إنشاء قائمة علاوات جديدة (محدّث مع التحقق من Lock)
     */
    public function createAllowanceList(Request $request)
    {
        $untilDate = $this->untilDate($request);

        // ✅ التحقق من وجود عملية إعادة حساب جارية
        $activeLock = RecalculationLock::getActiveRecalculation();

        if ($activeLock) {
            // تمرير معلومات Lock للـ view
            return view('hr.administrative_orders.create_allowance')
                ->with('untilDate', $untilDate)
                ->with('activeLock', $activeLock)
                ->with('warning', 'يوجد عملية إعادة حساب قيد التنفيذ حالياً.')
                ->with('lock_info', [
                    'description' => $activeLock->description,
                    'progress' => $activeLock->progress_percentage,
                    'estimated_time' => $activeLock->estimated_time_remaining,
                ]);
        }

        return view('hr.administrative_orders.create_allowance', ['untilDate' => $untilDate]);
    }

    /**
     * صفحة إنشاء قائمة ترفيعات جديدة (محدّث مع التحقق من Lock)
     */
    public function createPromotionList(Request $request)
    {
        $untilDate = $this->untilDate($request);

        // ✅ التحقق من وجود عملية إعادة حساب جارية
        $activeLock = RecalculationLock::getActiveRecalculation();

        if ($activeLock) {
            // تمرير معلومات Lock للـ view
            return view('hr.administrative_orders.create_promotion')
                ->with('untilDate', $untilDate)
                ->with('activeLock', $activeLock)
                ->with('warning', 'يوجد عملية إعادة حساب قيد التنفيذ حالياً.')
                ->with('lock_info', [
                    'description' => $activeLock->description,
                    'progress' => $activeLock->progress_percentage,
                    'estimated_time' => $activeLock->estimated_time_remaining,
                ]);
        }

        return view('hr.administrative_orders.create_promotion', ['untilDate' => $untilDate]);
    }

    /**
     * ✅ إنشاء قائمة علاوات (محدّث مع التحقق من Lock ودعم الفلتر)
     */
    public function storeAllowanceList(Request $request)
    {
        // ✅ التحقق من وجود عملية إعادة حساب قيد التنفيذ
        if (RecalculationLock::hasActiveRecalculation()) {
            $activeLock = RecalculationLock::getActiveRecalculation();

            return redirect()->back()
                ->with('warning', 'يوجد عملية إعادة حساب قيد التنفيذ حالياً.')
                ->with('lock_info', [
                    'description' => $activeLock->description,
                    'progress' => $activeLock->progress_percentage,
                    'estimated_time' => $activeLock->estimated_time_remaining,
                ])
                ->withInput();
        }

        $employeeIds = $request->input('employee_ids');

        // ✅ إذا لم يتم اختيار موظفين محددين، تحقق من الفلتر
        if (empty($employeeIds) && $request->has('all_eligible')) {
            $filteredEmployeeIds = $request->input('filtered_employee_ids');
            $appreciationFilter = $request->input('appreciation_filter', 'all');

            // ✅ إذا كان هناك فلتر مطبق (ليس "all")، استخدم IDs المفلترة
            if ($appreciationFilter !== 'all' && !empty($filteredEmployeeIds)) {
                $employeeIds = array_map('intval', explode(',', $filteredEmployeeIds));
            }
        }

        $result = $this->service->createAllowanceOrder($employeeIds, $this->untilDate($request));

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $result['order_id'])
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ إنشاء قائمة ترفيعات (محدّث مع التحقق من Lock ودعم الفلتر)
     */
    public function storePromotionList(Request $request)
    {
        // ✅ التحقق من وجود عملية إعادة حساب قيد التنفيذ
        if (RecalculationLock::hasActiveRecalculation()) {
            $activeLock = RecalculationLock::getActiveRecalculation();

            return redirect()->back()
                ->with('warning', 'يوجد عملية إعادة حساب قيد التنفيذ حالياً.')
                ->with('lock_info', [
                    'description' => $activeLock->description,
                    'progress' => $activeLock->progress_percentage,
                    'estimated_time' => $activeLock->estimated_time_remaining,
                ])
                ->withInput();
        }

        $employeeIds = $request->input('employee_ids');

        // ✅ إذا لم يتم اختيار موظفين محددين، تحقق من الفلتر
        if (empty($employeeIds) && $request->has('all_eligible')) {
            $filteredEmployeeIds = $request->input('filtered_employee_ids');
            $appreciationFilter = $request->input('appreciation_filter', 'all');

            // ✅ إذا كان هناك فلتر مطبق (ليس "all")، استخدم IDs المفلترة
            if ($appreciationFilter !== 'all' && !empty($filteredEmployeeIds)) {
                $employeeIds = array_map('intval', explode(',', $filteredEmployeeIds));
            }
        }

        $result = $this->service->createPromotionOrder($employeeIds, $this->untilDate($request));

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $result['order_id'])
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ Dashboard لمراقبة عمليات إعادة الحساب
     */
    public function recalculationMonitor()
    {
        $activeLock = RecalculationLock::getActiveRecalculation();

        $recentLocks = RecalculationLock::where('status', '!=', 'processing')
            ->orderBy('completed_at', 'desc')
            ->limit(10)
            ->get();

        $statistics = [
            'total_completed' => RecalculationLock::where('status', 'completed')->count(),
            'total_failed' => RecalculationLock::where('status', 'failed')->count(),
            'avg_duration' => RecalculationLock::where('status', 'completed')
                ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, started_at, completed_at)) as avg_seconds')
                ->value('avg_seconds'),
        ];

        return view('hr.administrative_orders.recalculation_monitor', compact(
            'activeLock',
            'recentLocks',
            'statistics'
        ));
    }

    /**
     * ✅ API: فحص حالة إعادة الحساب
     */
    public function checkRecalculationStatus()
    {
        $activeLock = RecalculationLock::getActiveRecalculation();

        if (!$activeLock) {
            return response()->json([
                'has_active_recalculation' => false,
                'message' => 'لا يوجد عملية إعادة حساب قيد التنفيذ',
            ]);
        }

        return response()->json([
            'has_active_recalculation' => true,
            'lock' => [
                'id' => $activeLock->id,
                'description' => $activeLock->description,
                'progress_percentage' => $activeLock->progress_percentage,
                'completed_jobs' => $activeLock->completed_jobs,
                'total_jobs' => $activeLock->total_jobs,
                'total_employees' => $activeLock->total_employees,
                'started_at' => $activeLock->started_at->format('Y-m-d H:i:s'),
                'estimated_time_remaining' => $activeLock->estimated_time_remaining,
            ],
        ]);
    }

    /**
     * عرض تفاصيل الأمر الإداري
     */
    public function show($id)
    {
        $order = AdministrativeOrder::with([
            'creator',
            'issuer',
            'executor'
        ])->findOrFail($id);

        // Paginate the details instead of loading all at once
        $details = $order->details()
            ->with([
                'employee.facility',
                'employee.jobTitle',
                'employee.jobGrade'
            ])
            ->paginate(50); // عرض 50 موظف في الصفحة

        return view('hr.administrative_orders.show', compact('order', 'details'));
    }

    /**
     * ✅ طباعة الأمر الإداري
     * العلاوة: شكلية "امر علاوة 2026.docx"، الترفيع: أمر إداري م/ ترفيع يستند على القرار (print.blade.php)
     */
    public function printList($id)
    {
        $order = $this->loadOrderForPrint($id);

        return $order->order_type === 'allowance'
            ? $this->printView($order, 'allowance')
            : $this->printView($order, 'promotion');
    }

    /**
     * ✅ طباعة محضر الترقية والترفيع (شكلية "محضر ترفيع.docx")، للترفيع بس
     */
    public function printProtocol($id)
    {
        $order = $this->loadOrderForPrint($id);
        abort_unless($order->order_type === 'promotion', 404);

        return $this->printView($order, 'protocol');
    }

    /**
     * ✅ طباعة قرار الترقية والترفيع (بعد المحضر)، للترفيع بس. شكلية مبدئية بانتظار ورد القرار.
     */
    public function printDecision($id)
    {
        $order = $this->loadOrderForPrint($id);
        abort_unless($order->order_type === 'promotion', 404);

        return $this->printView($order, 'decision');
    }

    private function loadOrderForPrint($id): AdministrativeOrder
    {
        return AdministrativeOrder::with([
            'creator',
            'details' => fn ($query) => $query->orderBy('id'),
            'details.employee.jobTitle',
            'details.employee.get_academic_achievement',
            'details.employee.get_gender',
        ])->findOrFail($id);
    }

    /** $variant: allowance | promotion | protocol | decision */
    private function printView(AdministrativeOrder $order, string $variant)
    {
        $letters = $this->lettersForPrint($order);
        $previousDates = $variant === 'allowance' ? $this->previousDatesForPrint($order) : [];
        $titles = $variant === 'allowance' ? [] : $this->promotionTitlesForPrint($order);
        $courses = $variant === 'allowance' ? [] : $this->coursesForPrint($order);

        return view('hr.administrative_orders.print', compact('order', 'variant', 'letters', 'previousDates', 'titles', 'courses'));
    }

    /**
     * رموز الدورات اللي أكملها الموظف بالدرجة اللي يترفّع منها: [detail_id => 'PC1، PC2' | '']
     * - العنوان التدريسي: فارغ دائماً (معفى من الدورة).
     * - غير المنفّذ: الدورات من بداية درجته الحالية (determineGradeStartDate، نفس شرط الأهلية).
     * - المنفّذ: الدورات من بداية الدرجة القديمة (آخر ترفيع لـ from_job_grade قبل الاستحقاق) لحد تاريخ الاستحقاق.
     */
    private function coursesForPrint(AdministrativeOrder $order): array
    {
        $limits = new \App\Services\EmployeeCalculation\PromotionLimitService();
        $promotion = new \App\Services\EmployeeCalculation\PromotionCalculationService();

        $result = [];
        foreach ($order->details as $detail) {
            $employee = $detail->employee;

            if (! $employee || $limits->isTeachingTitle($employee)) {
                $result[$detail->id] = '';
                continue;
            }

            $query = $employee->completedTrainingCourses();

            if ($detail->status === 'executed') {
                $until = $detail->eligibility_date ? Carbon::parse($detail->eligibility_date) : null;
                $from = \App\Models\HR\PromotionHistory::where('employee_id', $employee->id)
                    ->where('to_job_grade', $detail->from_job_grade)
                    ->when($until, fn ($q) => $q->whereDate('promotion_date', '<', $until))
                    ->orderByDesc('promotion_date')
                    ->value('promotion_date');

                $query->when($from, fn ($q) => $q->where('employee_training_course.completion_date', '>=', Carbon::parse($from)->toDateString()))
                    ->when($until, fn ($q) => $q->where('employee_training_course.completion_date', '<=', $until->toDateString()));
            } else {
                $query->where('employee_training_course.completion_date', '>=', $promotion->determineGradeStartDate($employee)->toDateString());
            }

            $result[$detail->id] = $query->orderBy('employee_training_course.completion_date')
                ->pluck('course_code')->filter()->unique()->implode('، ');
        }

        return $result;
    }

    /**
     * تاريخ الاستحقاق القديم لكل علاوة بالأمر (= دخول المرحلة اللي قبلها): [detail_id => date|null]
     * - غير المنفّذ: career_stage_date الحالي للموظف (قبل التنفيذ).
     * - المنفّذ: period_start لحدث هذي العلاوة من ExecutedEventsService (تاريخ الحدث اللي قبله).
     */
    private function previousDatesForPrint(AdministrativeOrder $order): array
    {
        $events = new \App\Services\EmployeeCalculation\ExecutedEventsService();
        $result = [];

        foreach ($order->details as $detail) {
            $employee = $detail->employee;

            if ($detail->status !== 'executed') {
                $result[$detail->id] = $employee->career_stage_date;
                continue;
            }

            $date = $detail->eligibility_date ? Carbon::parse($detail->eligibility_date)->startOfDay() : null;
            $event = $date
                ? $events->events($employee)->first(fn ($ev) => $ev['type'] === 'allowance' && $ev['date']->equalTo($date))
                : null;

            $result[$detail->id] = $event['period_start'] ?? null;
        }

        return $result;
    }

    /**
     * العنوان الوظيفي قبل وبعد الترفيع: [detail_id => ['from' => ?string, 'to' => ?string]]
     * - المنفّذ: من حدث الترفيع بالمسار الوظيفي المربوط بالأمر (from_job_title / to_job_title).
     * - غير المنفّذ: الحالي، والقادم حسب job_title_rules (نفس القاعدة المباشرة اللي يطبّقها التنفيذ)، وإلا يبقى نفسه.
     */
    private function promotionTitlesForPrint(AdministrativeOrder $order): array
    {
        $timeline = \App\Models\Hr\EmployeeCareerTimeline::with(['fromJobTitle', 'toJobTitle'])
            ->where('administrative_order_id', $order->id)
            ->where('event_type', 'promotion')
            ->get()
            ->keyBy('employee_id');

        $result = [];
        foreach ($order->details as $detail) {
            $employee = $detail->employee;
            $event = $timeline[$detail->employee_id] ?? null;

            if ($detail->status === 'executed' && $event) {
                $result[$detail->id] = [
                    'from' => $event->fromJobTitle->job_title ?? null,
                    'to' => $event->toJobTitle->job_title ?? $event->fromJobTitle->job_title ?? null,
                ];
                continue;
            }

            $nextId = \App\Models\HR\JobTitleRule::getNextJobTitle($employee->job_title_id, $employee->job_grade_id);
            $result[$detail->id] = [
                'from' => $employee->jobTitle->job_title ?? null,
                'to' => $nextId
                    ? \App\Models\Basic\Employee\Job_Title::whereKey($nextId)->value('job_title')
                    : ($employee->jobTitle->job_title ?? null),
            ];
        }

        return $result;
    }

    /**
     * كتب الشكر اللي تقدّم كل تفصيل بالأمر: [detail_id => [['number','date','months'], ...]]
     * - المنفّذ: الكتب المسجّلة على الأمر فعلاً (appreciation_letter_usage).
     * - غير المنفّذ: نفس الكتب اللي راح يسجّلها التنفيذ (selectLettersForOrder من تاريخ الاستحقاق القديم).
     */
    private function lettersForPrint(AdministrativeOrder $order): array
    {
        $purpose = $order->order_type === 'allowance' ? 'allowance' : 'promotion';
        $appreciation = new \App\Services\EmployeeCalculation\AppreciationService();

        $recorded = \App\Models\HR\AppreciationLetterUsage::with('appreciationLetter')
            ->where('administrative_order_id', $order->id)
            ->where('used_for', $purpose)
            ->get()
            ->groupBy('employee_id');

        $result = [];
        foreach ($order->details as $detail) {
            $employee = $detail->employee;

            if ($detail->status === 'executed') {
                $result[$detail->id] = ($recorded[$detail->employee_id] ?? collect())
                    ->map(fn ($usage) => [
                        'number' => $usage->appreciationLetter->letter_number ?? '',
                        'date' => $usage->appreciationLetter->letter_date ?? null,
                        'months' => (int) $usage->months_credited,
                    ])->values()->all();
                continue;
            }

            // نفس تاريخ البداية اللي يستعمله التنفيذ (AdministrativeOrderService)
            $from = $purpose === 'allowance'
                ? ($employee->career_stage_date ?? $employee->job_grade_date ?? $employee->appointment_date)
                : (\App\Models\HR\PromotionHistory::currentGradeEntryDate($employee) ?? $employee->appointment_date);

            $result[$detail->id] = $from
                ? array_map(fn ($letter) => [
                    'number' => $letter['letter_number'],
                    'date' => $letter['letter_date'],
                    'months' => (int) $letter['credit_months'],
                ], $appreciation->selectLettersForOrder($employee, Carbon::parse($from), $purpose))
                : [];
        }

        return $result;
    }

    /**
     * ✅ صفحة إرسال للصادرة
     */
    public function sendToPendingForm($id)
    {
        $order = AdministrativeOrder::with([
            'details' => function($query) {
                $query->limit(100); // حد أقصى 100 موظف للعرض
            },
            'details.employee'
        ])->findOrFail($id);

        if (!$order->isDraft()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'الأمر ليس في حالة مسودة');
        }

        return view('hr.administrative_orders.send_pending', compact('order'));
    }

    /**
     * ✅ إرسال الأمر للصادرة
     */
    public function sendToPending($id)
    {
        $result = $this->service->sendToPending($id);

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ صفحة إصدار الأمر (إضافة رقم وتاريخ) - مبسط
     */
    public function issueForm($id)
    {
        $order = AdministrativeOrder::with([
            'details' => function($query) {
                $query->limit(100); // حد أقصى 100 موظف للعرض
            },
            'details.employee'
        ])->findOrFail($id);

        // تبسيط: السماح بالإصدار من draft أو pending مباشرة
        if (!$order->isDraft() && !$order->isPending()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'لا يمكن إصدار الأمر في هذه المرحلة');
        }

        return view('hr.administrative_orders.issue', compact('order'));
    }

    /**
     * ✅ إصدار الأمر (حفظ رقم وتاريخ)
     */
    public function issue(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'administrative_order_number' => 'required|string|max:100|unique:administrative_orders,administrative_order_number',
            'administrative_order_date' => 'required|date',
        ], [
            'administrative_order_number.unique' => 'رقم الأمر موجود مسبقاً',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->service->issueOrder(
            $id,
            $request->administrative_order_number,
            Carbon::parse($request->administrative_order_date)
        );

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message'])
            ->withInput();
    }


    /**
     * ✅ صفحة تنفيذ الأمر
     */
    public function executeForm($id)
    {
        $order = AdministrativeOrder::with([
            'details' => function($query) {
                $query->limit(100); // حد أقصى 100 موظف للعرض
            },
            'details.employee'
        ])->findOrFail($id);

        if (!$order->isIssued()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'لا يمكن تنفيذ الأمر، يجب أن يكون صادراً');
        }

        return view('hr.administrative_orders.execute', compact('order'));
    }

    /**
     * ✅ تنفيذ الأمر
     */
    public function execute(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'execution_date' => 'required|date',
            'use_queue' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $order = AdministrativeOrder::findOrFail($id);

        // ✅ منع التنفيذ المزدوج - التحقق من أن الأمر لم يتم تنفيذه مسبقاً
        if ($order->isExecuted()) {
            return redirect()->route('hr.administrative-orders.index')
                ->with('error', 'هذا الأمر تم تنفيذه مسبقاً في تاريخ ' . optional($order->execution_date)->format('Y-m-d'));
        }

        $executionDate = Carbon::parse($request->execution_date);
        // ✅ الـ Queue فقط إذا مفعّل بـ config('hr.use_queue')، وإلا التنفيذ مباشر دائماً
        $queueEnabled = (bool) config('hr.use_queue', false);
        $useQueue = $queueEnabled && $request->boolean('use_queue', true);

        // ✅ للأوامر الكبيرة (أكثر من 1000 موظف)، استخدم Queue دائماً (إذا كان مفعّلاً)
        if ($queueEnabled && $order->employee_count > 1000) {
            $useQueue = true;
        }

        if ($useQueue) {
            // 🚀 تنفيذ في الخلفية (محسّن بدون إعادة حساب منفصلة)
            \App\Jobs\ExecuteAdministrativeOrderJob::dispatch($id, $executionDate);

            return redirect()->route('hr.administrative-orders.index')
                ->with('success', 'تم إرسال الأمر للتنفيذ في الخلفية. ستتلقى إشعاراً عند الانتهاء.')
                ->with('info', 'عدد الموظفين: ' . $order->employee_count . ' - الوقت المتوقع: ' . $this->estimateExecutionTime($order->employee_count));
        }

        // ⚡ تنفيذ مباشر (للأوامر الصغيرة فقط)
        set_time_limit(600);
        ini_set('memory_limit', '1024M');

        $startTime = microtime(true);
        Log::info("بدء تنفيذ الأمر #$id مباشرة");

        $result = $this->service->executeOrder($id, $executionDate);

        $duration = round(microtime(true) - $startTime, 2);
        Log::info("انتهى تنفيذ الأمر #$id في {$duration} ثانية");

        if ($result['success']) {
            $message = $result['message'];

            if ($result['failed'] > 0) {
                $message .= ' - يوجد ' . $result['failed'] . ' موظف فشل تنفيذه';
            }

            $message .= " (المدة: {$duration} ثانية)";

            return redirect()->route('hr.administrative-orders.index')
                ->with('success', $message)
                ->with('execution_details', $result);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * تقدير الوقت المتوقع للتنفيذ
     */
    private function estimateExecutionTime(int $employeeCount): string
    {
        // تقريباً 0.5 ثانية لكل موظف
        $seconds = $employeeCount * 0.5;

        if ($seconds < 60) {
            return round($seconds) . ' ثانية';
        } elseif ($seconds < 3600) {
            return round($seconds / 60) . ' دقيقة';
        } else {
            return round($seconds / 3600, 1) . ' ساعة';
        }
    }

    /**
     * حذف أمر (المسودات فقط)
     */
    public function destroy($id)
    {
        $result = $this->service->deleteOrder($id);

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.index')
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }


    /**
     * ✅ "المستحقين لحد تاريخ" (until_date): للتحضير المسبق للقوائم. الفارغ أو الغلط = اليوم.
     */
    private function untilDate(Request $request): Carbon
    {
        $value = $request->input('until_date');

        if ($value) {
            try {
                return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
            } catch (\Throwable $e) {
                // تاريخ غير صالح: نرجع لليوم
            }
        }

        return today();
    }

    public function getEligibleForAllowance(Request $request)
    {
        try {
            $employeeIds = $request->input('employee_ids');
            $limit = $request->input('limit', 500); // افتراضياً 500 موظف للعرض

            // 📌 Log أولي — IDs المستلمة
            Log::info('Allowance Check: Received employee IDs', [
                'employee_ids' => $employeeIds,
                'limit' => $limit,
            ]);

            // ⚡⚡⚡ استدعاء واحد فقط - يرجع النتائج + العد
            $result = $this->service->getEligibleEmployeesForAllowance($employeeIds, $limit, $this->untilDate($request));
            $eligibleEmployees = $result['employees'];
            $totalCount = $result['total_count'];

            // 📌 Log — عدد الموظفين المستحقين
            Log::info('Allowance Check: Eligible employees count', [
                'showing' => $eligibleEmployees->count(),
                'total' => $totalCount,
            ]);

            // ⚡⚡⚡ تحسين الأداء: جلب عدد كتب الشكر دفعة واحدة لكل الموظفين (بدلاً من N+1 Query)
            $appreciationService = new \App\Services\EmployeeCalculation\AppreciationService();
            $appreciationCounts = $appreciationService->getUnusedLettersCountBatch($eligibleEmployees, 'allowance');

            $employees = $eligibleEmployees->map(function ($employee) use ($appreciationCounts) {
                return [
                    'id' => $employee->id,
                    'full_name' => $employee->full_name,
                    'job_number' => $employee->job_number,
                    'job_grade_id' => $employee->job_grade_id,
                    'career_stage_id' => $employee->career_stage_id,
                    'next_allowance_date' => $employee->next_allowance_date,
                    'old_salary' => $employee->nominal_salary,
                    'new_salary' => 0, // سيتم حسابه عند إنشاء القائمة
                    'appreciation_count' => $appreciationCounts[$employee->id] ?? 0, // ✅ من البيانات المحسوبة مسبقاً
                ];
            });

            return response()->json([
                'success' => true,
                'employees' => $employees,
                'employees_count' => $employees->count(),
                'total_count' => $totalCount, // العدد الإجمالي
                'showing' => $employees->count(), // العدد المعروض
                'message' => $totalCount > $employees->count()
                    ? "يتم عرض {$employees->count()} من أصل {$totalCount} موظف مستحق"
                    : "جميع الموظفين المستحقين ({$totalCount})",
            ]);
        } catch (\Exception $e) {

            // ❌ Log — الخطأ بالتفصيل
            Log::error('Allowance Check: Exception occurred', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'employees_count' => 0,
            ]);
        }
    }


    /**
     * ✅ API: الحصول على الموظفين المستحقين للترفيع (للعرض فقط - بدون حفظ)
     */
    public function getEligibleForPromotion(Request $request)
    {
        try {
            $employeeIds = $request->input('employee_ids');
            $limit = $request->input('limit', 500); // افتراضياً 500 موظف للعرض

            // 📌 Log أولي — IDs المستلمة
            Log::info('Promotion Check: Received employee IDs', [
                'employee_ids' => $employeeIds,
                'limit' => $limit,
            ]);

            // ⚡⚡⚡ استدعاء واحد فقط - يرجع النتائج + العد
            $result = $this->service->getEligibleEmployeesForPromotion($employeeIds, $limit, $this->untilDate($request));
            $eligibleEmployees = $result['employees'];
            $totalCount = $result['total_count'];
            $withTrainingCount = $result['with_training_count'];
            $withoutTrainingCount = $result['without_training_count'];

            // 📌 Log — عدد الموظفين المستحقين
            Log::info('Promotion Check: Eligible employees count', [
                'showing' => $eligibleEmployees->count(),
                'total' => $totalCount,
                'with_training' => $withTrainingCount,
                'without_training' => $withoutTrainingCount,
            ]);

            // ⚡⚡⚡ تحسين الأداء: جلب عدد كتب الشكر دفعة واحدة لكل الموظفين (بدلاً من N+1 Query)
            $appreciationService = new \App\Services\EmployeeCalculation\AppreciationService();
            $appreciationCounts = $appreciationService->getUnusedLettersCountBatch($eligibleEmployees, 'promotion');

            $employees = $eligibleEmployees->map(function ($employee) use ($appreciationCounts) {
                // 🔍 Debug للموظف الأول
                static $debugged = false;
                if (!$debugged) {
                    Log::info('Employee Debug', [
                        'id' => $employee->id,
                        'job_title_id' => $employee->job_title_id,
                        'academic_achievement_id' => $employee->academic_achievement_id,
                        'jobTitle_relation' => $employee->jobTitle ? 'exists' : 'null',
                        'jobTitle_name' => optional($employee->jobTitle)->job_title,
                        'academic_relation' => $employee->get_academic_achievement ? 'exists' : 'null',
                        'academic_name' => optional($employee->get_academic_achievement)->academic_achievement,
                    ]);
                    $debugged = true;
                }

                return [
                    'id' => $employee->id,
                    'full_name' => $employee->full_name,
                    'job_number' => $employee->job_number,
                    'job_grade_id' => $employee->job_grade_id,
                    'career_stage_id' => $employee->career_stage_id,
                    'next_promotion_date' => $employee->next_promotion_date, // ✅ محسوب مسبقاً
                    'old_salary' => $employee->nominal_salary,
                    'new_grade' => $employee->job_grade_id - 1,
                    'appreciation_count' => $appreciationCounts[$employee->id] ?? 0, // ✅ من البيانات المحسوبة مسبقاً
                    // ✅ معلومات الدورات التدريبية
                    'has_training_requirement' => $employee->has_training_requirement ?? false,
                    'training_status' => $employee->training_status ?? 'unknown',
                    'training_status_text' => $employee->training_status_text ?? '',
                    // ✅ تنبيه: ما معرّف عنوان وظيفي تالي (ما يدخل أمر الترفيع حتى يتصحح)
                    'has_next_job_title' => $employee->has_next_job_title ?? true,
                    'next_title_status_text' => $employee->next_title_status_text ?? '',
                    // ✅ الشهادة والعنوان الوظيفي
                    'academic_achievement' => optional($employee->get_academic_achievement)->academic_achievement ?? '-',
                    'job_title' => optional($employee->jobTitle)->job_title ?? '-',
                ];
            });

            return response()->json([
                'success' => true,
                'employees' => $employees,
                'employees_count' => $employees->count(),
                'total_count' => $totalCount, // العدد الإجمالي
                'with_training_count' => $withTrainingCount, // ✅ عدد المستوفين للدورات
                'without_training_count' => $withoutTrainingCount, // ✅ عدد الذين يفتقدون للدورات
                'showing' => $employees->count(), // العدد المعروض
                'message' => $totalCount > $employees->count()
                    ? "يتم عرض {$employees->count()} من أصل {$totalCount} موظف مستحق"
                    : "جميع الموظفين المستحقين ({$totalCount})",
            ]);
        } catch (\Exception $e) {
            // ❌ Log — الخطأ بالتفصيل
            Log::error('Promotion Check: Exception occurred', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'employees_count' => 0,
            ]);
        }
    }

    /**
     * ✅ البحث عن أوامر العلاوات
     */
    public function searchAllowances(Request $request)
    {
        $query = AdministrativeOrder::with(['details.employee', 'creator'])
            ->allowances();

        // البحث برقم الأمر
        if ($request->filled('order_number')) {
            $query->where('order_number', 'like', '%' . $request->order_number . '%');
        }

        // البحث بالتاريخ
        if ($request->filled('from_date')) {
            $query->whereDate('order_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('order_date', '<=', $request->to_date);
        }

        // البحث بالحالة
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->orderBy('created_date', 'desc')->paginate(20);

        return view('hr.administrative_orders.search_allowances', compact('orders'));
    }

    /**
     * ✅ البحث عن أوامر الترفيعات
     */
    public function searchPromotions(Request $request)
    {
        $query = AdministrativeOrder::with(['details.employee', 'creator'])
            ->promotions();

        // البحث برقم الأمر
        if ($request->filled('order_number')) {
            $query->where('order_number', 'like', '%' . $request->order_number . '%');
        }

        // البحث بالتاريخ
        if ($request->filled('from_date')) {
            $query->whereDate('order_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('order_date', '<=', $request->to_date);
        }

        // البحث بالحالة
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->orderBy('created_date', 'desc')->paginate(20);

        return view('hr.administrative_orders.search_promotions', compact('orders'));
    }

    // ========== مراحل الترفيع: المحضر ==========

    /**
     * ✅ صفحة إرسال للمحضر
     */
    public function sendToProtocolForm($id)
    {
        $order = AdministrativeOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        if (!$order->isDraft()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'الأمر ليس في حالة مسودة');
        }

        return view('hr.administrative_orders.send_to_protocol', compact('order'));
    }

    /**
     * ✅ إرسال الأمر للمحضر
     */
    public function sendToProtocol($id)
    {
        $result = $this->service->sendToProtocol($id);

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ صفحة إنشاء المحضر
     */
    public function createProtocolForm($id)
    {
        $order = AdministrativeOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        // تبسيط: السماح بإنشاء المحضر من حالة draft أو pending_protocol
        if (!$order->isDraft() && !$order->isPendingProtocol()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'لا يمكن إنشاء المحضر في هذه المرحلة');
        }

        return view('hr.administrative_orders.create_protocol', compact('order'));
    }

    /**
     * ✅ إنشاء المحضر
     */
    public function createProtocol(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'protocol_number' => 'required|string|max:100|unique:administrative_orders,protocol_number',
            'protocol_date' => 'required|date',
        ], [
            'protocol_number.unique' => 'رقم المحضر موجود مسبقاً',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->service->createProtocol(
            $id,
            $request->protocol_number,
            Carbon::parse($request->protocol_date)
        );

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message'])
            ->withInput();
    }

    // ========== مراحل الترفيع: القرار ==========

    /**
     * ✅ صفحة إرسال للقرار
     */
    public function sendToDecisionForm($id)
    {
        $order = AdministrativeOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        if (!$order->hasProtocol()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'يجب إنشاء المحضر أولاً');
        }

        return view('hr.administrative_orders.send_to_decision', compact('order'));
    }

    /**
     * ✅ إرسال الأمر للقرار
     */
    public function sendToDecision($id)
    {
        $result = $this->service->sendToDecision($id);

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ صفحة إصدار القرار
     */
    public function issueDecisionForm($id)
    {
        $order = AdministrativeOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        // تبسيط: السماح بإصدار القرار من حالة protocol أو pending_decision
        if (!$order->hasProtocol() || $order->hasDecision()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'لا يمكن إصدار القرار في هذه المرحلة');
        }

        return view('hr.administrative_orders.issue_decision', compact('order'));
    }

    /**
     * ✅ إصدار القرار
     */
    public function issueDecision(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'decision_number' => 'required|string|max:100|unique:administrative_orders,decision_number',
            'decision_date' => 'required|date',
        ], [
            'decision_number.unique' => 'رقم القرار موجود مسبقاً',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->service->issueDecision(
            $id,
            $request->decision_number,
            Carbon::parse($request->decision_date)
        );

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message'])
            ->withInput();
    }

    // ========== مراحل الترفيع: الأمر الإداري ==========

    /**
     * ✅ صفحة إرسال للأمر الإداري
     */
    public function sendToAdministrativeOrderForm($id)
    {
        $order = AdministrativeOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        if (!$order->hasDecision()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'يجب إصدار القرار أولاً');
        }

        return view('hr.administrative_orders.send_to_administrative_order', compact('order'));
    }

    /**
     * ✅ إرسال للأمر الإداري
     */
    public function sendToAdministrativeOrder($id)
    {
        $result = $this->service->sendToAdministrativeOrder($id);

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message']);
    }

    /**
     * ✅ صفحة إصدار الأمر الإداري
     */
    public function issueAdministrativeOrderForm($id)
    {
        $order = AdministrativeOrder::with(['details' => function($query) {
            $query->limit(100);
        }, 'details.employee'])->findOrFail($id);

        // تبسيط: السماح بإصدار الأمر من حالة decision أو pending_order
        if (!$order->hasDecision() || $order->isIssued() || $order->isExecuted()) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('error', 'لا يمكن إصدار الأمر الإداري في هذه المرحلة');
        }

        return view('hr.administrative_orders.issue_administrative_order', compact('order'));
    }

    /**
     * ✅ إصدار الأمر الإداري
     */
    public function issueAdministrativeOrder(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'administrative_order_number' => 'required|string|max:100|unique:administrative_orders,administrative_order_number',
            'administrative_order_date' => 'required|date',
        ], [
            'administrative_order_number.unique' => 'رقم الأمر الإداري موجود مسبقاً',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->service->issueAdministrativeOrder(
            $id,
            $request->administrative_order_number,
            Carbon::parse($request->administrative_order_date)
        );

        if ($result['success']) {
            return redirect()->route('hr.administrative-orders.show', $id)
                ->with('success', $result['message']);
        }

        return redirect()->back()
            ->with('error', $result['message'])
            ->withInput();
    }
}
