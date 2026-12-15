<?php

use App\Models\Basic\Employee\Employee;
use App\Models\HR\EmployeePenalty;
use App\Models\HR\PenaltyType;
use App\Services\EmployeeCalculation\AbsenceService;
use App\Services\EmployeeCalculation\AdministrativeOrderService;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use App\Services\EmployeeCalculation\LeaveService;
use App\Services\EmployeeCalculation\PenaltyService;
use App\Services\EmployeeCalculation\PromotionCalculationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| سيناريو كامل: علاوات، ترفيعات، كتب شكر، عقوبات، إجازات، غيابات
|--------------------------------------------------------------------------
| "اليوم" = 2025-06-01
| الموظف الافتراضي: درجة 5 مرحلة 3، بداية الدرجة 2022-01-01، بداية المرحلة 2024-01-01
|   → العلاوة القادمة بدون أي مؤثر = 2024-01-01 + 12 شهر = 2025-01-01
|   → الترفيع القادم بدون أي مؤثر = 2022-01-01 + 48 شهر = 2026-01-01
| كل قيمة متوقعة محسوبة يدوياً من القواعد بـ docs/hr.md.
*/

beforeEach(function () {
    Carbon::setTestNow('2025-06-01');

    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }
    foreach ([3, 4, 5, 6] as $g) {
        foreach (range(1, 11) as $s) {
            DB::table('salary_scales')->insert([
                'job_grade_id' => $g, 'career_stage_id' => $s, 'salary' => scSalary($g, $s),
            ]);
        }
        DB::table('job_grade_rules')->insert([
            'job_grade' => $g, 'required_service_years' => 4, 'max_allowances' => 10,
            'allowance_amount' => 5000, 'can_promote' => true,
        ]);
    }

    DB::table('job_categories')->insert(['id' => 1, 'category_name' => 'إداري']);
    DB::table('job_title')->insert([
        ['id' => 1, 'job_title' => 'T6', 'job_category_id' => 1, 'job_grade_id' => 6],
        ['id' => 2, 'job_title' => 'T5', 'job_category_id' => 1, 'job_grade_id' => 5],
        ['id' => 3, 'job_title' => 'T4', 'job_category_id' => 1, 'job_grade_id' => 4],
        ['id' => 4, 'job_title' => 'T3', 'job_category_id' => 1, 'job_grade_id' => 3],
    ]);
    DB::table('job_title_rules')->insert([
        ['job_category_id' => 1, 'job_title_id' => 1, 'job_grade_id' => 6, 'next_job_title_id' => 2, 'is_active' => true],
        ['job_category_id' => 1, 'job_title_id' => 2, 'job_grade_id' => 5, 'next_job_title_id' => 3, 'is_active' => true],
        ['job_category_id' => 1, 'job_title_id' => 3, 'job_grade_id' => 4, 'next_job_title_id' => 4, 'is_active' => true],
    ]);
    DB::table('academic_achievements')->insert([
        ['id' => 4, 'academic_achievement' => 'متوسطة', 'amount' => 4],
        ['id' => 7, 'academic_achievement' => 'بكالوريوس', 'amount' => 7],
        ['id' => 9, 'academic_achievement' => 'ماجستير', 'amount' => 9],
    ]);
    DB::table('training_courses')->insert(['id' => 1, 'course_name' => 'دورة', 'course_code' => 'C1']);

    foreach ([
        ['attention', 'لفت النظر', 3, 1, true, 1],
        ['warning', 'الإنذار', 6, 2, true, 2],
        ['reprimand', 'التوبيخ', 12, 4, false, 0],
    ] as [$code, $name, $months, $severity, $cancellable, $required]) {
        PenaltyType::create([
            'penalty_code' => $code, 'penalty_name' => $name, 'base_delay_months' => $months,
            'requires_custom_calculation' => false, 'affects_allowance' => true, 'affects_promotion' => true,
            'severity_level' => $severity, 'can_be_cancelled_by_appreciation' => $cancellable,
            'appreciations_required_to_cancel' => $required, 'is_active' => true,
        ]);
    }
});

afterEach(function () {
    Carbon::setTestNow();
});

// ---------------------------------------------------------------- helpers

function scSalary(int $grade, int $stage): int
{
    return (11 - $grade) * 100000 + $stage * 5000;
}

function scEmployee(array $overrides = [], bool $trained = true): int
{
    $nullForeignKeys = array_fill_keys([
        'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id', 'children_count_id',
        'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
        'employee_status_id', 'employment_type_id', 'facility_id', 'gender_id', 'marital_status_id',
        'mother_language_id', 'nationality_id', 'night_watchman_id', 'scientific_title_stage_id',
        'security_guard_id', 'spouse_job_id', 'university_service_id',
    ], null);

    $data = array_merge([
        'full_name' => 'موظف',
        'job_grade_id' => 5,
        'career_stage_id' => 3,
        'job_title_id' => 2,
        'academic_achievement_id' => 7,
        'is_certificate_matching' => true,
        'appointment_date' => '2015-01-01',
        'job_grade_date' => '2022-01-01',
        'career_stage_date' => '2024-01-01',
    ], $overrides);
    $data['nominal_salary'] = scSalary($data['job_grade_id'], $data['career_stage_id']);

    $id = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, $data));

    if ($trained) {
        DB::table('employee_training_course')->insert([
            'employee_id' => $id, 'training_course_id' => 1, 'completion_date' => '2022-06-01',
        ]);
    }

    return $id;
}

function scLetter(int $employeeId, string $date, string $category = 'regular', string $status = 'issued'): int
{
    static $n = 0;
    $n++;

    $letterId = DB::table('appreciation_letters')->insertGetId([
        'title' => "شكر {$n}", 'letter_number' => "L-{$n}", 'letter_date' => $date,
        'year' => (int) substr($date, 0, 4), 'type' => 'individual',
        'status' => $status, 'letter_category' => $category,
    ]);
    DB::table('appreciation_letter_employees')->insert([
        'appreciation_letter_id' => $letterId, 'employee_id' => $employeeId,
    ]);

    return $letterId;
}

function scPenalty(int $employeeId, string $code, string $date): EmployeePenalty
{
    $typeId = PenaltyType::where('penalty_code', $code)->value('id');

    return (new PenaltyService())->addPenalty(Employee::findOrFail($employeeId), $typeId, Carbon::parse($date), "P-{$code}");
}

