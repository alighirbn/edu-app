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

        $courses = $query->orderBy('created_at', 'desc')->paginate(20);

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
        if (!empty($validated['employee_ids'])) {
            $syncData = [];
            $completionDate = $validated['completion_date'] ?? null;

            foreach ($validated['employee_ids'] as $employeeId) {
                $syncData[$employeeId] = ['completion_date' => $completionDate];
            }

            $course->employees()->sync($syncData);
        }

        return redirect()->route('hr.training-courses.index')
            ->with('success', 'تم إضافة الدورة التدريبية بنجاح');
    }

    /**
     * عرض تفاصيل دورة محددة
     */
    public function show($id)
    {
        $course = TrainingCourse::with('accelerations.employee')->findOrFail($id);

        return view('hr.training-courses.show', compact('course'));
    }

    /**
     * عرض صفحة تعديل دورة
     */
    public function edit($id)
    {
        $course = TrainingCourse::with('employees')->findOrFail($id);

        return view('hr.training-courses.edit', compact('course'));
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

        // تحديث الموظفين المرتبطين
        if (isset($validated['employee_ids'])) {
            $syncData = [];
            $completionDate = $validated['completion_date'] ?? null;

            foreach ($validated['employee_ids'] as $employeeId) {
                $syncData[$employeeId] = ['completion_date' => $completionDate];
            }

            $course->employees()->sync($syncData);
        } else {
            $course->employees()->sync([]);
        }

        return redirect()->route('hr.training-courses.index')
            ->with('success', 'تم تحديث الدورة التدريبية بنجاح');
    }

    /**
     * حذف دورة
     */
    public function destroy($id)
    {
        $course = TrainingCourse::findOrFail($id);

        // التحقق من عدم وجود موظفين مسجلين في الدورة
        if ($course->accelerations()->count() > 0) {
            return redirect()->back()
                ->with('error', 'لا يمكن حذف الدورة لأن هناك موظفين مسجلين فيها');
        }

        $course->delete();

        return redirect()->route('hr.training-courses.index')
            ->with('success', 'تم حذف الدورة التدريبية بنجاح');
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
