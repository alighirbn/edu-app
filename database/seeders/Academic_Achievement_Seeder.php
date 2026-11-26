<?php

namespace Database\Seeders;


use App\Models\Basic\Employee\Academic_Achievement;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class Academic_Achievement_Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         $academic_achievements = [
            [
              'academic_achievement' => 'غير محدد',
              'amount_type_id' => 2,
              'amount' => 0,
              'min_job_grade_id' => 10, // الدرجة العاشرة
              'min_career_stage_id' => 1  // المرحلة الأولى
            ],
            [
              'academic_achievement' => 'بدون شهادة',
              'amount_type_id' => 2,
              'amount' => 0.15,
              'min_job_grade_id' => 10, // الدرجة العاشرة
              'min_career_stage_id' => 1  // المرحلة الأولى
            ],
            [
              'academic_achievement' => 'ابتدائية',
              'amount_type_id' => 2,
              'amount' => 0.15,
              'min_job_grade_id' => 10, // الدرجة العاشرة
              'min_career_stage_id' => 1  // المرحلة الأولى
            ],
            [
              'academic_achievement' => 'متوسطة',
              'amount_type_id' => 2,
              'amount' => 0.15,
              'min_job_grade_id' => 10, // الدرجة العاشرة
              'min_career_stage_id' => 1  // المرحلة الأولى
            ],
            [
              'academic_achievement' => 'اعدادية',
              'amount_type_id' => 2,
              'amount' => 0.25,
              'min_job_grade_id' => 8,  // الدرجة الثامنة (قانون الرواتب 22/2008 م4 أولاً/د)
              'min_career_stage_id' => 1  // المرحلة الأولى
            ],
            [
              'academic_achievement' => 'دبلوم',
              'amount_type_id' => 2,
              'amount' => 0.35,
              'min_job_grade_id' => 8,  // الدرجة الثامنة
              'min_career_stage_id' => 5  // المرحلة الخامسة (قانون الرواتب 22/2008 م4 أولاً/هـ)
            ],
            [
              'academic_achievement' => 'بكلوريوس',
              'amount_type_id' => 2,
              'amount' => 0.45,
              'min_job_grade_id' => 7,  // الدرجة السابعة
              'min_career_stage_id' => 1  // المرحلة الأولى
            ],
            [
              'academic_achievement' => 'دبلوم عالي',
              'amount_type_id' => 2,
              'amount' => 0.55,
              'min_job_grade_id' => 10, // الدرجة العاشرة
              'min_career_stage_id' => 1  // المرحلة الأولى
            ],
            [
              'academic_achievement' => 'ماجستير',
              'amount_type_id' => 2,
              'amount' => 0.75,
              'min_job_grade_id' => 6,  // الدرجة السادسة
              'min_career_stage_id' => 3  // المرحلة الثالثة
            ],
            [
              'academic_achievement' => 'دكتوراه',
              'amount_type_id' => 2,
              'amount' => 1,
              'min_job_grade_id' => 5,  // الدرجة الخامسة
              'min_career_stage_id' => 3  // المرحلة الثالثة
            ],
            [
              // ID 11: نفس تفاصيل الابتدائية (بالآخر حتى ما تتغيّر IDs 1–10)
              'academic_achievement' => 'محو الامية',
              'amount_type_id' => 2,
              'amount' => 0.15,
              'min_job_grade_id' => 10, // الدرجة العاشرة
              'min_career_stage_id' => 1  // المرحلة الأولى
            ],

        ];

         foreach ($academic_achievements as $academic_achievement)
          {
             Academic_Achievement::create($academic_achievement);
          }
    }
}
