<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JobGradeRuleSeeder extends Seeder
{
    /**
     * تعبئة قواعد الدرجات الوظيفية
     * بناءً على سلم رواتب موظفي الدولة العراقية 2025
     */
    public function run(): void
    {
        $rules = [
            // الدرجة الأولى - لا ترفيع بعدها
            [
                'job_grade' => 1,
                'required_service_years' => 0,
                'max_allowances' => 0,
                'allowance_amount' => 20,
                'can_promote' => false,
                'notes' => 'الدرجة الأولى - أعلى درجة وظيفية',
            ],
            
            // الدرجة الثانية
            [
                'job_grade' => 2,
                'required_service_years' => 5,
                'max_allowances' => 4,
                'allowance_amount' => 17,
                'can_promote' => true,
                'notes' => '4 علاوات خلال 5 سنوات',
            ],
            
            // الدرجة الثالثة
            [
                'job_grade' => 3,
                'required_service_years' => 5,
                'max_allowances' => 4,
                'allowance_amount' => 10,
                'can_promote' => true,
                'notes' => '4 علاوات خلال 5 سنوات',
            ],
            
            // الدرجة الرابعة
            [
                'job_grade' => 4,
                'required_service_years' => 5,
                'max_allowances' => 4,
                'allowance_amount' => 8,
                'can_promote' => true,
                'notes' => '4 علاوات خلال 5 سنوات',
            ],
            
            // الدرجة الخامسة
            [
                'job_grade' => 5,
                'required_service_years' => 5,
                'max_allowances' => 4,
                'allowance_amount' => 6,
                'can_promote' => true,
                'notes' => '4 علاوات خلال 5 سنوات',
            ],
            
            // الدرجة السادسة
            [
                'job_grade' => 6,
                'required_service_years' => 4,
                'max_allowances' => 3,
                'allowance_amount' => 6,
                'can_promote' => true,
                'notes' => '3 علاوات خلال 4 سنوات',
            ],
            
            // الدرجة السابعة
            [
                'job_grade' => 7,
                'required_service_years' => 4,
                'max_allowances' => 3,
                'allowance_amount' => 6,
                'can_promote' => true,
                'notes' => '3 علاوات خلال 4 سنوات',
            ],
            
            // الدرجة الثامنة
            [
                'job_grade' => 8,
                'required_service_years' => 4,
                'max_allowances' => 3,
                'allowance_amount' => 3,
                'can_promote' => true,
                'notes' => '3 علاوات خلال 4 سنوات',
            ],
            
            // الدرجة التاسعة
            [
                'job_grade' => 9,
                'required_service_years' => 4,
                'max_allowances' => 3,
                'allowance_amount' => 3,
                'can_promote' => true,
                'notes' => '3 علاوات خلال 4 سنوات',
            ],
            
            // الدرجة العاشرة
            [
                'job_grade' => 10,
                'required_service_years' => 4,
                'max_allowances' => 3,
                'allowance_amount' => 3,
                'can_promote' => true,
                'notes' => '3 علاوات خلال 4 سنوات',
            ],
        ];

        foreach ($rules as $rule) {
            DB::table('job_grade_rules')->updateOrInsert(
                ['job_grade' => $rule['job_grade']],
                array_merge($rule, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
