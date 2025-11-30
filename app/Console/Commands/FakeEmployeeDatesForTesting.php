<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Basic\Employee\Employee;
use Carbon\Carbon;

class FakeEmployeeDatesForTesting extends Command
{
    protected $signature = 'hr:fake-dates
                            {--only-missing : عالج فقط الموظفين الذين ينقصهم أحد التواريخ الأساسية}';

    protected $description = 'توليد تواريخ تجريبية للدرجة والمرحلة للموظفين حتى يعمل نظام العلاوات والترفيعات';

    /** @var \Carbon\Carbon */
    protected Carbon $now;

    /** @var \Carbon\Carbon */
    protected Carbon $baseCareerStageDate;

    public function handle(): int
    {
        $this->now = now();
        // نعتبر أغلب الموظفين أخذوا المرحلة الحالية قبل 11 شهر
        $this->baseCareerStageDate = $this->now->copy()->subMonths(11);

        $this->info('بدء توليد التواريخ التجريبية للموظفين...');

        $query = Employee::query()
            ->select([
                'id',
                'job_grade_id',
                'career_stage_id',
                'career_stage_date',
                'job_grade_date',
                'next_allowance_date',
                'next_promotion_date',
            ]);

        if ($this->option('only-missing')) {
            $query->where(function ($q) {
                $q->whereNull('career_stage_date')
                    ->orWhereNull('job_grade_date')
                    ->orWhereNull('next_allowance_date')
                    ->orWhereNull('next_promotion_date');
            });
        }

        $processed = 0;

        $query->chunkById(500, function ($employees) use (&$processed) {
            foreach ($employees as $employee) {
                $this->generateDatesForEmployee($employee);
                $processed++;

                if ($processed % 500 === 0) {
                    $this->info("تمت معالجة {$processed} موظف...");
                }
            }
        });

        $this->info("اكتمل التحديث التجريبي للتواريخ. (المعالَجين: {$processed})");
        return Command::SUCCESS;
    }

    /**
     * توليد / استكمال التواريخ لموظف واحد
     */
    protected function generateDatesForEmployee(Employee $employee): void
    {
        // إذا الدرجة أو المرحلة فارغة، نحط قيم افتراضية للتجربة
        $grade = $employee->job_grade_id ?: 8;    // مثلاً الدرجة 8 افتراضي
        $stage = $employee->career_stage_id ?: 1; // المرحلة الأولى إذا فارغة

        // 1) تاريخ المرحلة (career_stage_date)
        $careerStageDate = $employee->career_stage_date
            ? Carbon::parse($employee->career_stage_date)
            : $this->makeRandomCareerStageDate();

        // نتأكد ما يصير التاريخ بالمستقبل
        if ($careerStageDate->gt($this->now)) {
            $careerStageDate = $this->now->copy()->subMonth();
        }

        // 2) تاريخ بداية الدرجة (job_grade_date)
        $yearsBeforeStage = max(0, $stage - 1);

        $jobGradeDate = $employee->job_grade_date
            ? Carbon::parse($employee->job_grade_date)
            : $careerStageDate->copy()->subYears($yearsBeforeStage);

        // 3) إعدادات القانون حسب الدرجة
        $law = $this->getLawConfigForGrade($grade);
        $requiredYears = $law['required_years']; // سنوات الخدمة المطلوبة للترفيع
        $maxAllowances = $law['max_allowances']; // عدد العلاوات داخل الدرجة

        // 4) حساب next_allowance_date
        $nextAllowanceDate = null;

        if ($careerStageDate) {
            if ($grade === 1) {
                // الدرجة الأولى: علاوة سنوية مستمرة
                $nextAllowanceDate = $careerStageDate->copy()->addYear();
            } elseif ($maxAllowances !== null) {
                // باقي الدرجات: نحدد أقصى مرحلة مسموحة بالعلاوة
                // المرحلة 1 = سنة بدون علاوة، ثم maxAllowances علاوات
                $maxStage = $maxAllowances + 1; // مثال: 3 علاوات → آخر مرحلة = 4

                if ($stage < $maxStage) {
                    // الموظف ما زال ضمن العلاوات المسموحة
                    $nextAllowanceDate = $careerStageDate->copy()->addYear();
                }
                // إذا وصل لنهاية العلاوات داخل الدرجة → لا علاوة قادمة، ينتظر الترفيع
            }
        }

        // 5) حساب next_promotion_date
        $nextPromotionDate = null;

        if ($requiredYears !== null && $requiredYears > 0) {
            // نستخدم تاريخ بداية الدرجة لحساب خدمة الدرجة
            $nextPromotionDate = $jobGradeDate
                ? $jobGradeDate->copy()->addYears($requiredYears)
                : null;
        }
        // الدرجة الأولى: لا يوجد ترفيع

        // 6) بناء بيانات التحديث في update واحد
        $update = [
            // حتى لو كانت موجودة، نحدث المستقبلية دائماً حسب القاعدة
            'next_allowance_date'  => $nextAllowanceDate,
            'next_promotion_date'  => $nextPromotionDate,
        ];

        // لكن تواريخ الأساس نكملها بس إذا كانت null
        if (is_null($employee->career_stage_date)) {
            $update['career_stage_date'] = $careerStageDate;
        }
        if (is_null($employee->job_grade_date)) {
            $update['job_grade_date'] = $jobGradeDate;
        }

        // لو ماكو شي يتحدث، نطلع
        if (empty($update)) {
            return;
        }

        // استخدام query-level update أسرع من $employee->update()
        Employee::whereKey($employee->id)->update($this->normalizeDateAttributes($update));
    }

