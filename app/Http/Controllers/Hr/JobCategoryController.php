<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\JobCategory;
use App\Models\HR\JobTitleRule;
use App\Models\Basic\Employee\Job_Title;
use App\Models\Basic\Employee\Job_Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class JobCategoryController extends Controller
{
    /**
     * ✅ عرض قائمة الفئات الوظيفية مع إحصائيات
     */
    public function index()
    {
        $categories = JobCategory::withCount('jobTitles')
            ->with(['jobTitles' => function ($query) {
                $query->orderBy('job_grade_id', 'desc');
            }])
            ->ordered()
            ->paginate(20);

        return view('hr.job_categories.index', compact('categories'));
    }

    /**
     * ✅ نموذج إضافة فئة جديدة مع مسمياتها
     */
    public function create()
    {
        $jobGrades = Job_Grade::all();
        return view('hr.job_categories.create', compact('jobGrades'));
    }

    /**
     * ✅ حفظ فئة جديدة مع مسمياتها والقواعد بشكل مترابط
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_name' => 'required|string|max:100|unique:job_categories,category_name',
            'category_name_en' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'job_grade_id' => 'required|integer|min:1|max:10',
            'job_titles' => 'required|string',
        ], [
            'category_name.required' => 'يجب إدخال اسم الفئة',
            'category_name.unique' => 'هذه الفئة موجودة مسبقاً',
            'job_grade_id.required' => 'يجب اختيار الدرجة الوظيفية',
            'job_titles.required' => 'يجب إدخال المسميات الوظيفية',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            // 1. إنشاء الفئة الوظيفية
            $category = JobCategory::create([
                'category_name' => $request->category_name,
                'category_name_en' => $request->category_name_en,
                'description' => $request->description,
                'sort_order' => JobCategory::max('sort_order') + 1,
                'is_active' => true,
                'is_teaching' => $request->boolean('is_teaching'),
            ]);

            // 2. معالجة المسميات الوظيفية
            $jobTitleLines = $this->parseJobTitles($request->job_titles);

            if (empty($jobTitleLines)) {
                throw new \Exception('لم يتم إدخال أي مسميات وظيفية صالحة');
            }

            // 3. إنشاء المسميات والقواعد بترتيب متسلسل مع الربط الكامل
            $createdTitles = $this->createJobTitlesWithRules(
                $category,
                $jobTitleLines,
                $request->job_grade_id
            );

            DB::commit();

            // تسجيل في Log
            Log::info('تم إنشاء فئة وظيفية جديدة', [
                'category_id' => $category->id,
                'category_name' => $category->category_name,
                'titles_count' => count($createdTitles),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('hr.job-categories.index')
                ->with('success', "✅ تم إضافة الفئة '{$category->category_name}' مع " . count($createdTitles) . " مسمى وظيفي و" . count($createdTitles) . " قاعدة بنجاح");
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('خطأ في إنشاء فئة وظيفية', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->withErrors(['error' => 'حدث خطأ: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * ✅ عرض تفاصيل فئة مع مسمياتها وإحصائيات كاملة
     */
    public function show($id)
    {
        $category = JobCategory::with([
            'jobTitles' => function ($query) {
                $query->orderBy('job_grade_id', 'desc');
            }
        ])->findOrFail($id);

        // الحصول على مسار الترفيع لكل مسمى مع القواعد
        $jobTitlesWithPath = $category->jobTitles->map(function ($jobTitle) {
            return [
                'job_title' => $jobTitle,
                'rules' => JobTitleRule::where('job_title_id', $jobTitle->id)->get(),
            ];
        });

        // ✅ إحصائيات القواعد للفئة
        $rulesStats = JobTitleRule::getCategoryStatistics($category->id);

        return view('hr.job_categories.show', compact('category', 'jobTitlesWithPath', 'rulesStats'));
    }

    /**
     * ✅ نموذج تعديل فئة
     */
    public function edit($id)
    {
        $category = JobCategory::with('jobTitles')->findOrFail($id);
        $jobGrades = Job_Grade::all();

        return view('hr.job_categories.edit', compact('category', 'jobGrades'));
    }

    /**
     * ✅ تحديث فئة
     */
    public function update(Request $request, $id)
    {
        $category = JobCategory::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'category_name' => 'required|string|max:100|unique:job_categories,category_name,' . $id,
            'category_name_en' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $oldName = $category->category_name;
            $wasTeaching = (bool) $category->is_teaching;
            $category->update(array_merge($request->except('is_teaching'), ['is_teaching' => $request->boolean('is_teaching')]));

            // تغيير "عنوان تدريسي" يغيّر حد الترفيع لموظفي عناوين الفئة: إعادة حسابهم
            if ($wasTeaching !== (bool) $category->is_teaching) {
                $employeeIds = \App\Models\Basic\Employee\Employee::whereIn('job_title_id', $category->jobTitles()->pluck('id'))->pluck('id')->all();
                if ($employeeIds) {
                    (new \App\Services\EmployeeCalculation\EmployeeRecalculationService())->dispatchRecalculationJobs($employeeIds, 'job_category_teaching_changed');
                }
            }

            // ✅ تحديث job_category في القواعد المرتبطة (للتوافق مع البيانات القديمة)
            if ($request->filled('category_name') && $oldName !== $request->category_name) {
                JobTitleRule::where('job_category_id', $category->id)
                    ->update(['job_category' => $request->category_name]);
            }

            DB::commit();

            Log::info('تم تحديث فئة وظيفية', [
                'category_id' => $category->id,
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('hr.job-categories.index')
                ->with('success', '✅ تم تحديث الفئة بنجاح');
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('خطأ في تحديث فئة وظيفية', [
                'category_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withErrors(['error' => 'حدث خطأ أثناء التحديث'])
                ->withInput();
        }
    }

    /**
     * ✅ حذف فئة (مع حذف المسميات والقواعد بالتسلسل الصحيح)
     */
    public function destroy($id)
    {
        $category = JobCategory::findOrFail($id);

        DB::beginTransaction();

        try {
            $categoryName = $category->category_name;
            $titlesCount = $category->jobTitles->count();

            // 1. حذف القواعد المرتبطة بالفئة
            JobTitleRule::where('job_category_id', $category->id)->delete();

            // 2. حذف المسميات المرتبطة بالفئة
            $category->jobTitles()->delete();

            // 3. حذف الفئة
            $category->delete();

            DB::commit();

            Log::info('تم حذف فئة وظيفية', [
                'category_name' => $categoryName,
                'titles_deleted' => $titlesCount,
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('hr.job-categories.index')
                ->with('success', "✅ تم حذف الفئة '$categoryName' و$titlesCount مسمى وظيفي بنجاح");
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('خطأ في حذف فئة وظيفية', [
                'category_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withErrors(['error' => 'حدث خطأ أثناء الحذف: ' . $e->getMessage()]);
        }
    }

    /**
     * ✅ إضافة مسميات جديدة لفئة موجودة
     */
    public function addJobTitles(Request $request, $id)
    {
        $category = JobCategory::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'job_titles' => 'required|string',
            'job_grade_id' => 'required|integer|min:1|max:10',
            'insert_position' => 'required|in:start,end',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $jobTitleLines = $this->parseJobTitles($request->job_titles);

            if (empty($jobTitleLines)) {
                throw new \Exception('لم يتم إدخال أي مسميات وظيفية صالحة');
            }

            if ($request->insert_position == 'start') {
                $this->addJobTitlesAtStart($category, $jobTitleLines, $request->job_grade_id);
            } else {
                $this->addJobTitlesAtEnd($category, $jobTitleLines, $request->job_grade_id);
            }

            DB::commit();

            return redirect()->route('hr.job-categories.show', $category->id)
                ->with('success', '✅ تم إضافة ' . count($jobTitleLines) . ' مسمى جديد بنجاح');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->withErrors(['error' => 'حدث خطأ: ' . $e->getMessage()]);
        }
    }

    /**
     * ✅ Helper: تحليل نص المسميات الوظيفية
     */
    private function parseJobTitles(string $jobTitlesText): array
    {
        return array_filter(
            array_map('trim', explode("\n", $jobTitlesText)),
            fn($line) => !empty($line)
        );
    }

    /**
     * ✅ Helper: إنشاء المسميات الوظيفية مع القواعد مع الربط الكامل
     */
    private function createJobTitlesWithRules(JobCategory $category, array $jobTitleLines, int $jobGradeId): array
    {
        $createdTitles = [];
        $previousJobTitleId = null;
        $currentGrade = $jobGradeId;

        foreach ($jobTitleLines as $index => $titleName) {
            // إنشاء المسمى الوظيفي مع ربطه بالفئة
            $jobTitle = Job_Title::create([
                'job_title' => $titleName,
                'job_category_id' => $category->id,  // ✅ ربط بالفئة
                'next_job_title_id' => null,
                'job_grade_id' => $currentGrade,
            ]);

            // إنشاء القاعدة مع الربط الكامل
            JobTitleRule::create([
                'job_category_id' => $category->id,  // ✅ ربط بالفئة
                'job_title_id' => $jobTitle->id,
                'job_grade_id' => $currentGrade,
                'next_job_title_id' => null,
                'job_category' => $category->category_name,  // للتوافق
                'is_active' => true,
                'notes' => "تم الإنشاء تلقائياً للفئة: {$category->category_name}",
            ]);

            // ربط المسمى السابق بالحالي
            if ($previousJobTitleId) {
                Job_Title::where('id', $previousJobTitleId)
                    ->update(['next_job_title_id' => $jobTitle->id]);

                JobTitleRule::where('job_title_id', $previousJobTitleId)
                    ->where('job_grade_id', $currentGrade + 1)
                    ->where('job_category_id', $category->id)  // ✅ استخدام job_category_id
                    ->update(['next_job_title_id' => $jobTitle->id]);
            }

            $createdTitles[] = [
                'id' => $jobTitle->id,
                'title' => $titleName,
                'grade' => $currentGrade,
            ];

            $previousJobTitleId = $jobTitle->id;
            $currentGrade--; // تقليل الدرجة لكل مسمى تالي
        }

        return $createdTitles;
    }

    /**
     * ✅ Helper: إضافة مسميات في بداية المسار
     */
    private function addJobTitlesAtStart(JobCategory $category, array $jobTitleLines, int $jobGradeId): void
    {
        $firstExistingJobTitle = $category->jobTitles()
            ->orderBy('job_grade_id', 'desc')
            ->first();

        $previousJobTitleId = null;
        $currentGrade = $jobGradeId;

        foreach ($jobTitleLines as $titleName) {
            $jobTitle = Job_Title::create([
                'job_title' => $titleName,
                'job_category_id' => $category->id,  // ✅ ربط بالفئة
                'next_job_title_id' => null,
                'job_grade_id' => $currentGrade,
            ]);

            JobTitleRule::create([
                'job_category_id' => $category->id,  // ✅ ربط بالفئة
                'job_title_id' => $jobTitle->id,
                'job_grade_id' => $currentGrade,
                'next_job_title_id' => null,
                'job_category' => $category->category_name,
                'is_active' => true,
            ]);

            if ($previousJobTitleId) {
                Job_Title::where('id', $previousJobTitleId)->update(['next_job_title_id' => $jobTitle->id]);

                JobTitleRule::where('job_title_id', $previousJobTitleId)
                    ->where('job_category_id', $category->id)  // ✅ استخدام job_category_id
                    ->update(['next_job_title_id' => $jobTitle->id]);
            }

            $previousJobTitleId = $jobTitle->id;
            $currentGrade--;
        }

        // ربط آخر مسمى جديد بأول مسمى موجود
        if ($previousJobTitleId && $firstExistingJobTitle) {
            Job_Title::where('id', $previousJobTitleId)
                ->update(['next_job_title_id' => $firstExistingJobTitle->id]);

            JobTitleRule::where('job_title_id', $previousJobTitleId)
                ->where('job_category_id', $category->id)  // ✅ استخدام job_category_id
                ->update(['next_job_title_id' => $firstExistingJobTitle->id]);
        }
    }

    /**
     * ✅ Helper: إضافة مسميات في نهاية المسار
     */
    private function addJobTitlesAtEnd(JobCategory $category, array $jobTitleLines, int $jobGradeId): void
    {
        $lastJobTitle = $category->jobTitles()
            ->whereNull('next_job_title_id')
            ->first();

        $previousJobTitleId = $lastJobTitle?->id;
        $currentGrade = $lastJobTitle ? $lastJobTitle->job_grade_id - 1 : $jobGradeId;

        foreach ($jobTitleLines as $titleName) {
            $jobTitle = Job_Title::create([
                'job_title' => $titleName,
                'job_category_id' => $category->id,  // ✅ ربط بالفئة
                'next_job_title_id' => null,
                'job_grade_id' => $currentGrade,
            ]);

            JobTitleRule::create([
                'job_category_id' => $category->id,  // ✅ ربط بالفئة
                'job_title_id' => $jobTitle->id,
                'job_grade_id' => $currentGrade,
                'next_job_title_id' => null,
                'job_category' => $category->category_name,
                'is_active' => true,
            ]);

            if ($previousJobTitleId) {
                Job_Title::where('id', $previousJobTitleId)->update(['next_job_title_id' => $jobTitle->id]);

                JobTitleRule::where('job_title_id', $previousJobTitleId)
                    ->where('job_category_id', $category->id)  // ✅ استخدام job_category_id
                    ->update(['next_job_title_id' => $jobTitle->id]);
            }

            $previousJobTitleId = $jobTitle->id;
            $currentGrade--;
        }
    }

    /**
     * ✅ API: الحصول على إحصائيات فئة معينة
     */
    public function getStatistics($id)
    {
        $category = JobCategory::findOrFail($id);
        $stats = $category->getStatistics();
        $rulesStats = JobTitleRule::getCategoryStatistics($id);

        return response()->json([
            'success' => true,
            'statistics' => array_merge($stats, ['rules' => $rulesStats]),
        ]);
    }

    /**
     * ✅ API: التحقق من صحة مسار الترفيع
     */
    public function validatePath($id)
    {
        $category = JobCategory::findOrFail($id);
        $categoryValidation = $category->validatePromotionPath();
        $rulesValidation = JobTitleRule::validateCategoryPath($id);

        return response()->json([
            'success' => true,
            'validation' => [
                'category' => $categoryValidation,
                'rules' => $rulesValidation,
            ],
        ]);
    }
}
