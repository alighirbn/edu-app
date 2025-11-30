<?php

namespace Database\Seeders;

use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\HR\AcademicPlacementRule;
use Illuminate\Database\Seeder;

class AcademicPlacementRuleSeeder extends Seeder
{
    public function run(): void
    {
        // الحصول على IDs الشهادات
        $achievements = Academic_Achievement::all()->keyBy('academic_achievement');

        $placementRules = [
            [
                'academic_achievement' => 'دكتوراه',
                'min_job_grade' => 1,
                'max_job_grade' => 3,
                'starting_career_stage' => 1,
                'notes' => 'حملة الدكتوراه يبدأون من الدرجة 1-3',
            ],
            [
                'academic_achievement' => 'ماجستير',
                'min_job_grade' => 3,
                'max_job_grade' => 5,
                'starting_career_stage' => 1,
                'notes' => 'حملة الماجستير يبدأون من الدرجة 3-5',
            ],
            [
                'academic_achievement' => 'دبلوم عالي',
                'min_job_grade' => 5,
                'max_job_grade' => 7,
                'starting_career_stage' => 1,
                'notes' => 'حملة الدبلوم العالي يبدأون من الدرجة 5-7',
            ],
            [
                'academic_achievement' => 'بكلوريوس',
                'min_job_grade' => 5,
                'max_job_grade' => 8,
                'starting_career_stage' => 1,
                'notes' => 'حملة البكالوريوس يبدأون من الدرجة 5-8',
            ],
            [
                'academic_achievement' => 'دبلوم',
                'min_job_grade' => 7,
                'max_job_grade' => 10,
                'starting_career_stage' => 1,
                'notes' => 'حملة الدبلوم يبدأون من الدرجة 7-10',
            ],
            [
                'academic_achievement' => 'اعدادية',
                'min_job_grade' => 9,
                'max_job_grade' => 10,
                'starting_career_stage' => 1,
                'notes' => 'حملة الإعدادية يبدأون من الدرجة 9-10',
            ],
            [
                'academic_achievement' => 'متوسطة',
                'min_job_grade' => 10,
                'max_job_grade' => 10,
                'starting_career_stage' => 1,
                'notes' => 'حملة المتوسطة وما دون يبدأون من الدرجة 10',
            ],
        ];

        foreach ($placementRules as $rule) {
            $achievementName = $rule['academic_achievement'];
            unset($rule['academic_achievement']);

            if (isset($achievements[$achievementName])) {
                AcademicPlacementRule::create([
                    'academic_achievement_id' => $achievements[$achievementName]->id,
                    ...$rule
                ]);
            }
        }
    }
}