function scLeaveTypeId(string $name): int
{
    return (int) DB::table('leave_types')->where('name', $name)->value('id');
}

/** يعيد الحساب ويرجع [العلاوة القادمة، الترفيع القادم] */
function scDates(int $employeeId): array
{
    (new EmployeeRecalculationService())->recalculateSingleEmployee($employeeId);
    $e = Employee::findOrFail($employeeId);

    return [
        $e->next_allowance_date ? Carbon::parse($e->next_allowance_date)->toDateString() : null,
        $e->next_promotion_date ? Carbon::parse($e->next_promotion_date)->toDateString() : null,
    ];
}

// ---------------------------------------------------------------- 1. بدون مؤثرات

test('01 موظف بدون أي مؤثر: علاوة بعد 12 شهر وترفيع بعد 4 سنوات', function () {
    expect(scDates(scEmployee()))->toBe(['2025-01-01', '2026-01-01']);
});

// ---------------------------------------------------------------- 2. كتب الشكر

test('02 كتابين شكر اعتياديين: تقديم شهرين للعلاوة والترفيع', function () {
    $id = scEmployee();
    scLetter($id, '2024-03-01');
    scLetter($id, '2024-08-01');

    expect(scDates($id))->toBe(['2024-11-01', '2025-11-01']);
});

test('03 خمسة كتب اعتيادية: الحد 3 أشهر فقط', function () {
    $id = scEmployee();
    foreach (['2024-02-01', '2024-03-01', '2024-04-01', '2024-05-01', '2024-06-01'] as $d) {
        scLetter($id, $d);
    }

    expect(scDates($id))->toBe(['2024-10-01', '2025-10-01']);
});

test('04 كتاب رئيس وزراء + 3 اعتيادية: 6 + 2 = 8 أشهر', function () {
    $id = scEmployee();
    scLetter($id, '2024-02-01', 'prime_minister');
    foreach (['2024-03-01', '2024-04-01', '2024-05-01'] as $d) {
        scLetter($id, $d);
    }

    expect(scDates($id))->toBe(['2024-05-01', '2025-05-01']);
});

test('05 كتابين رئيس وزراء: 12 شهر (العلاوة تستحق من يوم دخول المرحلة)', function () {
    $id = scEmployee();
    scLetter($id, '2024-02-01', 'prime_minister');
    scLetter($id, '2024-03-01', 'prime_minister');

    expect(scDates($id))->toBe(['2024-01-01', '2025-01-01']);
});

test('06 كتاب شكر قبل دخول المرحلة الحالية: ما ينحسب', function () {
    $id = scEmployee();
    scLetter($id, '2023-06-01');

    expect(scDates($id))->toBe(['2025-01-01', '2026-01-01']);
});

test('07 كتاب شكر مسودة (غير صادر): لازم ما ينحسب', function () {
    $id = scEmployee();
    scLetter($id, '2024-06-01', 'regular', 'draft');

    expect(scDates($id))->toBe(['2025-01-01', '2026-01-01']);
});

// ---------------------------------------------------------------- 3. العقوبات

test('08 لفت نظر: تأخير 3 أشهر', function () {
    $id = scEmployee();
    scPenalty($id, 'attention', '2024-03-01');

    expect(scDates($id))->toBe(['2025-04-01', '2026-04-01']);
});

test('09 لفت نظر + إنذار: تنطبق الأشد فقط (6 أشهر) مو المجموع', function () {
    $id = scEmployee();
    scPenalty($id, 'attention', '2024-03-01');
    scPenalty($id, 'warning', '2024-05-01');

    expect(scDates($id))->toBe(['2025-07-01', '2026-07-01']);
});

test('10 توبيخ بالمرحلة السابقة: ما يأخر العلاوة الحالية بس يأخر الترفيع سنة', function () {
    $id = scEmployee();
    scPenalty($id, 'reprimand', '2023-06-01');

    expect(scDates($id))->toBe(['2025-01-01', '2027-01-01']);
});

test('11 كتاب شكر + لفت نظر: 12 − 1 + 3 = 14 شهر', function () {
    $id = scEmployee();
    scLetter($id, '2024-06-01');
    scPenalty($id, 'attention', '2024-03-01');

    expect(scDates($id))->toBe(['2025-03-01', '2026-03-01']);
});

test('12 إلغاء لفت نظر بكتاب شكر اعتيادي: تروح العقوبة ويروح الكتاب', function () {
    $id = scEmployee();
    $penalty = scPenalty($id, 'attention', '2024-03-01');
    $letter = scLetter($id, '2024-04-01');

    (new PenaltyService())->cancelPenaltyByAppreciation($penalty->id, [$letter], 'C-1');

    expect($penalty->fresh()->status)->toBe('cancelled')
        ->and(scDates($id))->toBe(['2025-01-01', '2026-01-01']);
});

test('13 إلغاء لفت نظر بكتاب رئيس وزراء: الكتاب لازم ينحسب مستعمل', function () {
    $id = scEmployee();
    $penalty = scPenalty($id, 'attention', '2024-03-01');
    $letter = scLetter($id, '2024-04-01', 'prime_minister');

    (new PenaltyService())->cancelPenaltyByAppreciation($penalty->id, [$letter], 'C-1');

    expect($penalty->fresh()->status)->toBe('cancelled')
        ->and(scDates($id))->toBe(['2025-01-01', '2026-01-01']);
});

// ---------------------------------------------------------------- 4. الإجازات والغيابات

test('14 إجازة سنة بدون راتب: ما تأثر قبل الانفكاك، وبعد الانفكاك والمباشرة تأخر سنة', function () {
    $id = scEmployee();
    $leaves = new LeaveService();
    $leave = $leaves->addLeave(
        Employee::findOrFail($id), scLeaveTypeId('إجازة سنة بدون راتب'),
        Carbon::parse('2024-03-01'), Carbon::parse('2025-02-28'), 'LV-1', Carbon::parse('2024-02-20')
    );

    expect(scDates($id))->toBe(['2025-01-01', '2026-01-01']);

    $leaves->recordRelease($leave->id, Carbon::parse('2024-03-01'), 'R-1', Carbon::parse('2024-03-01'));
    $leaves->recordReturn($leave->id, Carbon::parse('2025-03-01'), 'B-1', Carbon::parse('2025-03-01'));

    expect(scDates($id))->toBe(['2026-01-01', '2027-01-01']);
});

