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

class JobCategoryController extends Controller
{
    /**
     * عرض قائمة الفئات الوظيفية
     */
    public function index()
    {
        $categories = JobCategory::withCount('jobTitles')
            ->ordered()
            ->paginate(20);

        return view('hr.job_categories.index', compact('categories'));
    }

    /**
     * نموذج إضافة فئة جديدة مع مسمياتها
     */
    public function create()
    {
        $jobGrades = Job_Grade::all();
        return view('hr.job_categories.create', compact('jobGrades'));
    }

    /**
     * ✅ حفظ فئة جديدة مع مسمياتها بشكل تلقائي
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_name' => 'required|string|max:100|unique:job_categories,category_name',
            'category_name_en' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'job_grade_id' => 'required|integer|min:1|max:10',

            // المسميات الوظيفية (نص مفصول بأسطر جديدة)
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
            ]);

            // 2. معالجة المسميات الوظيفية
            $jobTitlesText = $request->job_titles;

            // تقسيم النص إلى أسطر وتنظيفها
            $jobTitleLines = array_filter(
                array_map('trim', explode("\n", $jobTitlesText)),
                fn($line) => !empty($line)
            );

            if (empty($jobTitleLines)) {
                throw new \Exception('لم يتم إدخال أي مسميات وظيفية');
            }

            // 3. إنشاء المسميات الوظيفية والقواعد
            $previousJobTitleId = null;

            foreach ($jobTitleLines as $index => $titleName) {
                // إنشاء المسمى الوظيفي
                $jobTitle = Job_Title::create([
                    'job_title' => $titleName,
                    'job_category_id' => $category->id,
                    'next_job_title_id' => null, // سيتم تحديثه لاحقاً
                    'job_grade_id' => $request->job_grade_id,
                ]);

                // إنشاء القاعدة
                JobTitleRule::create([
                    'job_title_id' => $jobTitle->id,
                    'job_grade_id' => $request->job_grade_id,
                    'next_job_title_id' => null, // سيتم تحديثه لاحقاً
                    'job_category' => $request->category_name,
                    'is_active' => true,
                ]);

                // 4. ربط المسمى السابق بالحالي
                if ($previousJobTitleId) {
                    // تحديث المسمى السابق
                    Job_Title::where('id', $previousJobTitleId)
                        ->update(['next_job_title_id' => $jobTitle->id]);

                    // تحديث القاعدة السابقة
                    JobTitleRule::where('job_title_id', $previousJobTitleId)
                        ->where('job_grade_id', $request->job_grade_id)
                        ->update(['next_job_title_id' => $jobTitle->id]);
                }

                $previousJobTitleId = $jobTitle->id;
            }

            DB::commit();

            return redirect()->route('hr.job-categories.index')
                ->with('success', "تم إضافة الفئة '{$category->category_name}' مع " . count($jobTitleLines) . " مسمى وظيفي بنجاح");
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->withErrors(['error' => 'حدث خطأ: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * عرض تفاصيل فئة مع مسمياتها
     */
    public function show($id)
    {
        $category = JobCategory::with('jobTitles')->findOrFail($id);

        // الحصول على مسار الترفيع لكل مسمى
        $jobTitlesWithPath = $category->jobTitles->map(function ($jobTitle) {
            return [
                'job_title' => $jobTitle,
                'rules' => JobTitleRule::where('job_title_id', $jobTitle->id)->get(),
            ];
        });

        return view('hr.job_categories.show', compact('category', 'jobTitlesWithPath'));
    }

    /**
     * نموذج تعديل فئة
     */
    public function edit($id)
    {
        $category = JobCategory::with('jobTitles')->findOrFail($id);
        $jobGrades = Job_Grade::all();

        return view('hr.job_categories.edit', compact('category', 'jobGrades'));
    }

