<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Job_Title;
use Carbon\Carbon;

class FakeEmployeeDatesForTesting extends Command
{
    protected $signature = 'hr:fake-dates
                            {--only-missing : عالج فقط الموظفين الذين ينقصهم أحد التواريخ الأساسية}
                            {--force : إعادة توليد جميع التواريخ حتى الموجودة مسبقاً}';

    protected $description = 'توليد تواريخ تجريبية للدرجة والمرحلة للموظفين حتى يعمل نظام العلاوات والترفيعات';

    /** @var \Carbon\Carbon */
    protected Carbon $now;

    /** @var \Carbon\Carbon */
    protected Carbon $baseCareerStageDate;

    public function handle(): int
    {
        $this->now = now();
        // نعتبر أغلب الموظفين أخذوا المرحلة الحالية قبل 13 شهر (حتى يصبحوا مستحقين)
        $this->baseCareerStageDate = $this->now->copy()->subMonths(13);

        $this->info('بدء توليد التواريخ التجريبية للموظفين...');

        $query = Employee::query()
            ->select([
                'id',
                'job_grade_id',
                'job_title_id',
                'career_stage_id',
                'career_stage_date',
                'job_grade_date',
                'next_allowance_date',
                'next_promotion_date',
                'appointment_date', // ✅ نحمل تاريخ التعيين للحسابات الواقعية
            ])
            ->with('jobTitle:id,job_category_id'); // نحمل الفئة الوظيفية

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

        // تحديد العنوان الوظيفي المناسب للدرجة ضمن نفس الفئة
        $categoryId = $employee->jobTitle->job_category_id ?? null;
        $correctJobTitleId = $this->getJobTitleForGrade($grade, $categoryId);

        // 1) تاريخ المرحلة (career_stage_date)
        // إذا --force: نعيد توليد التاريخ حتى لو كان موجوداً
        // ✅ نمرر المرحلة الحالية وتاريخ التعيين لحساب واقعي
        $appointmentDate = $employee->appointment_date ? Carbon::parse($employee->appointment_date) : null;

        $careerStageDate = ($this->option('force') || !$employee->career_stage_date)
            ? $this->makeRandomCareerStageDate($stage, $appointmentDate)
            : Carbon::parse($employee->career_stage_date);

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

        // لكن تواريخ الأساس:
        // - نكملها بس إذا كانت null (الوضع الطبيعي)
        // - أو نعيد توليدها إذا كان --force
        if ($this->option('force') || is_null($employee->career_stage_date)) {
            $update['career_stage_date'] = $careerStageDate;
        }
        if ($this->option('force') || is_null($employee->job_grade_date)) {
            $update['job_grade_date'] = $jobGradeDate;
        }

        // تحديث العنوان الوظيفي إذا كان مختلف عن الصحيح
        if ($correctJobTitleId && $employee->job_title_id !== $correctJobTitleId) {
            $update['job_title_id'] = $correctJobTitleId;
        }

        // لو ماكو شي يتحدث، نطلع
        if (empty($update)) {
            return;
        }

        // استخدام query-level update أسرع من $employee->update()
        Employee::whereKey($employee->id)->update($this->normalizeDateAttributes($update));
    }

    /**
     * توليد تاريخ مرحلة عشوائي واقعي
     *
     * @param int $currentStage المرحلة الحالية للموظف (لحساب واقعي)
     * @param Carbon|null $appointmentDate تاريخ التعيين (إذا كان متوفراً)
     */
    protected function makeRandomCareerStageDate(int $currentStage = 1, ?Carbon $appointmentDate = null): Carbon
    {
        // ✅ حساب أكثر واقعية بناءً على المرحلة الحالية وتاريخ التعيين

        // للمرحلة 1: موظف جديد (قبل 1-6 أشهر أو من تاريخ التعيين)
        // للمرحلة 2+: حصل على علاوة (قبل 10-14 شهر تقريباً)

        if ($currentStage == 1) {
            // موظف جديد في المرحلة الأولى
            if ($appointmentDate && $appointmentDate->lt($this->now)) {
                // ✅ إذا كان تاريخ التعيين متوفراً ومنطقياً، نستخدمه
                // نضيف فترة صغيرة عشوائية (0-30 يوم) بعد التعيين
                $date = $appointmentDate->copy()->addDays(random_int(0, 30));

                // إذا تجاوز اليوم، نستخدم اليوم
                if ($date->gt($this->now)) {
                    $date = $this->now->copy();
                }
            } else {
                // إذا لم يكن متوفراً، نفترض موظف جديد (قبل 1-6 أشهر)
                $monthsAgo = random_int(1, 6);
                $date = $this->now->copy()->subMonths($monthsAgo);
                $date->addDays(random_int(-15, 15));
            }
        } else {
            // موظف حصل على علاوات
            // نفترض أن آخر علاوة كانت قبل 10-14 شهر (بحيث يصبح مستحقاً قريباً)
            $monthsAgo = random_int(10, 14);
            $date = $this->now->copy()->subMonths($monthsAgo);
            $date->addDays(random_int(-15, 15));

            // ✅ التحقق من أن التاريخ ليس قبل تاريخ التعيين
            if ($appointmentDate && $date->lt($appointmentDate)) {
                // نحسب من تاريخ التعيين + (المرحلة - 1) × 12 شهر + فترة عشوائية
                $date = $appointmentDate->copy()->addYears($currentStage - 1)->addMonths(random_int(0, 11));

                // إذا تجاوز اليوم، نطرح شهر
                if ($date->gt($this->now)) {
                    $date = $this->now->copy()->subMonth();
                }
            }
        }

        // التأكد من عدم كون التاريخ في المستقبل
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

    /**
     * الحصول على العنوان الوظيفي المناسب للدرجة ضمن فئة معينة
     *
     * @param int $grade الدرجة الوظيفية
     * @param int|null $categoryId الفئة الوظيفية (اختياري)
     * @return int|null
     */
    protected function getJobTitleForGrade(int $grade, ?int $categoryId = null): ?int
    {
        static $cache = [];

        // مفتاح الكاش يشمل الدرجة والفئة
        $cacheKey = $grade . '_' . ($categoryId ?? 'null');

        // استخدام cache لتجنب الاستعلامات المتكررة
        if (!isset($cache[$cacheKey])) {
            $query = Job_Title::where('job_grade_id', $grade);

            // إذا كانت الفئة محددة، نبحث ضمنها
            if ($categoryId) {
                $query->where('job_category_id', $categoryId);
            }

            $jobTitle = $query->first();
            $cache[$cacheKey] = $jobTitle ? $jobTitle->id : null;
        }

        return $cache[$cacheKey];
    }
}