test('15 إجازة براتب: ما تأثر حتى بعد الانفكاك', function () {
    $id = scEmployee();
    $leaves = new LeaveService();
    $leave = $leaves->addLeave(
        Employee::findOrFail($id), scLeaveTypeId('إجازة براتب'),
        Carbon::parse('2024-03-01'), Carbon::parse('2024-09-01'), 'LV-2', Carbon::parse('2024-02-20')
    );
    $leaves->recordRelease($leave->id, Carbon::parse('2024-03-01'), 'R-2', Carbon::parse('2024-03-01'));
    $leaves->recordReturn($leave->id, Carbon::parse('2024-09-01'), 'B-2', Carbon::parse('2024-09-01'));

    expect(scDates($id))->toBe(['2025-01-01', '2026-01-01']);
});

test('16 غياب 30 يوم: تأخير شهر', function () {
    $id = scEmployee();
    (new AbsenceService())->addAbsence(
        Employee::findOrFail($id), Carbon::parse('2024-05-01'), Carbon::parse('2024-05-30'),
        [], 'AB-1', Carbon::parse('2024-06-01')
    );

    expect(scDates($id))->toBe(['2025-02-01', '2026-02-01']);
});

/** إجازة معين متفرغ (ما تأثر على الخدمة، وكتب الشكر خلالها بدون قدم) من 2024-03-01 لـ 2024-09-01 */
function scFullTimeCompanionLeave(int $employeeId, ?string $return = '2024-09-01'): void
{
    $typeId = DB::table('leave_types')->insertGetId([
        'name' => 'اجازة معين متفرغ (سنتين)', 'affects_service' => 'none',
        'appreciation_credit' => false, 'duration_months' => 24, 'is_active' => true,
    ]);
    $leaves = new LeaveService();
    $leave = $leaves->addLeave(
        Employee::findOrFail($employeeId), $typeId,
        Carbon::parse('2024-03-01'), Carbon::parse('2026-03-01'), 'LV-M', Carbon::parse('2024-02-20')
    );
    $leaves->recordRelease($leave->id, Carbon::parse('2024-03-01'), 'R-M', Carbon::parse('2024-03-01'));
    if ($return) {
        $leaves->recordReturn($leave->id, Carbon::parse($return), 'B-M', Carbon::parse($return));
    }
}

test('32 معين متفرغ: كتاب خلال الإجازة بدون قدم، وقبل الانفكاك أو يوم المباشرة ينحسب', function () {
    $id = scEmployee();
    scFullTimeCompanionLeave($id);
    scLetter($id, '2024-05-01');                    // خلال الإجازة
    scLetter($id, '2024-05-01', 'prime_minister'); // خلال الإجازة

    expect(scDates($id))->toBe(['2025-01-01', '2026-01-01']);

    scLetter($id, '2024-02-01'); // قبل الانفكاك
    scLetter($id, '2024-09-01'); // يوم المباشرة

    expect(scDates($id))->toBe(['2024-11-01', '2025-11-01']);

    $service = new \App\Services\EmployeeCalculation\AppreciationService();
    $employee = Employee::findOrFail($id);
    expect(count($service->getAvailableLettersForEmployee($employee, Carbon::parse('2024-01-01'))))->toBe(2)
        ->and($service->getUnusedLettersCountBatch(collect([$employee]))[$id])->toBe(2);
});

