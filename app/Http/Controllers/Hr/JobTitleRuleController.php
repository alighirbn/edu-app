<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\JobTitleRule;
use App\Models\Basic\Employee\Job_Title;
use App\Models\Basic\Employee\Job_Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class JobTitleRuleController extends Controller
{
    /**
     * عرض قائمة قواعد العناوين الوظيفية
     */
    public function index(Request $request)
    {
        $query = JobTitleRule::with(['currentJobTitle', 'nextJobTitle']);

        // فلترة حسب التصنيف
        if ($request->filled('job_category')) {
            $query->where('job_category', $request->job_category);
        }

        // فلترة حسب الدرجة
        if ($request->filled('job_grade_id')) {
            $query->where('job_grade_id', $request->job_grade_id);
        }

        // فلترة حسب الحالة
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        $rules = $query->orderBy('job_category')
            ->orderBy('job_grade_id', 'desc')
            ->paginate(20);

        // للفلاتر
        $categories = JobTitleRule::distinct()
            ->whereNotNull('job_category')
            ->pluck('job_category');

        $jobGrades = Job_Grade::all();

        return view('hr.job_title_rules.index', compact('rules', 'categories', 'jobGrades'));
    }

    /**
     * نموذج إضافة قاعدة جديدة
     */
    public function create()
    {
        $jobTitles = Job_Title::all();
        $jobGrades = Job_Grade::all();

        return view('hr.job_title_rules.create', compact('jobTitles', 'jobGrades'));
    }

    /**
     * حفظ قاعدة جديدة
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'job_title_id' => 'required|exists:job_title,id',
            'job_grade_id' => 'required|integer|min:1|max:10',
            'next_job_title_id' => 'nullable|exists:job_title,id',
            'job_category' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // التحقق من عدم وجود قاعدة مكررة
        $exists = JobTitleRule::where('job_title_id', $request->job_title_id)
            ->where('job_grade_id', $request->job_grade_id)
            ->exists();

        if ($exists) {
            return redirect()->back()
                ->withErrors(['job_title_id' => 'هذه القاعدة موجودة بالفعل'])
                ->withInput();
        }

        JobTitleRule::create($request->all());

        return redirect()->route('hr.job-title-rules.index')
            ->with('success', 'تم إضافة القاعدة بنجاح');
    }

    /**
     * ✅ عرض تفاصيل قاعدة
     */
    public function show($id)
    {
        $rule = JobTitleRule::with(['currentJobTitle', 'nextJobTitle'])->findOrFail($id);

        // ✅ الحصول على مسار الترفيع الكامل
        $promotionPath = JobTitleRule::getPromotionPath($rule->job_title_id);

        return view('hr.job_title_rules.show', compact('rule', 'promotionPath'));
    }

    /**
     * ✅ نموذج تعديل قاعدة
     */
    public function edit($id)
    {
        $rule = JobTitleRule::with(['currentJobTitle', 'nextJobTitle'])->findOrFail($id);
        $jobTitles = Job_Title::all();
        $jobGrades = Job_Grade::all();

        return view('hr.job_title_rules.edit', compact('rule', 'jobTitles', 'jobGrades'));
    }

    /**
     * تحديث قاعدة
     */
    public function update(Request $request, $id)
    {
        $rule = JobTitleRule::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'job_title_id' => 'required|exists:job_title,id',
            'job_grade_id' => 'required|integer|min:1|max:10',
            'next_job_title_id' => 'nullable|exists:job_title,id',
            'job_category' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // التحقق من عدم وجود قاعدة مكررة (باستثناء القاعدة الحالية)
        $exists = JobTitleRule::where('job_title_id', $request->job_title_id)
            ->where('job_grade_id', $request->job_grade_id)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return redirect()->back()
                ->withErrors(['job_title_id' => 'هذه القاعدة موجودة بالفعل'])
                ->withInput();
        }

        $rule->update($request->all());

        return redirect()->route('hr.job-title-rules.index')
            ->with('success', 'تم تحديث القاعدة بنجاح');
    }

    /**
     * حذف قاعدة
     */
    public function destroy($id)
    {
        $rule = JobTitleRule::findOrFail($id);
        $rule->delete();

        return redirect()->route('hr.job-title-rules.index')
            ->with('success', 'تم حذف القاعدة بنجاح');
    }

    /**
     * عرض مسار الترفيع لعنوان وظيفي معين
     */
    public function showPromotionPath($jobTitleId)
    {
        $jobTitle = Job_Title::findOrFail($jobTitleId);
        $path = JobTitleRule::getPromotionPath($jobTitleId);

        return view('hr.job_title_rules.promotion_path', compact('jobTitle', 'path'));
    }

    /**
     * ✅ API: الحصول على العنوان الوظيفي التالي
     */
    public function getNextJobTitle(Request $request)
    {
        $jobTitleId = $request->input('job_title_id');
        $jobGradeId = $request->input('job_grade_id');

        if (!$jobTitleId || !$jobGradeId) {
            return response()->json([
                'success' => false,
                'message' => 'يجب تحديد العنوان الوظيفي والدرجة',
            ], 400);
        }

        $nextJobTitleId = JobTitleRule::getNextJobTitle($jobTitleId, $jobGradeId);

        if (!$nextJobTitleId) {
            return response()->json([
                'success' => false,
                'message' => 'لا توجد قاعدة لهذا العنوان الوظيفي والدرجة',
                'next_job_title_id' => null,
            ]);
        }

        $nextJobTitle = Job_Title::find($nextJobTitleId);

        return response()->json([
            'success' => true,
            'next_job_title_id' => $nextJobTitleId,
            // ✅ استخدام الحقل الصحيح
            'next_job_title_name' => $nextJobTitle?->job_title,
        ]);
    }

    /**
     * إحصائيات قواعد العناوين
     */
    public function statistics()
    {
        $stats = [
            'total_rules' => JobTitleRule::count(),
            'active_rules' => JobTitleRule::active()->count(),
            'categories' => JobTitleRule::distinct()
                ->whereNotNull('job_category')
                ->pluck('job_category')
                ->count(),
            'by_category' => JobTitleRule::selectRaw('job_category, COUNT(*) as count')
                ->whereNotNull('job_category')
                ->groupBy('job_category')
                ->get(),
        ];

        return view('hr.job_title_rules.statistics', compact('stats'));
    }
}