    /**
     * تحديث فئة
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

        $category->update($request->all());

        return redirect()->route('hr.job-categories.index')
            ->with('success', 'تم تحديث الفئة بنجاح');
    }

    /**
     * حذف فئة (مع حذف المسميات والقواعد)
     */
    public function destroy($id)
    {
        $category = JobCategory::findOrFail($id);

        DB::beginTransaction();

        try {
            // حذف القواعد المرتبطة
            foreach ($category->jobTitles as $jobTitle) {
                JobTitleRule::where('job_title_id', $jobTitle->id)->delete();
            }

            // حذف المسميات
            $category->jobTitles()->delete();

            // حذف الفئة
            $category->delete();

            DB::commit();

            return redirect()->route('hr.job-categories.index')
                ->with('success', 'تم حذف الفئة بنجاح');
        } catch (\Exception $e) {
            DB::rollBack();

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
            'insert_position' => 'required|in:start,end', // في البداية أو النهاية
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            // معالجة المسميات الجديدة
            $jobTitleLines = array_filter(
                array_map('trim', explode("\n", $request->job_titles)),
                fn($line) => !empty($line)
            );

            if ($request->insert_position == 'start') {
                // الإضافة في البداية
                $this->addJobTitlesAtStart($category, $jobTitleLines, $request->job_grade_id);
            } else {
                // الإضافة في النهاية
                $this->addJobTitlesAtEnd($category, $jobTitleLines, $request->job_grade_id);
            }

            DB::commit();

            return redirect()->route('hr.job-categories.show', $category->id)
                ->with('success', 'تم إضافة المسميات الجديدة بنجاح');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->withErrors(['error' => 'حدث خطأ: ' . $e->getMessage()]);
        }
    }

    /**
     * إضافة مسميات في بداية المسار
     */
    private function addJobTitlesAtStart($category, $jobTitleLines, $jobGradeId)
    {
        $firstExistingJobTitle = $category->jobTitles()->first();
        $previousJobTitleId = null;

        foreach ($jobTitleLines as $titleName) {
            $jobTitle = Job_Title::create([
                'job_title' => $titleName,
                'job_category_id' => $category->id,
                'next_job_title_id' => null,
                'job_grade_id' => $jobGradeId,
            ]);

            JobTitleRule::create([
                'job_title_id' => $jobTitle->id,
                'job_grade_id' => $jobGradeId,
                'next_job_title_id' => null,
                'job_category' => $category->category_name,
                'is_active' => true,
            ]);

            if ($previousJobTitleId) {
                Job_Title::where('id', $previousJobTitleId)
                    ->update(['next_job_title_id' => $jobTitle->id]);

                JobTitleRule::where('job_title_id', $previousJobTitleId)
                    ->where('job_grade_id', $jobGradeId)
                    ->update(['next_job_title_id' => $jobTitle->id]);
            }

            $previousJobTitleId = $jobTitle->id;
        }

        // ربط آخر مسمى جديد بأول مسمى موجود
        if ($previousJobTitleId && $firstExistingJobTitle) {
            Job_Title::where('id', $previousJobTitleId)
                ->update(['next_job_title_id' => $firstExistingJobTitle->id]);

            JobTitleRule::where('job_title_id', $previousJobTitleId)
                ->where('job_grade_id', $jobGradeId)
                ->update(['next_job_title_id' => $firstExistingJobTitle->id]);
        }
    }

    /**
     * إضافة مسميات في نهاية المسار
     */
    private function addJobTitlesAtEnd($category, $jobTitleLines, $jobGradeId)
    {
        // البحث عن آخر مسمى (الذي next_job_title_id = null)
        $lastJobTitle = $category->jobTitles()
            ->whereNull('next_job_title_id')
            ->first();

        $previousJobTitleId = $lastJobTitle?->id;

        foreach ($jobTitleLines as $titleName) {
            $jobTitle = Job_Title::create([
                'job_title' => $titleName,
                'job_category_id' => $category->id,
                'next_job_title_id' => null,
                'job_grade_id' => $jobGradeId,
            ]);

            JobTitleRule::create([
                'job_title_id' => $jobTitle->id,
                'job_grade_id' => $jobGradeId,
                'next_job_title_id' => null,
                'job_category' => $category->category_name,
                'is_active' => true,
            ]);

            if ($previousJobTitleId) {
                Job_Title::where('id', $previousJobTitleId)
                    ->update(['next_job_title_id' => $jobTitle->id]);

                JobTitleRule::where('job_title_id', $previousJobTitleId)
                    ->where('job_grade_id', $jobGradeId)
                    ->update(['next_job_title_id' => $jobTitle->id]);
            }

            $previousJobTitleId = $jobTitle->id;
        }
    }
}