test('33 معين متفرغ بدون مباشرة: الفترة مفتوحة والكتاب ما ينحسب ولا يتطبق كمتأخر', function () {
    $id = scEmployee();
    scFullTimeCompanionLeave($id, null);
    $letter = \App\Models\HR\AppreciationLetter::find(scLetter($id, '2025-03-01'));

    expect(scDates($id))->toBe(['2025-01-01', '2026-01-01'])
        ->and((new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->plan(Employee::find($id), $letter)['status'])
        ->toBe('no_credit_leave');
});

test('34 معين متفرغ: كتاب خلال الإجازة يلغي لفت النظر', function () {
    $id = scEmployee();
    $penalty = scPenalty($id, 'attention', '2024-02-01');
    scFullTimeCompanionLeave($id);
    $letter = scLetter($id, '2024-05-01');

    (new PenaltyService())->cancelPenaltyByAppreciation($penalty->id, [$letter], 'C-M');

    expect($penalty->fresh()->status)->toBe('cancelled')
        ->and(scDates($id))->toBe(['2025-01-01', '2026-01-01']);
});

test('35 كتاب رئيس وزراء ثالث بالخدمة: يُحسب اعتيادي (شهر) حتى لو الأولين قبل المرحلة', function () {
    $id = scEmployee();
    scLetter($id, '2023-03-01', 'prime_minister');
    scLetter($id, '2023-06-01', 'prime_minister');
    scLetter($id, '2024-02-01', 'prime_minister');

    expect(scDates($id))->toBe(['2024-12-01', '2025-12-01']);
});

test('36 أول كتابين رئيس وزراء بالتاريخ هم المؤثرين، والثالث ينصرف شهر', function () {
    $id = scEmployee();
    $third = scLetter($id, '2024-06-01', 'prime_minister');
    $first = scLetter($id, '2024-02-01', 'prime_minister');
    $second = scLetter($id, '2024-03-01', 'prime_minister');

    $service = new \App\Services\EmployeeCalculation\AppreciationService();
    $letters = collect($service->getEmployeeAppreciationLetters(Employee::find($id)))->keyBy('id');

    expect($letters[$first]['credit_months'])->toBe(6)
        ->and($letters[$second]['credit_months'])->toBe(6)
        ->and($letters[$third]['credit_months'])->toBe(1)
        ->and($letters[$third]['pm_over_limit'])->toBeTrue()
        ->and(array_column($service->getAvailablePmLettersForEmployee(Employee::find($id), \Carbon\Carbon::parse('2024-01-01')), 'id'))
        ->toEqualCanonicalizing([$first, $second])
        ->and(scDates($id))->toBe(['2024-01-01', '2025-01-01']);
});

// ---------------------------------------------------------------- 4.1 علاوة أو ترفيع؟ (قرار واحد)

test('19 خلص علاواته وعنوانه بلا عنوان تالي: يظهر بقائمة الترفيع فقط مع تنبيه، مو بالقائمتين', function () {
    DB::table('job_grade_rules')->where('job_grade', 5)->update(['max_allowances' => 2]);
    // عنوان T4 (قاعدته بالدرجة 4 فقط) بموظف بالدرجة 5 = ما معرّف عنوان تالي (مثل حالة "معاون خدمة اقدم" بالدرجة 8)
    $id = scEmployee(['job_title_id' => 3, 'job_grade_date' => '2021-01-01']);

    // المرحلة 3 = علاوتين = الحد، والترفيع استحق 2025-01-01
    expect(scDates($id))->toBe([null, '2025-01-01']);

    $service = new AdministrativeOrderService();
    $promotionList = $service->getEligibleEmployeesForPromotion([$id])['employees'];

    expect($service->getEligibleEmployeesForAllowance([$id])['employees'])->toHaveCount(0)
        ->and($promotionList)->toHaveCount(1)
        ->and($promotionList->first()->has_next_job_title)->toBeFalse();

    // ما يدخل أمر الترفيع حتى يتصحح العنوان
    $created = $service->createPromotionOrder([$id]);
    expect($created['success'])->toBeFalse()
        ->and($created['message'])->toContain('بدون عنوان وظيفي تالي');
});

test('20 خلص علاواته ووصل حد شهادته: يكمل بالعلاوات وما يظهر بقائمة الترفيع', function () {
    DB::table('job_grade_rules')->where('job_grade', 4)->update(['max_allowances' => 2]);
    // متوسطة = حد الترفيع الدرجة 4
    $id = scEmployee(['job_grade_id' => 4, 'job_title_id' => 3, 'academic_achievement_id' => 4, 'job_grade_date' => '2021-01-01']);

    expect(scDates($id))->toBe(['2025-01-01', null]);

    $service = new AdministrativeOrderService();
    expect($service->getEligibleEmployeesForAllowance([$id])['employees'])->toHaveCount(1)
        ->and($service->getEligibleEmployeesForPromotion([$id])['employees'])->toHaveCount(0);
});

// ---------------------------------------------------------------- مساعدات المسار الوظيفي (نقطة بداية المستورد)
// الحالات 21–24 كانت لتصويب المسار، وانشال (2026-11-21): التصويب صار بأمر التصويب (37–43).

function scBaseline(int $employeeId): \App\Models\HR\EmployeeCareerTimeline
{
    return (new \App\Services\EmployeeCalculation\CareerTimelineService())
        ->createInitialBaseline(Employee::findOrFail($employeeId));
}

function scGradeDate(int $employeeId): string
{
    return Carbon::parse(Employee::findOrFail($employeeId)->job_grade_date)->toDateString();
}

// ---------------------------------------------------------------- 4.3 كتاب شكر متأخر لحدث منفّذ

function scUserId(): int
{
    return \App\Models\User::forceCreate([
        'name' => 'hr', 'email' => uniqid() . '@test.local', 'password' => bcrypt('x'),
        'department_id' => 1, 'url_address' => str_repeat('a', 60), 'Status' => 'active',
    ])->id;
}

/** موظف بالدرجة 4 مرحلة 2 مع تاريخ: علاوتين بالدرجة 5، ترفيع، علاوة بالدرجة 4 */
function scEmployeeWithHistory(): int
{
    $id = scEmployee([
        'job_grade_id' => 4, 'career_stage_id' => 2, 'job_title_id' => 3,
        'job_grade_date' => '2024-01-01', 'career_stage_date' => '2025-01-01',
    ]);
    $row = fn ($from, $to, $grade, $date) => ['employee_id' => $id, 'from_career_stage' => $from, 'to_career_stage' => $to,
        'job_grade_id' => $grade, 'old_salary' => 0, 'new_salary' => 0, 'allowance_date' => $date, 'effective_date' => $date];
    DB::table('allowance_history')->insert([
        $row(1, 2, 5, '2022-01-01'),
        $row(2, 3, 5, '2023-01-01'),
        $row(1, 2, 4, '2025-01-01'),
    ]);
    DB::table('promotion_history')->insert([
        'employee_id' => $id, 'from_job_grade' => 5, 'to_job_grade' => 4, 'from_career_stage' => 3, 'to_career_stage' => 1,
        'old_salary' => 0, 'new_salary' => 0, 'promotion_date' => '2024-01-01', 'promotion_type' => 'regular',
    ]);

    return $id;
}

function scHistoryDates(int $id): array
{
    return [
        'allowances' => DB::table('allowance_history')->where('employee_id', $id)->orderBy('id')->pluck('allowance_date')->map(fn ($d) => substr($d, 0, 10))->all(),
        'promotion' => substr(DB::table('promotion_history')->where('employee_id', $id)->value('promotion_date'), 0, 10),
        'grade_date' => scGradeDate($id),
        'stage_date' => Carbon::parse(Employee::find($id)->career_stage_date)->toDateString(),
    ];
}

test('26 كتاب متأخر لعلاوة منفّذة بأمر: العلاوة والمرحلة والعلاوة الجاية ترجع شهر', function () {
    $id = scEmployee();
    scDates($id);
    $service = new AdministrativeOrderService();
    $order = $service->createAllowanceOrder([$id]);
    $service->issueOrder($order['order_id'], 'AO-1', '2025-06-01');
    $service->executeOrder($order['order_id'], Carbon::parse('2025-06-01'));

    $letter = \App\Models\HR\AppreciationLetter::find(scLetter($id, '2024-06-01'));
    $result = (new \App\Services\EmployeeCalculation\LateAppreciationLetterService())
        ->apply(Employee::find($id), $letter, scUserId(), 'COR-1', '2025-06-10');

    expect($result['success'])->toBeTrue()
        ->and(DB::table('allowance_history')->where('employee_id', $id)->value('allowance_date'))->toStartWith('2024-12-01')
        ->and(Carbon::parse(Employee::find($id)->career_stage_date)->toDateString())->toBe('2024-12-01')
        ->and(scDates($id)[0])->toBe('2025-12-01')
        ->and(DB::table('appreciation_letter_usage')->where('appreciation_letter_id', $letter->id)->value('used_for'))->toBe('allowance')
        ->and(DB::table('employee_data_corrections')->where('employee_id', $id)->where('field_name', 'late_appreciation_letter')->value('notes'))->toContain('COR-1');
});

test('27 علاوتين وترفيع: كتاب بفترة العلاوة الثانية يزيحها والترفيع وكل اللي بعده', function () {
    $id = scEmployeeWithHistory();
    $letter = \App\Models\HR\AppreciationLetter::find(scLetter($id, '2022-06-01'));

    $result = (new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->apply(Employee::find($id), $letter, scUserId());

    expect($result['success'])->toBeTrue()
        ->and(scHistoryDates($id))->toBe([
            'allowances' => ['2022-01-01', '2022-12-01', '2024-12-01'],
            'promotion' => '2023-12-01',
            'grade_date' => '2023-12-01',
            'stage_date' => '2024-12-01',
        ])
        // العلاوة الجاية بالدرجة 4 = آخر علاوة + 12، والترفيع الجاي = بداية الدرجة 4 + 4 سنوات
        ->and(scDates($id))->toBe(['2025-12-01', '2027-12-01']);
});

test('28 كتاب بالفترة بعد آخر علاوة وقبل الترفيع: يزيح الترفيع واللي بعده بس', function () {
    $id = scEmployeeWithHistory();
    $letter = \App\Models\HR\AppreciationLetter::find(scLetter($id, '2023-06-01'));

    $plan = (new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->plan(Employee::find($id), $letter);
    expect($plan['event']['type'])->toBe('promotion');

    (new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->apply(Employee::find($id), $letter, scUserId());

    expect(scHistoryDates($id))->toBe([
        'allowances' => ['2022-01-01', '2023-01-01', '2024-12-01'],
        'promotion' => '2023-12-01',
        'grade_date' => '2023-12-01',
        'stage_date' => '2024-12-01',
    ]);
});

test('29 العلاوة واصلة السقف (3 كتب): الكتاب ما يتطبق وما يتغيّر شي', function () {
    $id = scEmployeeWithHistory();
    foreach (['2022-02-01', '2022-03-01', '2022-04-01'] as $d) {
        DB::table('appreciation_letter_usage')->insert([
            'appreciation_letter_id' => scLetter($id, $d), 'employee_id' => $id, 'used_for' => 'allowance',
            'used_date' => '2023-01-01', 'year' => 2023, 'used_at_grade' => 5, 'used_at_stage' => 2, 'months_credited' => 1,
        ]);
    }
    $letter = \App\Models\HR\AppreciationLetter::find(scLetter($id, '2022-06-01'));
    $before = scHistoryDates($id);

    $result = (new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->apply(Employee::find($id), $letter, scUserId());

    expect($result['success'])->toBeFalse()
        ->and($result['status'])->toBe('over_cap')
        ->and(scHistoryDates($id))->toBe($before)
        ->and(DB::table('appreciation_letter_usage')->where('appreciation_letter_id', $letter->id)->exists())->toBeFalse();
});

test('30 موظف مستورد: كتاب قبل بداية مرحلته يرجّع المرحلة والعلاوة الجاية والترفيع', function () {
    $id = scEmployee();
    scBaseline($id);
    $letter = \App\Models\HR\AppreciationLetter::find(scLetter($id, '2023-06-01'));

    $result = (new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->apply(Employee::find($id), $letter, scUserId());

    expect($result['success'])->toBeTrue()
        ->and(Carbon::parse(Employee::find($id)->career_stage_date)->toDateString())->toBe('2023-12-01')
        ->and(scGradeDate($id))->toBe('2022-01-01')
        // الكتاب انصرف لعلاوة بالدرجة 5 فيقدّم ترفيعها شهر
        ->and(scDates($id))->toBe(['2024-12-01', '2025-12-01']);
});

test('31 كتاب ضمن المرحلة الحالية: مو متأخر، ينحسب تلقائياً', function () {
    $id = scEmployee();
    $letter = \App\Models\HR\AppreciationLetter::find(scLetter($id, '2024-06-01'));

    expect((new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->plan(Employee::find($id), $letter)['status'])->toBe('not_late');
});

// ---------------------------------------------------------------- 4.8 أمر التصويب

/** أمر تصويب يدوي. الأحداث بالترتيب: 0 علاوة 5 (2022)، 1 علاوة 5 (2023)، 2 ترفيع 5←4 (2024)، 3 علاوة 4 (2025) */
function scCorrect(int $id, int $index, string $newDate, array $extra = [], bool $persist = true): array
{
    return (new \App\Services\EmployeeCalculation\CorrectionOrderService())->create(Employee::find($id), array_merge([
        'event_index' => $index, 'new_date' => $newDate, 'reason_type' => 'leave_not_counted',
    ], $extra), scUserId(), $persist);
}

test('37 إجازة ما انحسبت: العلاوة تتأخر 6 أشهر والترفيع والعلاوة اللي بعده يزحفون، والأمر يحفظ قبل وبعد', function () {
    $id = scEmployeeWithHistory();

    $result = scCorrect($id, 1, '2023-07-01', ['order_number' => 'T-5', 'order_date' => '2025-06-01']);
    $order = $result['order']->fresh('lines');

    expect($result['success'])->toBeTrue()
        ->and(scHistoryDates($id))->toBe([
            'allowances' => ['2022-01-01', '2023-07-01', '2025-07-01'],
            'promotion' => '2024-07-01',
            'grade_date' => '2024-07-01',
            'stage_date' => '2025-07-01',
        ])
        ->and(scDates($id))->toBe(['2026-07-01', '2028-07-01'])
        ->and($order->lines->map(fn ($l) => [$l->event_type, $l->is_anchor, $l->old_date->toDateString(), $l->new_date->toDateString(), $l->from_label, $l->to_label])->all())->toBe([
            ['allowance', true, '2023-01-01', '2023-07-01', '5 / 2', '5 / 3'],
            ['promotion', false, '2024-01-01', '2024-07-01', '5 / 3', '4 / 1'],
            ['allowance', false, '2025-01-01', '2025-07-01', '4 / 1', '4 / 2'],
        ])
        ->and($order->lines->first()->shift_label)->toBe('تأخير 6 أشهر')
        ->and($order->next_allowance_date_before->toDateString())->toBe('2026-01-01')
        ->and($order->next_allowance_date_after->toDateString())->toBe('2026-07-01')
        ->and($order->next_promotion_date_before->toDateString())->toBe('2028-01-01')
        ->and($order->next_promotion_date_after->toDateString())->toBe('2028-07-01')
        ->and(DB::table('employee_data_corrections')->where('employee_id', $id)->where('field_name', 'correction_order')->value('notes'))->toContain('T-5');
});

test('38 تاريخ زحف يحدده المستخدم: الترفيع وما بعده ما يتغيرون، فتاريخ الدرجة والمرحلة يبقون', function () {
    $id = scEmployeeWithHistory();

    $result = scCorrect($id, 1, '2022-12-01', ['reason_type' => 'appreciation_letter', 'overrides' => [2 => '2024-01-01', 3 => '2025-01-01']]);

    expect($result['order']->lines)->toHaveCount(1)
        ->and($result['order']->lines->first()->shift_label)->toBe('تقديم شهر واحد')
        ->and(scHistoryDates($id))->toBe([
            'allowances' => ['2022-01-01', '2022-12-01', '2025-01-01'],
            'promotion' => '2024-01-01',
            'grade_date' => '2024-01-01',
            'stage_date' => '2025-01-01',
        ]);
});

test('39 التصويب ما يكسر الترتيب: تاريخ قبل الاستحقاق السابق يُرفض وما يتغيّر شي', function () {
    $id = scEmployeeWithHistory();
    $before = scHistoryDates($id);

    $result = scCorrect($id, 1, '2021-12-01');

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('لازم يكون بعد')
        ->and(scHistoryDates($id))->toBe($before)
        ->and(\App\Models\Hr\CorrectionOrder::count())->toBe(0);
});

test('40 المعاينة تعطي نفس نتيجة الحفظ وما تكتب شي', function () {
    $id = scEmployeeWithHistory();
    $before = scHistoryDates($id);

    $preview = scCorrect($id, 1, '2023-07-01', [], false);

    expect($preview['success'])->toBeTrue()
        ->and($preview['order']->next_allowance_date_after->toDateString())->toBe('2026-07-01')
        ->and($preview['order']->next_promotion_date_after->toDateString())->toBe('2028-07-01')
        ->and($preview['order']->lines)->toHaveCount(3)
        ->and(scHistoryDates($id))->toBe($before)
        ->and(\App\Models\Hr\CorrectionOrder::count())->toBe(0)
        ->and(DB::table('employee_data_corrections')->count())->toBe(0);
});

test('41 موظف مستورد: تصويب بداية مرحلته يغيّر العلاوة القادمة بس، وتاريخ الدرجة يبقى', function () {
    $id = scEmployee();
    scBaseline($id);

    $result = scCorrect($id, 0, '2024-03-01');

    expect($result['order']->lines->first()->is_pre_import)->toBeTrue()
        ->and(Carbon::parse(Employee::find($id)->career_stage_date)->toDateString())->toBe('2024-03-01')
        ->and(scGradeDate($id))->toBe('2022-01-01')
        ->and(Carbon::parse(\App\Models\HR\EmployeeCareerTimeline::forEmployee($id)->importedBaseline()->value('imported_career_stage_date'))->toDateString())->toBe('2024-03-01')
        ->and(scDates($id))->toBe(['2025-03-01', '2026-01-01']);
});

test('42 كتاب شكر متأخر ينشئ أمر تصويب بسطر لكل استحقاق انزاح', function () {
    $id = scEmployeeWithHistory();
    $letter = \App\Models\HR\AppreciationLetter::find(scLetter($id, '2022-06-01'));

    $result = (new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->apply(Employee::find($id), $letter, scUserId(), 'COR-2', '2025-06-10');
    $order = \App\Models\Hr\CorrectionOrder::with('lines')->find($result['correction_order_id']);

    expect($order->reason_type)->toBe('appreciation_letter')
        ->and($order->appreciation_letter_id)->toBe($letter->id)
        ->and($order->order_number)->toBe('COR-2')
        ->and($order->reason_text)->toContain($letter->letter_number)
        ->and($order->lines->pluck('new_date')->map->toDateString()->all())->toBe(['2022-12-01', '2023-12-01', '2024-12-01'])
        ->and($order->lines->first()->is_anchor)->toBeTrue()
        ->and($order->next_allowance_date_after->toDateString())->toBe('2025-12-01');
});

test('43 كتاب مختار بالتصويب ينسجّل مستعمل ويقدّم الترفيع بنفس الدرجة', function () {
    $id = scEmployee();
    scBaseline($id);
    $letterId = scLetter($id, '2023-06-01');

    scCorrect($id, 0, '2023-12-01', ['reason_type' => 'appreciation_letter', 'letter_ids' => [$letterId]]);

    $usage = DB::table('appreciation_letter_usage')->where('appreciation_letter_id', $letterId)->first();
    expect($usage->used_for)->toBe('allowance_correction')
        ->and((int) $usage->months_credited)->toBe(1)
        // نفس نتيجة الحالة 30 (الكتاب المتأخر)
        ->and(scDates($id))->toBe(['2024-12-01', '2025-12-01'])
        ->and((new \App\Services\EmployeeCalculation\CorrectionOrderService())->candidateLetters(Employee::find($id)))->toBe([]);
});

// ---------------------------------------------------------------- 4.2 حد ترفيع الدبلوم: المطابقة وسنوات الخدمة

/**
 * موظف دبلوم بالدرجة 4 مرحلة 2: بداية الدرجة 2024-01-01 ← الترفيع الطبيعي 2028-01-01، والعلاوة 2026-01-01.
 * $teaching = عنوانه بفئة تدريسية (is_teaching).
 */
function scDiploma(array $overrides = [], bool $teaching = false): int
{
    DB::table('academic_achievements')->insertOrIgnore(['id' => 6, 'academic_achievement' => 'دبلوم', 'amount' => 6]);
    if ($teaching) {
        DB::table('job_categories')->insertOrIgnore(['id' => 2, 'category_name' => 'معلم', 'is_teaching' => true]);
        DB::table('job_title')->insertOrIgnore(['id' => 13, 'job_title' => 'معلم اقدم', 'job_category_id' => 2, 'job_grade_id' => 4]);
        DB::table('job_title')->insertOrIgnore(['id' => 12, 'job_title' => 'معلم اول', 'job_category_id' => 2, 'job_grade_id' => 3]);
    }

    return scEmployee(array_merge([
        'job_grade_id' => 4, 'career_stage_id' => 2, 'job_title_id' => $teaching ? 13 : 3,
        'academic_achievement_id' => 6, 'is_certificate_matching' => true,
        'appointment_date' => '2010-01-01', 'job_grade_date' => '2024-01-01', 'career_stage_date' => '2025-01-01',
    ], $overrides));
}

test('44 دبلوم مطابق بعنوان إداري: الترفيع للدرجة 3 ينتظر 20 سنة خدمة من التعيين، والعلاوات تستمر', function () {
    $waits = scDiploma();                                          // التعيين 2010 ← 20 سنة = 2030-01-01
    $enough = scDiploma(['appointment_date' => '2006-01-01']);    // 20 سنة = 2026 قبل الترفيع الطبيعي

    expect(scDates($waits))->toBe(['2026-01-01', '2030-01-01'])
        ->and(scDates($enough))->toBe(['2026-01-01', '2028-01-01']);
});

test('45 دبلوم مطابق بالدرجة 3: الترفيع للدرجة 2 ينتظر 25 سنة خدمة', function () {
    $id = scDiploma(['job_grade_id' => 3, 'job_title_id' => 4, 'appointment_date' => '2005-01-01']); // 25 سنة = 2030-01-01

    expect(scDates($id)[1])->toBe('2030-01-01');
});

test('46 عنوان معلم: ما يخضع لشرط الخدمة ولا للمطابقة', function () {
    $teacher = scDiploma([], true);
    $mismatchedTeacher = scDiploma(['is_certificate_matching' => false], true);
    $mismatchedAdmin = scDiploma(['is_certificate_matching' => false]);

    expect(scDates($teacher))->toBe(['2026-01-01', '2028-01-01'])
        ->and(scDates($mismatchedTeacher))->toBe(['2026-01-01', '2028-01-01'])
        // إداري غير مطابق: حده الدرجة 4، يكمل بالعلاوات
        ->and(scDates($mismatchedAdmin))->toBe(['2026-01-01', null]);
});

test('47 بدون تاريخ تعيين: تنحسب الخبرة المدخلة يدوياً', function () {
    $enough = scDiploma(['appointment_date' => null, 'experience_years' => 22]);
    $short = scDiploma(['appointment_date' => null, 'experience_years' => 5]);

    expect(scDates($enough)[1])->toBe('2028-01-01')
        ->and(scDates($short)[1])->toBeNull()
        // واقف بالدرجة 4: علاواته بعد المرحلة 11 من مسار يبدأ بدرجته، مو من حده (2)
        ->and((new \App\Services\EmployeeCalculation\PromotionLimitService())->getAllowancePathAfterLimit(Employee::find($short))[0]['grade'])->toBe(4);
});

test('48 معلم دبلوم: الحد الأعلى الدرجة 2 ويستمر بالعلاوات، والمعلم الجامعي يترفّع للأولى', function () {
    // الدرجة 2 (بداية الدرجة 2024-01-01، 4 سنين) + فئة تدريسية بعنواني الدرجة 3 و2
    DB::table('job_grade_rules')->insert(['job_grade' => 2, 'required_service_years' => 4, 'max_allowances' => 10, 'allowance_amount' => 5000, 'can_promote' => true]);
    foreach (range(1, 11) as $st) {
        DB::table('salary_scales')->insert(['job_grade_id' => 2, 'career_stage_id' => $st, 'salary' => scSalary(2, $st)]);
    }
    DB::table('job_categories')->insert(['id' => 3, 'category_name' => 'معلم جامعي', 'is_teaching' => true]);
    DB::table('job_title')->insert([
        ['id' => 21, 'job_title' => 'معلم جامعي اقدم', 'job_category_id' => 3, 'job_grade_id' => 3],
        ['id' => 22, 'job_title' => 'معلم جامعي اقدم ثاني', 'job_category_id' => 3, 'job_grade_id' => 2],
    ]);
    DB::table('job_title')->insert(['id' => 23, 'job_title' => 'T2', 'job_category_id' => 1, 'job_grade_id' => 2]);
    $at = fn ($grade, $title, $cert) => scEmployee([
        'job_grade_id' => $grade, 'career_stage_id' => 2, 'job_title_id' => $title, 'academic_achievement_id' => $cert,
        'job_grade_date' => '2024-01-01', 'career_stage_date' => '2025-01-01',
    ]);

    DB::table('academic_achievements')->insertOrIgnore(['id' => 6, 'academic_achievement' => 'دبلوم', 'amount' => 6]);

    expect(scDates($at(3, 21, 6)))->toBe(['2026-01-01', '2028-01-01'])  // معلم دبلوم بالدرجة 3: يترفّع للثانية بدون شرط خدمة
        ->and(scDates($at(2, 22, 6)))->toBe(['2026-01-01', null])        // معلم دبلوم بالدرجة 2: علاوات بس
        ->and(scDates($at(2, 22, 7)))->toBe(['2026-01-01', '2028-01-01']) // معلم بكالوريوس: يترفّع للأولى
        ->and(scDates($at(2, 23, 7)))->toBe(['2026-01-01', '2028-01-01']); // الإداري البكالوريوس يترفّع للأولى
});

test('49 العنوان التدريسي معفى من شرط الدورة للترفيع، والإداري لا', function () {
    // بكالوريوس بالدرجة 4 بدون دورة، بداية الدرجة 2020 ← مستحق الترفيع اليوم
    $teacher = scDiploma(['academic_achievement_id' => 7, 'job_grade_date' => '2020-01-01'], true);
    $admin = scDiploma(['academic_achievement_id' => 7, 'job_grade_date' => '2020-01-01']);
    DB::table('employee_training_course')->whereIn('employee_id', [$teacher, $admin])->delete();
    scDates($teacher);
    scDates($admin);

    $promotion = new PromotionCalculationService();
    expect($promotion->trainingExemptionReason(Employee::find($teacher)))->toBe('معفى (عنوان تدريسي)')
        ->and($promotion->trainingExemptionReason(Employee::find($admin)))->toBeNull()
        ->and($promotion->isEligibleForPromotion(Employee::find($teacher)))->toBeTrue()
        ->and($promotion->isEligibleForPromotion(Employee::find($admin)))->toBeFalse();

    $list = (new AdministrativeOrderService())->getEligibleEmployeesForPromotion();
    $status = collect($list['employees'])->pluck('training_status', 'id');
    expect($status[$teacher] ?? null)->toBe('exempt')
        ->and($status[$admin] ?? null)->toBe('missing');
});

// ---------------------------------------------------------------- 5. أوامر إدارية كاملة

test('17 أمر علاوات: القائمة تاخذ المستحقين فقط، والتنفيذ يحدّث المرحلة والراتب والتواريخ', function () {
    $clean   = scEmployee(['full_name' => 'بدون مؤثر']);                       // مستحق 2025-01-01
    $penal   = scEmployee(['full_name' => 'عنده لفت نظر']);                    // مستحق 2025-04-01
    $notYet  = scEmployee(['full_name' => 'غير مستحق', 'career_stage_date' => '2024-09-01']); // 2025-09-01
    $letters = scEmployee(['full_name' => 'عنده كتابين شكر']);                 // مستحق 2024-11-01
    scPenalty($penal, 'attention', '2024-03-01');
    scLetter($letters, '2024-03-01');
    scLetter($letters, '2024-08-01');
    foreach ([$clean, $penal, $notYet, $letters] as $id) {
        scDates($id);
    }

    $service = new AdministrativeOrderService();
    $created = $service->createAllowanceOrder([$clean, $penal, $notYet, $letters]);
    expect($created['success'])->toBeTrue()
        ->and($created['employees_count'])->toBe(3);

    $service->issueOrder($created['order_id'], 'AO-ALW-1', '2025-06-01');
    $result = $service->executeOrder($created['order_id'], Carbon::parse('2025-06-01'));
    expect($result['executed'])->toBe(3)->and($result['failed'])->toBe(0);

    // بدون مؤثر: المرحلة 4 من تاريخ الاستحقاق، والعلاوة القادمة بعد سنة
    $e = Employee::find($clean);
    expect($e->career_stage_id)->toBe(4)
        ->and((int) $e->nominal_salary)->toBe(scSalary(5, 4))
        ->and(Carbon::parse($e->career_stage_date)->toDateString())->toBe('2025-01-01')
        ->and(scDates($clean))->toBe(['2026-01-01', '2026-01-01']);

    // لفت النظر كان على المرحلة السابقة، فما يأخر العلاوة الجديدة
    expect(Carbon::parse(Employee::find($penal)->career_stage_date)->toDateString())->toBe('2025-04-01')
        ->and(scDates($penal)[0])->toBe('2026-04-01');

    // الكتابين انصرفوا بالعلاوة (ما ينعاد استعمالهم للعلاوة الجاية)،
    // بس يبقون محسوبين للترفيع لأنهم بنفس الدرجة: 2026-01-01 − 2 = 2025-11-01
    expect(Carbon::parse(Employee::find($letters)->career_stage_date)->toDateString())->toBe('2024-11-01')
        ->and(scDates($letters))->toBe(['2025-11-01', '2025-11-01'])
        ->and(DB::table('appreciation_letter_usage')->where('employee_id', $letters)->where('used_for', 'allowance')->count())->toBe(2);

    expect(Employee::find($notYet)->career_stage_id)->toBe(3);
});

test('18 أمر ترفيعات: الدورة التدريبية وحد الشهادة يستبعدون، والماجستير معفى من الدورة', function () {
    $ok        = scEmployee(['full_name' => 'مستحق ومتدرب', 'job_grade_date' => '2021-01-01']);
    $noCourse  = scEmployee(['full_name' => 'بدون دورة', 'job_grade_date' => '2021-01-01'], trained: false);
    $masters   = scEmployee(['full_name' => 'ماجستير بدون دورة', 'job_grade_date' => '2021-01-01', 'academic_achievement_id' => 9], trained: false);
    $capped    = scEmployee([
        'full_name' => 'متوسطة بالدرجة 4', 'job_grade_id' => 4, 'job_title_id' => 3,
        'academic_achievement_id' => 4, 'job_grade_date' => '2020-01-01',
    ]);
    foreach ([$ok, $noCourse, $masters, $capped] as $id) {
        scDates($id);
    }

    $promotion = new PromotionCalculationService();
    expect($promotion->isEligibleForPromotion(Employee::find($ok)))->toBeTrue()
        ->and($promotion->isEligibleForPromotion(Employee::find($noCourse)))->toBeFalse()
        ->and($promotion->isEligibleForPromotion(Employee::find($masters)))->toBeTrue()
        ->and($promotion->isEligibleForPromotion(Employee::find($capped)))->toBeFalse();

    $service = new AdministrativeOrderService();
    $created = $service->createPromotionOrder([$ok, $noCourse, $masters, $capped]);
    expect($created['success'])->toBeTrue()
        ->and($created['employees_count'])->toBe(2);

    $service->issueOrder($created['order_id'], 'AO-PRM-1', '2025-06-01');
    $result = $service->executeOrder($created['order_id'], Carbon::parse('2025-06-01'));
    expect($result['executed'])->toBe(2)->and($result['failed'])->toBe(0);

    // ترفيع من تاريخ الاستحقاق: درجة 4 مرحلة 1، عنوان T4، الترفيع الجاي بعد 4 سنوات، العلاوة بعد سنة
    foreach ([$ok, $masters] as $id) {
        $e = Employee::find($id);
        expect($e->job_grade_id)->toBe(4)
            ->and($e->career_stage_id)->toBe(1)
            ->and($e->job_title_id)->toBe(3)
            ->and((int) $e->nominal_salary)->toBe(scSalary(4, 1))
            ->and(Carbon::parse($e->job_grade_date)->toDateString())->toBe('2025-01-01')
            ->and(scDates($id))->toBe(['2026-01-01', '2029-01-01']);
    }

    expect(Employee::find($noCourse)->job_grade_id)->toBe(5)
        ->and(Employee::find($capped)->job_grade_id)->toBe(4);
});
