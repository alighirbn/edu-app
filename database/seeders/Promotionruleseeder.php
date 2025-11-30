<?php

namespace Database\Seeders;

use App\Models\HR\PromotionRule;
use Illuminate\Database\Seeder;

class PromotionRuleSeeder extends Seeder
{
    public function run(): void
    {
        $promotionRules = [
            ['from_job_grade' => 10, 'to_job_grade' => 9, 'required_years' => 5, 'notes' => 'من الدرجة العاشرة إلى التاسعة'],
            ['from_job_grade' => 9, 'to_job_grade' => 8, 'required_years' => 5, 'notes' => 'من الدرجة التاسعة إلى الثامنة'],
            ['from_job_grade' => 8, 'to_job_grade' => 7, 'required_years' => 4, 'notes' => 'من الدرجة الثامنة إلى السابعة'],
            ['from_job_grade' => 7, 'to_job_grade' => 6, 'required_years' => 4, 'notes' => 'من الدرجة السابعة إلى السادسة'],
            ['from_job_grade' => 6, 'to_job_grade' => 5, 'required_years' => 4, 'notes' => 'من الدرجة السادسة إلى الخامسة'],
            ['from_job_grade' => 5, 'to_job_grade' => 4, 'required_years' => 3, 'notes' => 'من الدرجة الخامسة إلى الرابعة'],
            ['from_job_grade' => 4, 'to_job_grade' => 3, 'required_years' => 3, 'notes' => 'من الدرجة الرابعة إلى الثالثة'],
            ['from_job_grade' => 3, 'to_job_grade' => 2, 'required_years' => 3, 'notes' => 'من الدرجة الثالثة إلى الثانية'],
            ['from_job_grade' => 2, 'to_job_grade' => 1, 'required_years' => 3, 'notes' => 'من الدرجة الثانية إلى الأولى'],
        ];

        foreach ($promotionRules as $rule) {
            PromotionRule::create($rule);
        }
    }
}
