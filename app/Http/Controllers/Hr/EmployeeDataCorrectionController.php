<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Job_Grade;
use App\Models\Basic\Employee\Career_Stage;
use App\Models\Basic\Employee\Job_Title;
use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\HR\EmployeeDataCorrection;
use App\Models\HR\JobTitleRule;
use App\Models\Financial\Salary_Scale;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EmployeeDataCorrectionController extends Controller
{
    /**
     * الحقول القابلة للتعديل
     */
    protected array $editableFields = [
        'job_grade_id',
        'career_stage_id',
        'job_title_id',
        'academic_achievement_id',
        'is_certificate_matching',
        'experience_years',
        'appointment_date',
        'job_grade_date',
        'career_stage_date',
        'nominal_salary',
    ];

    /**
     * الحقول التي تتطلب إعادة حساب
     */
    protected array $fieldsRequiringRecalculation = [
        'job_grade_id',
        'career_stage_id',
        'job_grade_date',
        'career_stage_date',
        'nominal_salary',
        // حد ترفيع الدبلوم: سنوات الخدمة من التعيين، والمطابقة، والخبرة (بدون تعيين)
        'appointment_date',
        'academic_achievement_id',
        'is_certificate_matching',
        'experience_years',
        'job_title_id',
    ];

    /**
     * عرض صفحة تصحيح البيانات
     */
    public function index(Request $request)
    {
        // جلب بيانات القوائم المنسدلة
        $jobGrades = Job_Grade::orderBy('id')->get();
        $careerStages = Career_Stage::orderBy('id')->get();
        $jobTitles = Job_Title::orderBy('job_title')->get();
        $academicAchievements = Academic_Achievement::orderBy('id')->get();

        // بناء Query للموظفين
        $query = Employee::with([
            'get_job_grade',
            'get_career_stage',
            'get_job_title',
            'get_academic_achievement',
        ]);

        // فلترة بالبحث
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('job_number', 'like', "%{$search}%");
            });
        }

        // فلترة بالدرجة
        if ($request->filled('job_grade_id')) {
            $query->where('job_grade_id', $request->job_grade_id);
        }

        // الترتيب والصفحات
        $employees = $query->orderBy('job_number')->paginate(50)->withQueryString();

        return view('hr.employee-data-correction.index', compact(
            'employees',
            'jobGrades',
            'careerStages',
            'jobTitles',
            'academicAchievements'
        ));
    }

    /**
     * تحديث حقل واحد (AJAX)
     */
    public function update(Request $request, Employee $employee)
    {
        $field = $request->input('field');
        $value = $request->input('value');

        // التحقق من صحة الحقل
        if (!in_array($field, $this->editableFields)) {
            return response()->json([
                'success' => false,
                'message' => 'الحقل غير مسموح بتعديله',
            ], 400);
        }

        // التحقق من البيانات حسب نوع الحقل
        $validated = $this->validateField($field, $value);
        if ($validated !== true) {
            return response()->json([
                'success' => false,
                'message' => $validated,
            ], 400);
        }

        try {
            DB::beginTransaction();

            // حفظ القيمة القديمة
            $oldValue = $employee->{$field};

            // تحديث الحقل
            $employee->{$field} = $value;

            // إذا تم تغيير الدرجة أو المرحلة، حدّث الراتب تلقائياً
            $salaryUpdated = false;
            $newSalary = null;
            $oldSalary = null;

            if (in_array($field, ['job_grade_id', 'career_stage_id'])) {
                $jobGradeId = $field === 'job_grade_id' ? $value : $employee->job_grade_id;
                $careerStageId = $field === 'career_stage_id' ? $value : $employee->career_stage_id;

                if ($jobGradeId && $careerStageId) {
                    $salaryScale = Salary_Scale::where('job_grade_id', $jobGradeId)
                        ->where('career_stage_id', $careerStageId)
                        ->first();

                    if ($salaryScale) {
                        $oldSalary = $employee->nominal_salary;
                        $newSalary = $salaryScale->salary;
                        $employee->nominal_salary = $newSalary;
                        $salaryUpdated = true;
                    }
                }
            }

            $employee->save();

            // تسجيل التغيير في سجل التصحيحات
            EmployeeDataCorrection::logChange(
                $employee->id,
                auth()->id(),
                $field,
                $oldValue,
                $value,
                $request->input('notes')
            );

            // تسجيل تغيير الراتب أيضاً إذا تم تحديثه
            if ($salaryUpdated && $oldSalary !== $newSalary) {
                EmployeeDataCorrection::logChange(
                    $employee->id,
                    auth()->id(),
                    'nominal_salary',
                    $oldSalary,
                    $newSalary,
                    'تحديث تلقائي بسبب تغيير ' . ($field === 'job_grade_id' ? 'الدرجة' : 'المرحلة')
                );
            }

            // إعادة حساب التواريخ إذا لزم الأمر
            $recalculated = false;
            if (in_array($field, $this->fieldsRequiringRecalculation)) {
                $recalculationService = new EmployeeRecalculationService();
                $result = $recalculationService->recalculateSingleEmployee($employee->id);
                $recalculated = $result['success'] ?? false;

                // إعادة تحميل الموظف للحصول على التواريخ المحدثة
                $employee->refresh();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم التحديث بنجاح',
                'recalculated' => $recalculated,
                'salary_updated' => $salaryUpdated,
                'updated_data' => [
                    'next_allowance_date' => $employee->next_allowance_date?->format('Y-m-d'),
                    'next_promotion_date' => $employee->next_promotion_date?->format('Y-m-d'),
                    'total_appreciation_months' => $employee->total_appreciation_months,
                    'nominal_salary' => $employee->nominal_salary,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في تحديث بيانات الموظف: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء التحديث: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * عرض سجل التغييرات لموظف محدد
     */
    public function history(Employee $employee)
    {
        $corrections = EmployeeDataCorrection::getEmployeeHistory($employee->id);

        return response()->json([
            'success' => true,
            'employee' => [
                'id' => $employee->id,
                'full_name' => $employee->full_name,
                'job_number' => $employee->job_number,
            ],
            'corrections' => $corrections->map(function ($correction) {
                return [
                    'id' => $correction->id,
                    'field_name' => $correction->field_name,
                    'field_label' => $correction->field_label,
                    'old_value' => $correction->old_value,
                    'new_value' => $correction->new_value,
                    'notes' => $correction->notes,
                    'user_name' => $correction->user?->name ?? 'غير معروف',
                    'created_at' => $correction->created_at->format('Y-m-d H:i'),
                ];
            }),
        ]);
    }

    /**
     * تصدير البيانات إلى Excel
     */
    public function export(Request $request)
    {
        // TODO: تنفيذ التصدير
        return response()->json([
            'success' => false,
            'message' => 'سيتم إضافة هذه الميزة لاحقاً',
        ]);
    }

    /**
     * الحصول على العناوين الوظيفية حسب الدرجة (AJAX)
     */
    public function getJobTitlesByGrade(Request $request)
    {
        $jobGradeId = $request->input('job_grade_id');

        if (!$jobGradeId) {
            // إرجاع كل العناوين إذا لم يتم تحديد درجة
            $jobTitles = Job_Title::orderBy('job_title')->pluck('job_title', 'id');
            return response()->json(['success' => true, 'job_titles' => $jobTitles]);
        }

        // جلب العناوين الوظيفية المرتبطة بالدرجة من جدول القواعد
        $jobTitleIds = JobTitleRule::where('job_grade_id', $jobGradeId)
            ->where('is_active', true)
            ->pluck('job_title_id')
            ->unique();

        if ($jobTitleIds->isEmpty()) {
            // إذا لم توجد قواعد، إرجاع كل العناوين
            $jobTitles = Job_Title::orderBy('job_title')->pluck('job_title', 'id');
        } else {
            $jobTitles = Job_Title::whereIn('id', $jobTitleIds)
                ->orderBy('job_title')
                ->pluck('job_title', 'id');
        }

        return response()->json([
            'success' => true,
            'job_titles' => $jobTitles
        ]);
    }

    /**
     * التحقق من صحة قيمة الحقل
     */
    protected function validateField(string $field, $value): bool|string
    {
        switch ($field) {
            case 'job_grade_id':
                if (!Job_Grade::find($value)) {
                    return 'الدرجة غير موجودة';
                }
                break;

            case 'career_stage_id':
                if (!Career_Stage::find($value)) {
                    return 'المرحلة غير موجودة';
                }
                break;

            case 'job_title_id':
                if (!Job_Title::find($value)) {
                    return 'العنوان الوظيفي غير موجود';
                }
                break;

            case 'academic_achievement_id':
                if (!Academic_Achievement::find($value)) {
                    return 'الشهادة غير موجودة';
                }
                break;

            case 'is_certificate_matching':
                if (!in_array($value, [0, 1, '0', '1', true, false, 'true', 'false'])) {
                    return 'قيمة غير صحيحة';
                }
                break;

            case 'experience_years':
                if (!is_numeric($value) || $value < 0) {
                    return 'سنوات الخبرة يجب أن تكون رقماً موجباً';
                }
                break;

            case 'appointment_date':
            case 'job_grade_date':
            case 'career_stage_date':
                if ($value && !strtotime($value)) {
                    return 'التاريخ غير صحيح';
                }
                break;

            case 'nominal_salary':
                if (!is_numeric($value) || $value < 0) {
                    return 'الراتب يجب أن يكون رقماً موجباً';
                }
                break;
        }

        return true;
    }
}
