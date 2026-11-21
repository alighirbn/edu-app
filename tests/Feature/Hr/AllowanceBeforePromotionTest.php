<?php

use App\Services\EmployeeCalculation\AllowanceCalculationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * بعد ما يكمل الموظف max_allowances، العلاوة الإضافية تنعطى بس إذا تاريخها قبل الترفيع.
 * القرار لازم يعتمد على تاريخ العلاوة نفسها مو على يوم إعادة الحساب (now)،
 * وإلا علاوة مستحقة ومتأخرة التنفيذ تختفي، أو تطلع علاوة بنفس يوم الترفيع.
 *
 * السيناريو: ماجستير مسكّن بالدرجة 6 المرحلة 3 بتاريخ 2020-01-01.
 * الدرجة 6 = 4 سنين و3 علاوات ← الترفيع 2024-01-01، والعلاوات 2021 و2022 و2023.
 */

beforeEach(function () {
    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }
    DB::table('job_grade_rules')->insert([
        ['job_grade' => 6, 'required_service_years' => 4, 'max_allowances' => 3, 'allowance_amount' => 6, 'can_promote' => true],
        ['job_grade' => 5, 'required_service_years' => 5, 'max_allowances' => 4, 'allowance_amount' => 6, 'can_promote' => true],
    ]);
    DB::table('academic_achievements')->insert(['id' => 9, 'academic_achievement' => 'Master', 'amount' => 9]);
});

afterEach(function () {
    Carbon::setTestNow();
});

function placedMaster(int $stage, string $stageDate, array $allowanceDates): \App\Models\Basic\Employee\Employee
{
    $employee = hrEmployee([
        'job_grade_id' => 6,
        'career_stage_id' => $stage,
        'job_title_id' => null,
        'academic_achievement_id' => 9,
        'job_grade_date' => '2020-01-01',
        'career_stage_date' => $stageDate,
    ]);
    foreach ($allowanceDates as $i => $date) {
        DB::table('allowance_history')->insert([
            'employee_id' => $employee->id, 'job_grade_id' => 6,
            'from_career_stage' => 3 + $i, 'to_career_stage' => 4 + $i,
            'old_salary' => 0, 'new_salary' => 0,
            'allowance_date' => $date, 'effective_date' => $date,
        ]);
    }

    return $employee;
}

it('keeps an overdue allowance that falls before the promotion', function () {
    // العلاوة الثانية مستحقة 2022-01-01 وما تنفّذت، والحساب صار بعد سنة ونص
    Carbon::setTestNow('2023-06-01');
    $employee = placedMaster(4, '2021-01-01', ['2021-01-01']);

    $date = (new AllowanceCalculationService())->calculateNextAllowanceDate($employee);

    expect($date?->toDateString())->toBe('2022-01-01');
});

it('gives no allowance on the promotion date, whatever day it is calculated', function () {
    // بعد العلاوة الثالثة، العلاوة الرابعة تطيح بيوم الترفيع
    $employee = placedMaster(6, '2023-01-01', ['2021-01-01', '2022-01-01', '2023-01-01']);
    $service = new AllowanceCalculationService();

    foreach (['2023-01-01', '2023-01-02', '2023-08-01'] as $today) {
        Carbon::setTestNow($today);
        expect($service->calculateNextAllowanceDate($employee->fresh()))->toBeNull();
    }
});

it('gives the third allowance a year before the promotion', function () {
    Carbon::setTestNow('2022-01-01');
    $employee = placedMaster(5, '2022-01-01', ['2021-01-01', '2022-01-01']);

    $date = (new AllowanceCalculationService())->calculateNextAllowanceDate($employee);

    expect($date?->toDateString())->toBe('2023-01-01');
});

it('explains a missing allowance as awaiting promotion for an imported employee at the max stage', function () {
    // مستورد بدون سجل علاوات: الدرجة 5 بالمرحلة 5 = 4 علاوات (الحد)، الترفيع 2025-01-01
    Carbon::setTestNow('2024-02-01');
    $employee = hrEmployee([
        'job_grade_id' => 5,
        'career_stage_id' => 5,
        'job_title_id' => null,
        'academic_achievement_id' => 9,
        'job_grade_date' => '2020-01-01',
        'career_stage_date' => '2024-01-01',
    ]);

    $details = (new AllowanceCalculationService())->getAllowanceCalculationDetails($employee);

    expect($details['next_allowance_date'])->toBeNull()
        ->and($details['requires_promotion'] ?? false)->toBeTrue();
});
