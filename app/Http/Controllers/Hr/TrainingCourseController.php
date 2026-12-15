<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Hr\TrainingCourse;
use Illuminate\Http\Request;

class TrainingCourseController extends Controller
{
    /**
     * عرض قائمة الدورات التدريبية
     */
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');

        $query = TrainingCourse::query();

        // فلترة حسب الحالة
        if ($status === 'active') {
            $query->where('status', 'active');
        } elseif ($status === 'inactive') {
            $query->where('status', 'inactive');
        } elseif ($status === 'completed') {
            $query->where('status', 'completed');
        }

        $courses = $query->withCount('employees')->orderBy('created_at', 'desc')->paginate(20);

        // إحصائيات
        $stats = [
            'total' => TrainingCourse::count(),
            'active' => TrainingCourse::where('status', 'active')->count(),
            'inactive' => TrainingCourse::where('status', 'inactive')->count(),
            'completed' => TrainingCourse::where('status', 'completed')->count(),
        ];

        return view('hr.training-courses.index', compact('courses', 'stats', 'status'));
    }

    /**
     * عرض صفحة إضافة دورة جديدة
     */
    public function create()
    {
        return view('hr.training-courses.create');
    }

    /**
     * حفظ دورة جديدة
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_name' => 'required|string|max:255',
            'course_code' => 'required|string|max:255|unique:training_courses,course_code',
            'description' => 'nullable|string',
            'duration_hours' => 'nullable|integer|min:1',
            'provider' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:active,inactive,completed',
            'employee_ids' => 'nullable|array',
            'employee_ids.*' => 'exists:employees,id',
            'completion_date' => 'nullable|date',
            'completion_dates' => 'nullable|array',
            'completion_dates.*' => 'nullable|date',
        ], [
            'course_name.required' => 'اسم الدورة مطلوب',
            'course_code.required' => 'رمز الدورة مطلوب',
            'course_code.unique' => 'رمز الدورة موجود مسبقاً',
            'duration_hours.min' => 'مدة الدورة يجب أن تكون على الأقل ساعة واحدة',
            'end_date.after_or_equal' => 'تاريخ الانتهاء يجب أن يكون بعد أو يساوي تاريخ البدء',
            'status.required' => 'حالة الدورة مطلوبة',
            'employee_ids.array' => 'صيغة قائمة الموظفين غير صحيحة',
            'employee_ids.*.exists' => 'أحد الموظفين المختارين غير موجود',
        ]);

        $course = TrainingCourse::create($validated);

        // ربط الموظفين بالدورة
        $this->syncEmployees($course, $validated);

        return redirect()->route('hr.training-courses.index')
            ->with('success', 'تم إضافة الدورة التدريبية بنجاح');
    }

    /**
     * عرض تفاصيل دورة محددة
     */
    public function show($id)
    {
        $course = TrainingCourse::with(['employees.jobTitle', 'accelerations.employee'])->findOrFail($id);

        $employees = $course->employees->sortBy('full_name')->values();

        return view('hr.training-courses.show', compact('course', 'employees'));
    }

    /**
     * عرض صفحة تعديل دورة
     */
    public function edit($id)
    {
        $course = TrainingCourse::with('employees.jobTitle')->findOrFail($id);

        // الموظفون الحاليون بتاريخ إتمام كل واحد (يعرضهم سكربت المشاركين)
        $initialEmployees = $course->employees->map(fn ($employee) => [
            'id' => $employee->id,
            'name' => $employee->full_name,
            'jobNumber' => $employee->job_number ?? 'غير محدد',
            'jobTitle' => $employee->jobTitle?->job_title ?? 'غير محدد',
            'completionDate' => $employee->pivot->completion_date
                ? \Carbon\Carbon::parse($employee->pivot->completion_date)->format('Y-m-d')
                : '',
        ])->values();

        return view('hr.training-courses.edit', compact('course', 'initialEmployees'));
    }

    /**
     * تحديث بيانات دورة
     */
    public function update(Request $request, $id)
    {
        $course = TrainingCourse::findOrFail($id);

        $validated = $request->validate([
            'course_name' => 'required|string|max:255',
            'course_code' => 'required|string|max:255|unique:training_courses,course_code,' . $id,
            'description' => 'nullable|string',
            'duration_hours' => 'nullable|integer|min:1',
            'provider' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:active,inactive,completed',
            'employee_ids' => 'nullable|array',
            'employee_ids.*' => 'exists:employees,id',
            'completion_date' => 'nullable|date',
            'completion_dates' => 'nullable|array',
            'completion_dates.*' => 'nullable|date',
        ], [
            'course_name.required' => 'اسم الدورة مطلوب',
            'course_code.required' => 'رمز الدورة مطلوب',
            'course_code.unique' => 'رمز الدورة موجود مسبقاً',
            'duration_hours.min' => 'مدة الدورة يجب أن تكون على الأقل ساعة واحدة',
            'end_date.after_or_equal' => 'تاريخ الانتهاء يجب أن يكون بعد أو يساوي تاريخ البدء',
            'status.required' => 'حالة الدورة مطلوبة',
            'employee_ids.array' => 'صيغة قائمة الموظفين غير صحيحة',
            'employee_ids.*.exists' => 'أحد الموظفين المختارين غير موجود',
        ]);

        $course->update($validated);

        // تحديث الموظفين المرتبطين (إضافة، حذف، تاريخ إتمام كل موظف)
        $this->syncEmployees($course, $validated);

        return redirect()->route('hr.training-courses.index')
            ->with('success', 'تم تحديث الدورة التدريبية بنجاح');
    }

    /**
     * حذف دورة
     */
    public function destroy($id)
    {
        $course = TrainingCourse::findOrFail($id);

        // الدورة المستعملة بتسريع (احتساب شهادة) ما تنحذف
        if ($course->accelerations()->count() > 0) {
            return redirect()->back()
                ->with('error', 'لا يمكن حذف الدورة لأنها مستعملة بتسريع موظفين (احتساب الشهادة)');
        }

        // سجلات الموظفين بالدورة (employee_training_course) تنحذف وياها (cascade)
        $course->delete();

        return redirect()->route('hr.training-courses.index')
            ->with('success', 'تم حذف الدورة التدريبية بنجاح');
    }

    /**
     * ربط الموظفين بالدورة: كل موظف بتاريخ إتمامه (completion_dates[id])، وإذا ما إله تاريخ
     * ياخذ التاريخ الافتراضي completion_date. الموظف اللي ما بالقائمة ينشال من الدورة.
     * التاريخ يأثر بس على أهلية الترفيع (شرط الدورة)، مو على التواريخ المخزونة، فما يحتاج إعادة حساب.
     */
    protected function syncEmployees(TrainingCourse $course, array $validated): void
    {
        $defaultDate = $validated['completion_date'] ?? null;
        $dates = $validated['completion_dates'] ?? [];

        $syncData = [];
        foreach ($validated['employee_ids'] ?? [] as $employeeId) {
            $syncData[$employeeId] = [
                'completion_date' => array_key_exists($employeeId, $dates) ? ($dates[$employeeId] ?: null) : $defaultDate,
            ];
        }

        $course->employees()->sync($syncData);
    }

    /**
     * تغيير حالة الدورة
     */
    public function updateStatus(Request $request, $id)
    {
        $course = TrainingCourse::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:active,inactive,completed',
        ]);

        $course->update(['status' => $validated['status']]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث حالة الدورة بنجاح'
        ]);
    }
}
