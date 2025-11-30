<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Basic\Employee\Employee;
use App\Models\HR\AllowanceHistory;
use App\Models\HR\PromotionHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GenerateFakeHistoryCommand extends Command
{
    protected $signature = 'hr:generate-fake-history {--employees=10 : عدد الموظفين}';
    protected $description = 'توليد بيانات تجريبية لسجل العلاوات والترفيعات';

    public function handle()
    {
        $this->warn('⚠️  هذا الأمر للاختبار فقط!');
        $this->warn('سيتم توليد بيانات تقريبية بناءً على الحالة الحالية للموظفين');
        
        if (!$this->confirm('هل تريد المتابعة؟')) {
            $this->info('تم الإلغاء.');
            return Command::SUCCESS;
        }

        $limit = $this->option('employees');
        
        $this->info("بدء توليد البيانات التجريبية لـ {$limit} موظف...");

        DB::beginTransaction();
        
        try {
            $employees = Employee::whereNotNull('job_grade_id')
                ->whereNotNull('career_stage_id')
                ->limit($limit)
                ->get();

            $allowanceCount = 0;
            $promotionCount = 0;

            foreach ($employees as $employee) {
                // توليد سجل العلاوات
                $allowances = $this->generateAllowanceHistory($employee);
                $allowanceCount += $allowances;
                
                // توليد سجل الترفيعات
                $promotions = $this->generatePromotionHistory($employee);
                $promotionCount += $promotions;
                
                $this->info("✓ {$employee->full_name}: {$allowances} علاوات، {$promotions} ترفيعات");
            }

            DB::commit();

            $this->info('');
            $this->info("✅ اكتمل التوليد:");
            $this->info("   - علاوات: {$allowanceCount}");
            $this->info("   - ترفيعات: {$promotionCount}");
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('خطأ: ' . $e->getMessage());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * توليد سجل علاوات تقريبي للموظف
     */
    protected function generateAllowanceHistory(Employee $employee): int
    {
        $currentStage = $employee->career_stage_id;
        
        // إذا في المرحلة 1، ما عنده علاوات
        if ($currentStage <= 1) {
            return 0;
        }

        $jobGradeDate = Carbon::parse($employee->job_grade_date);
        $count = 0;

        // نفترض أنه حصل على علاوة كل سنة تقريباً
        for ($stage = 1; $stage < $currentStage; $stage++) {
            $allowanceDate = $jobGradeDate->copy()->addYears($stage - 1);
            
            // ما نحط تواريخ بالمستقبل
            if ($allowanceDate->isFuture()) {
                break;
            }

            AllowanceHistory::create([
                'employee_id' => $employee->id,
                'from_career_stage' => $stage,
                'to_career_stage' => $stage + 1,
                'job_grade_id' => $employee->job_grade_id,
                'old_salary' => 500000 + (($stage - 1) * 6000), // تقريبي
                'new_salary' => 500000 + ($stage * 6000),
                'allowance_date' => $allowanceDate,
                'effective_date' => $allowanceDate,
                'notes' => 'بيانات تجريبية - تم توليدها تلقائياً',
                'created_at' => $allowanceDate,
                'updated_at' => $allowanceDate,
            ]);

            $count++;
        }

        return $count;
    }

    /**
     * توليد سجل ترفيعات تقريبي للموظف
     */
    protected function generatePromotionHistory(Employee $employee): int
    {
        $currentGrade = $employee->job_grade_id;
        
        // إذا في الدرجة 10 (الأدنى)، نفترض ما عنده ترفيعات قبل
        if ($currentGrade >= 10) {
            return 0;
        }

        // نفترض أنه بدأ من درجة أدنى
        // مثلاً: إذا هو بالدرجة 6، نفترض كان بالدرجة 8 أو 9
        $startGrade = min(10, $currentGrade + 2);
        $count = 0;

        $hiringDate = Carbon::parse($employee->hiring_date);

        for ($grade = $startGrade; $grade > $currentGrade; $grade--) {
            // كل ترفيع بعد 4-5 سنوات تقريباً
            $yearsToAdd = ($startGrade - $grade + 1) * 4;
            $promotionDate = $hiringDate->copy()->addYears($yearsToAdd);

            // ما نحط تواريخ بالمستقبل
            if ($promotionDate->isFuture()) {
                continue;
            }

            PromotionHistory::create([
                'employee_id' => $employee->id,
                'from_job_grade' => $grade,
                'to_job_grade' => $grade - 1,
                'from_career_stage' => 11, // نفترض كان بآخر مرحلة
                'to_career_stage' => 1,    // بدأ من المرحلة الأولى بعد الترفيع
                'old_salary' => 500000 + (($grade - 6) * 50000), // تقريبي
                'new_salary' => 500000 + (($grade - 7) * 50000),
                'promotion_date' => $promotionDate,
                'promotion_type' => 'regular',
                'notes' => 'بيانات تجريبية - تم توليدها تلقائياً',
                'created_at' => $promotionDate,
                'updated_at' => $promotionDate,
            ]);

            $count++;
        }

        return $count;
    }
}
