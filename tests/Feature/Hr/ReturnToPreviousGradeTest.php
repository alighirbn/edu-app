<?php

use App\Services\EmployeeCalculation\AllowanceCalculationService;
use App\Services\EmployeeCalculation\PromotionCalculationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * موظف يرجع لدرجة كان بيها قبل (التسريع بعد احتساب الشهادة يرجّعه لدرجته ومرحلته السابقة).
 * سجلات الترفيع والعلاوات من فترته الأولى بالدرجة لازم ما تنحسب لفترته الحالية:
 * الحساب يبدأ من job_grade_date / career_stage_date اللي كتبها التسريع.
 *
 * التاريخ: ترفيع للدرجة 5 بـ 2018-01-01، علاوات 2019 و2020 و2021 (المرحلة 4)،
 * بعدها احتساب شهادة نزّله لدرجة أدنى، والتسريع رجّعه لـ 5/4 باستحقاق 2024-01-01
 * ← job_grade_date = 2024 − 3 سنين = 2021-01-01، career_stage_date = 2024-01-01.
 */

beforeEach(function () {
    Carbon::setTestNow('2024-06-01');
    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }
    DB::table('job_grade_rules')->insert([
        ['job_grade' => 5, 'required_service_years' => 5, 'max_allowances' => 4, 'allowance_amount' => 6, 'can_promote' => true],
    ]);
    DB::table('academic_achievements')->insert(['id' => 9, 'academic_achievement' => 'Master', 'amount' => 9]);
});

afterEach(function () {
    Carbon::setTestNow();
});

function returnedToGrade5(): \App\Models\Basic\Employee\Employee
{
    $employee = hrEmployee([
        'job_grade_id' => 5, 'career_stage_id' => 4, 'job_title_id' => null,
        'academic_achievement_id' => 9,
        'job_grade_date' => '2021-01-01', 'career_stage_date' => '2024-01-01',
    ]);

    DB::table('promotion_history')->insert([
        'employee_id' => $employee->id, 'from_job_grade' => 6, 'to_job_grade' => 5,
        'from_career_stage' => 4, 'to_career_stage' => 1, 'old_salary' => 0, 'new_salary' => 0,
        'promotion_date' => '2018-01-01', 'promotion_type' => 'regular',
    ]);
    foreach (['2019-01-01', '2020-01-01', '2021-01-01'] as $i => $date) {
        DB::table('allowance_history')->insert([
            'employee_id' => $employee->id, 'job_grade_id' => 5,
            'from_career_stage' => 1 + $i, 'to_career_stage' => 2 + $i,
            'old_salary' => 0, 'new_salary' => 0, 'allowance_date' => $date, 'effective_date' => $date,
        ]);
    }

    return $employee;
}

it('starts the promotion period from the current entry to the grade, not the old promotion', function () {
    $employee = returnedToGrade5();

    // 2021-01-01 + 5 سنين، مو 2018-01-01 + 5 سنين (= مستحق فوراً)
    expect((new PromotionCalculationService())->calculateNextPromotionDate($employee)?->toDateString())
        ->toBe('2026-01-01');
});

it('starts the next allowance from the current stage date, not the old allowances', function () {
    $employee = returnedToGrade5();

    // career_stage_date + 12، مو آخر علاوة قديمة (2021) + 12 = مستحقة من 2022
    expect((new AllowanceCalculationService())->calculateNextAllowanceDate($employee)?->toDateString())
        ->toBe('2025-01-01');
});