    /**
     * توليد تاريخ مرحلة عشوائي قريب من baseCareerStageDate
     */
    protected function makeRandomCareerStageDate(): Carbon
    {
        // توزيع بسيط بين -30 و +30 يوم حول تاريخ الأساس
        $randomDays = random_int(-30, 30);
        $date = $this->baseCareerStageDate->copy()->addDays($randomDays);

        if ($date->gt($this->now)) {
            $date = $this->now->copy()->subMonth();
        }

        return $date;
    }

    /**
     * تحويل كائنات Carbon إلى string عند الحاجة (لضمان التوافق لو ماكو casting في الموديل)
     */
    protected function normalizeDateAttributes(array $data): array
    {
        foreach (['career_stage_date', 'job_grade_date', 'next_allowance_date', 'next_promotion_date'] as $key) {
            if (isset($data[$key]) && $data[$key] instanceof Carbon) {
                // لو تحب تخلّيها تاريخ بدون وقت:
                $data[$key] = $data[$key]->toDateString();
                // أو مع الوقت:
                // $data[$key] = $data[$key]->toDateTimeString();
            }
        }

        return $data;
    }

    /**
     * إعدادات القانون للدرجة:
     * - من 10 إلى 6 : 3 علاوات، الترفيع بالسنة 4
     * - من 5 إلى 2  : 4 علاوات، الترفيع بالسنة 5
     * - الدرجة 1    : لا يوجد ترفيع، العلاوات مستمرة
     */
    protected function getLawConfigForGrade(int $grade): array
    {
        // الدرجة الأولى
        if ($grade === 1) {
            return [
                'required_years' => null,  // لا يوجد ترفيع
                'max_allowances' => null,  // علاوات مستمرة
            ];
        }

        // من 10 إلى 6
        if (in_array($grade, [10, 9, 8, 7, 6], true)) {
            return [
                'required_years' => 4, // الترفيع في السنة الرابعة
                'max_allowances' => 3, // 3 علاوات داخل الدرجة
            ];
        }

        // من 5 إلى 2
        if (in_array($grade, [5, 4, 3, 2], true)) {
            return [
                'required_years' => 5, // الترفيع في السنة الخامسة
                'max_allowances' => 4, // 4 علاوات داخل الدرجة
            ];
        }

        // لو درجة خارج هذا النطاق، نخلي قيم افتراضية معقولة
        return [
            'required_years' => 4,
            'max_allowances' => 3,
        ];
    }
}
