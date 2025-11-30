<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Basic\Employee\Employee;
use App\Services\EmployeeCalculation\AllowanceCalculationService;
use App\Services\EmployeeCalculation\PromotionCalculationService;
use App\Services\EmployeeCalculation\ImprovedEligibilityService;
use App\Models\HR\JobGradeRule;
use Carbon\Carbon;

class DiagnoseEmployeeEligibilityCommand extends Command
{
    protected $signature = 'hr:diagnose {employee_id?}';
    protected $description = 'تشخيص أهلية موظف للعلاوة والترفيع';

    public function handle()
    {
        $employeeId = $this->argument('employee_id');

        if (!$employeeId) {
            // اختر موظف عشوائي
            $employee = Employee::inRandomOrder()->first();
            if (!$employee) {
                $this->error('لا يوجد موظفون في قاعدة البيانات');
                return Command::FAILURE;
            }
        } else {
            $employee = Employee::find($employeeId);
            if (!$employee) {
                $this->error("الموظف {$employeeId} غير موجود");
                return Command::FAILURE;
            }
        }

        $this->info("========================================");
        $this->info("تشخيص أهلية الموظف: {$employee->full_name}");
        $this->info("الرقم الوظيفي: {$employee->job_number}");
        $this->info("========================================\n");

        // معلومات أساسية
        $this->info("📋 معلومات أساسية:");
        $this->line("  الدرجة الحالية: {$employee->job_grade_id}");
        $this->line("  المرحلة الحالية: {$employee->career_stage_id}");
        $this->line("  تاريخ الدرجة: " . ($employee->job_grade_date ?? 'غير محدد'));
        $this->line("  تاريخ المرحلة: " . ($employee->career_stage_date ?? 'غير محدد'));
        $this->line("  الفترة المدورة: " . ($employee->carried_service_months ?? 0) . " شهر");
        $this->line("  القدم الأكاديمي: " . ($employee->academic_credit_months ?? 0) . " شهر\n");

        // قاعدة الدرجة
        $gradeRule = JobGradeRule::forGrade($employee->job_grade_id);

        if (!$gradeRule) {
            $this->warn("⚠️  لا توجد قاعدة للدرجة {$employee->job_grade_id}!");
            $this->warn("الحل: أضف قاعدة في جدول job_grade_rules");
            return Command::FAILURE;
        }

        $this->info("📏 قاعدة الدرجة {$employee->job_grade_id}:");
        $this->line("  الحد الأقصى للعلاوات: {$gradeRule->max_allowances}");
        $this->line("  المدة المطلوبة للترفيع: {$gradeRule->required_months} شهر\n");

        // فحص العلاوة
        $this->info("💰 فحص العلاوة:");
        $allowanceService = new AllowanceCalculationService();

        $allowancesCount = \App\Models\HR\AllowanceHistory::where('employee_id', $employee->id)
            ->where('job_grade_id', $employee->job_grade_id)
            ->count();

        $this->line("  عدد العلاوات المستهلكة: {$allowancesCount} / {$gradeRule->max_allowances}");

        if ($allowancesCount >= $gradeRule->max_allowances) {
            $this->warn("  ❌ استهلك كل العلاوات - يحتاج ترفيع!");
        } else {
            // فحص المدة
            $lastAllowance = \App\Models\HR\AllowanceHistory::where('employee_id', $employee->id)
                ->where('job_grade_id', $employee->job_grade_id)
                ->orderBy('effective_date', 'desc')
                ->first();

            $startDate = $lastAllowance
                ? Carbon::parse($lastAllowance->effective_date)
                : Carbon::parse($employee->job_grade_date ?? $employee->hiring_date);

            $monthsPassed = $startDate->diffInMonths(now());

            $this->line("  تاريخ البداية: " . $startDate->format('Y-m-d'));
            $this->line("  الأشهر المنقضية: {$monthsPassed} شهر");

            if ($monthsPassed >= 12) {
                $this->info("  ✅ مستحق للعلاوة!");
            } else {
                $remaining = 12 - $monthsPassed;
                $this->warn("  ❌ غير مستحق - يحتاج {$remaining} شهر إضافي");
                $nextDate = $startDate->copy()->addMonths(12);
                $this->line("  تاريخ الاستحقاق: " . $nextDate->format('Y-m-d'));
            }
        }

        // فحص الترفيع
        $this->info("\n🎓 فحص الترفيع:");

        if ($allowancesCount < $gradeRule->max_allowances) {
            $this->warn("  ❌ لم يستهلك كل العلاوات ({$allowancesCount}/{$gradeRule->max_allowances})");
        } else {
            $this->info("  ✅ استهلك كل العلاوات");

            // فحص المدة الكلية
            $gradeStartDate = Carbon::parse($employee->job_grade_date ?? $employee->hiring_date);
            $serviceMonths = $gradeStartDate->diffInMonths(now());
            $carriedMonths = $employee->carried_service_months ?? 0;
            $academicMonths = $employee->academic_credit_months ?? 0;
            $totalCredit = $serviceMonths + $carriedMonths + $academicMonths;

            $this->line("  الخدمة الفعلية: {$serviceMonths} شهر");
            $this->line("  الفترة المدورة: {$carriedMonths} شهر");
            $this->line("  القدم الأكاديمي: {$academicMonths} شهر");
            $this->line("  القدم الكلي: {$totalCredit} شهر");
            $this->line("  المطلوب: {$gradeRule->required_months} شهر");

            if ($totalCredit >= $gradeRule->required_months) {
                $this->info("  ✅ مستحق للترفيع!");
            } else {
                $remaining = $gradeRule->required_months - $totalCredit;
                $this->warn("  ❌ غير مستحق - يحتاج {$remaining} شهر إضافي");
            }
        }

        // الحل المقترح
        $this->info("\n💡 الحل:");

        $eligibilityService = new ImprovedEligibilityService();
        $eligibility = $eligibilityService->calculateEligibility($employee);

        if ($eligibility['eligible_for_allowance']) {
            $this->info("✅ منح علاوة:");
            $this->line("   php artisan tinker");
            $this->line("   \$employee = Employee::find({$employee->id});");
            $this->line("   \$service = new AllowanceCalculationService();");
            $this->line("   \$service->executeAllowance(\$employee);");
        } elseif ($eligibility['eligible_for_promotion']) {
            $this->info("✅ منح ترفيع:");
            $this->line("   php artisan tinker");
            $this->line("   \$employee = Employee::find({$employee->id});");
            $this->line("   \$service = new PromotionCalculationService();");
            $this->line("   \$service->executePromotion(\$employee);");
        } else {
            $this->warn("⏳ الموظف غير مستحق حالياً");

            if ($employee->job_grade_date) {
                $gradeDate = Carbon::parse($employee->job_grade_date);
                $nextAllowanceDate = $gradeDate->copy()->addYear();
                $this->line("   تاريخ العلاوة القادمة المتوقع: " . $nextAllowanceDate->format('Y-m-d'));
            }
        }

        $this->info("\n========================================");

        return Command::SUCCESS;
    }
}
