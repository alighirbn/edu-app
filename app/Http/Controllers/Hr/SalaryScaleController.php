<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Financial\Salary_Scale;
use App\Models\Basic\Employee\Job_Grade;
use App\Models\Basic\Employee\Career_Stage;
use App\Models\HR\JobGradeRule;
use Illuminate\Http\Request;

class SalaryScaleController extends Controller
{
    /**
     * عرض السلم الوظيفي
     */
    public function index()
    {
        // جلب جميع الدرجات الوظيفية
        $jobGrades = Job_Grade::orderBy('id', 'asc')->get();

        // جلب جميع المراحل الوظيفية
        $careerStages = Career_Stage::orderBy('id', 'asc')->get();

        // جلب سلم الرواتب مع العلاقات
        $salaryScales = Salary_Scale::with(['get_job_grade', 'get_career_stage'])
            ->orderBy('job_grade_id', 'desc')
            ->orderBy('career_stage_id', 'asc')
            ->get();

        // تنظيم البيانات في مصفوفة ثنائية الأبعاد [درجة][مرحلة] = راتب
        $salaryMatrix = [];
        $maxStagesPerGrade = [];

        foreach ($salaryScales as $scale) {
            $gradeId = $scale->job_grade_id;
            $stageId = $scale->career_stage_id;
            $salaryMatrix[$gradeId][$stageId] = $scale->salary;

            // حساب أقصى مرحلة لكل درجة
            if (!isset($maxStagesPerGrade[$gradeId]) || $stageId > $maxStagesPerGrade[$gradeId]) {
                $maxStagesPerGrade[$gradeId] = $stageId;
            }
        }

        // جلب قواعد الدرجات
        $gradeRules = JobGradeRule::all()->keyBy('job_grade');

        // حساب أقصى عدد مراحل
        $maxStages = $careerStages->count() > 0 ? max($maxStagesPerGrade) : 11;

        return view('hr.salary_scale.index', compact(
            'jobGrades',
            'careerStages',
            'salaryMatrix',
            'maxStagesPerGrade',
            'gradeRules',
            'maxStages'
        ));
    }
}
