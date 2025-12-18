<?php

namespace App\Console\Commands;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AcademicPlacementOrderDetail;
use App\Services\EmployeeCalculation\AccelerationService;
use App\Services\EmployeeCalculation\AcademicPlacementService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixEmployeeAcceleration extends Command
{
    protected $signature = 'fix:employee-acceleration {employee_id} {detail_id}';
    protected $description = 'تصحيح احتساب الشهادة وإنشاء خطوات التسريع للموظف';

    public function handle()
    {
        $employeeId = $this->argument('employee_id');
        $detailId = $this->argument('detail_id');

        $this->info("🔧 بدء تصحيح احتساب الشهادة للموظف ID: {$employeeId}");

        try {
            DB::beginTransaction();

            // 1. جلب بيانات الموظف والسجل
            $employee = Employee::findOrFail($employeeId);
            $detail = AcademicPlacementOrderDetail::findOrFail($detailId);

            $this->info("📋 الموظف: {$employee->full_name}");
            $this->info("📋 الدرجة الحالية: {$employee->job_grade_id} / المرحلة: {$employee->career_stage_id}");

            // 2. الحصول على الحد الأدنى للشهادة
            $academicAchievement = \App\Models\Basic\Employee\Academic_Achievement::find($detail->academic_achievement_id);

            if (!$academicAchievement) {
                $this->error('❌ الشهادة غير موجودة');
                return 1;
            }

            $minGrade = $academicAchievement->min_job_grade_id;
            $minStage = $academicAchievement->min_career_stage_id;

            $this->info("📚 الشهادة: {$academicAchievement->academic_achievement}");
            $this->info("📊 الحد الأدنى: درجة {$minGrade} / مرحلة {$minStage}");

            // 3. حساب الراتب الجديد
            $placementService = new AcademicPlacementService();
            $newSalary = $placementService->calculateNewSalary($minGrade, $minStage);

            if (!$newSalary) {
                $this->error('❌ لم يتم العثور على راتب للدرجة والمرحلة الجديدة');
                return 1;
            }

            $this->info("💰 الراتب الجديد: " . number_format($newSalary));

            // 4. تحديث سجل الاحتساب
            $oldGrade = $detail->from_job_grade;
            $oldStage = $detail->from_career_stage;

            $detail->update([
                'to_job_grade' => $minGrade,
                'to_career_stage' => $minStage,
                'new_salary' => $newSalary,
                'is_acceleration_eligible' => true,
                'acceleration_type' => 'different_category',
                'target_job_grade' => $oldGrade,
                'target_career_stage' => $oldStage,
                'acceleration_eligibility_date' => $detail->graduation_date,
                'acceleration_notes' => 'تم التصحيح تلقائياً - تغيير فئة وظيفية',
            ]);

            $this->info("✅ تم تحديث سجل الاحتساب");

            // 5. تحديث بيانات الموظف
            $executionDate = $detail->order->execution_date ?? now();

            $employee->update([
                'job_grade_id' => $minGrade,
                'career_stage_id' => $minStage,
                'nominal_salary' => $newSalary,
                'job_grade_date' => $executionDate,
                'career_stage_date' => $executionDate,
            ]);

            $this->info("✅ تم تحديث بيانات الموظف إلى درجة {$minGrade} / مرحلة {$minStage}");

            // 6. إعادة حساب التواريخ المستقبلية
            $placementService->recalculateFutureDates($employee);
            $this->info("✅ تم إعادة حساب تواريخ العلاوات والترفيعات");

            // 7. إنشاء خطوات التسريع
            $accelerationService = new AccelerationService();
            $eligibilityDate = Carbon::parse($detail->graduation_date);

            $result = $accelerationService->createAccelerationSteps($detail, $eligibilityDate);

            if ($result['success']) {
                $this->info("✅ " . $result['message']);
                $this->info("🚀 عدد خطوات التسريع: {$result['steps_count']}");

                if (isset($result['accelerations'])) {
                    $this->newLine();
                    $this->info("📋 خطوات التسريع:");
                    foreach ($result['accelerations'] as $acc) {
                        $this->line("   الخطوة {$acc->acceleration_step}: درجة {$acc->from_job_grade} → {$acc->to_job_grade} | تاريخ الاستحقاق: {$acc->eligibility_date->format('Y-m-d')}");
                    }
                }
            } else {
                $this->error("❌ " . $result['message']);
                DB::rollBack();
                return 1;
            }

            DB::commit();

            $this->newLine();
            $this->info("✨ تم التصحيح بنجاح!");
            $this->newLine();
            $this->info("📊 الملخص:");
            $this->line("   - الدرجة السابقة: {$oldGrade}/{$oldStage}");
            $this->line("   - الدرجة الحالية: {$minGrade}/{$minStage}");
            $this->line("   - الدرجة المستهدفة: {$oldGrade}/{$oldStage}");
            $this->line("   - خطوات التسريع: {$result['steps_count']}");

            return 0;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ حدث خطأ: " . $e->getMessage());
            $this->error("Stack trace: " . $e->getTraceAsString());
            return 1;
        }
    }
}
