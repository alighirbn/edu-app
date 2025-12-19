<?php

namespace App\Console\Commands;

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AcademicPlacementOrderDetail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateEmployeeAcademicAchievements extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'employees:update-academic-achievements {--force : تحديث جميع الموظفين حتى لو كانت الشهادة موجودة}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'تحديث الشهادة الأكاديمية للموظفين الذين لديهم احتساب شهادة';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('بدء تحديث الشهادات الأكاديمية للموظفين...');

        try {
            DB::beginTransaction();

            $force = $this->option('force');

            // جلب الموظفين حسب الخيار المحدد
            if ($force) {
                // تحديث جميع الموظفين الذين لديهم احتساب شهادة
                $this->info('وضع التحديث الشامل (--force) مفعّل');
                $employeesWithPlacement = AcademicPlacementOrderDetail::whereNotNull('academic_achievement_id')
                    ->distinct()
                    ->pluck('employee_id');

                $employees = Employee::whereIn('id', $employeesWithPlacement)->get();
            } else {
                // فقط الموظفين الذين ليس لديهم شهادة محددة
                $employees = Employee::whereNull('academic_achievement_id')
                    ->orWhere('academic_achievement_id', 0)
                    ->get();
            }

            $this->info("تم العثور على {$employees->count()} موظف للمعالجة");

            $updatedCount = 0;
            $skippedCount = 0;
            $sameCount = 0;

            foreach ($employees as $employee) {
                // جلب آخر احتساب شهادة للموظف
                $latestPlacement = AcademicPlacementOrderDetail::where('employee_id', $employee->id)
                    ->whereNotNull('academic_achievement_id')
                    ->orderBy('created_at', 'desc')
                    ->first();

                if ($latestPlacement?->academic_achievement_id) {
                    // التحقق من أن الشهادة مختلفة
                    if ($employee->academic_achievement_id == $latestPlacement->academic_achievement_id) {
                        $this->comment("= الموظف: {$employee->full_name} (ID: {$employee->id}) - الشهادة مطابقة بالفعل");
                        $sameCount++;
                    } else {
                        $oldAchievementId = $employee->academic_achievement_id ?? 'غير محدد';
                        $employee->update([
                            'academic_achievement_id' => $latestPlacement->academic_achievement_id
                        ]);

                        $this->line("✓ تم تحديث الموظف: {$employee->full_name} (ID: {$employee->id}) من [{$oldAchievementId}] إلى [{$latestPlacement->academic_achievement_id}]");
                        $updatedCount++;
                    }
                } else {
                    $this->warn("⚠ تم تجاوز الموظف: {$employee->full_name} (ID: {$employee->id}) - لا يوجد احتساب شهادة");
                    $skippedCount++;
                }
            }

            DB::commit();

            $this->newLine();
            $this->info("✅ تم التحديث بنجاح!");
            $this->table(
                ['النتيجة', 'العدد'],
                [
                    ['تم التحديث', $updatedCount],
                    ['مطابق بالفعل', $sameCount],
                    ['تم التجاوز', $skippedCount],
                    ['الإجمالي', $employees->count()],
                ]
            );

            return Command::SUCCESS;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("حدث خطأ: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}
