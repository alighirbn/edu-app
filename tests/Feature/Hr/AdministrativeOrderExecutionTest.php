<?php

use App\Models\Basic\Employee\Employee;
use App\Models\HR\AdministrativeOrder;
use App\Models\HR\AdministrativeOrderDetail;
use App\Services\EmployeeCalculation\AdministrativeOrderService;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * تنفيذ الأمر الإداري (علاوة/ترفيع) لازم يكتب نفس التواريخ اللي تطلع من
 * إعادة الحساب العادية (recalculateSingleEmployee)، مو نسخة حساب ثانية.
 */

beforeEach(function () {
    Carbon::setTestNow('2024-06-01');

    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }
    foreach ([4, 5] as $g) {
        foreach (range(1, 11) as $s) {
            DB::table('salary_scales')->insert([
                'job_grade_id' => $g, 'career_stage_id' => $s,
                'salary' => (11 - $g) * 100000 + $s * 1000,
            ]);
        }
    }

    // الدرجة 4 = 5 سنوات (60 شهر) حتى تبيّن إذا الكود استعمل 48 ثابتة
    DB::table('job_grade_rules')->insert([
        ['job_grade' => 5, 'required_service_years' => 4, 'max_allowances' => 10, 'allowance_amount' => 1000, 'can_promote' => true],
        ['job_grade' => 4, 'required_service_years' => 5, 'max_allowances' => 10, 'allowance_amount' => 1000, 'can_promote' => true],
    ]);

    DB::table('job_categories')->insert(['id' => 1, 'category_name' => 'Cat']);
    DB::table('job_title')->insert([
        ['id' => 1, 'job_title' => 'T5', 'job_category_id' => 1, 'job_grade_id' => 5],
        ['id' => 2, 'job_title' => 'T4', 'job_category_id' => 1, 'job_grade_id' => 4],
    ]);
    DB::table('job_title_rules')->insert([
        ['job_category_id' => 1, 'job_title_id' => 1, 'job_grade_id' => 5, 'next_job_title_id' => 2, 'is_active' => true],
        ['job_category_id' => 1, 'job_title_id' => 2, 'job_grade_id' => 4, 'next_job_title_id' => null, 'is_active' => true],
    ]);
    DB::table('academic_achievements')->insert(['id' => 7, 'academic_achievement' => 'Bachelor', 'amount' => 7]);
});

afterEach(function () {
    Carbon::setTestNow();
});

function hrEmployee(array $overrides = []): Employee
{
    // أعمدة FK بجدول employees عدها قيم افتراضية تشير لجداول مرجعية فارغة بالاختبار
    $nullForeignKeys = array_fill_keys([
        'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id', 'children_count_id',
        'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
        'employee_status_id', 'employment_type_id', 'facility_id', 'gender_id', 'marital_status_id',
        'mother_language_id', 'nationality_id', 'night_watchman_id', 'scientific_title_stage_id',
        'security_guard_id', 'spouse_job_id', 'university_service_id',
    ], null);

    $id = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, [
        'full_name' => 'Test Employee',
        'job_grade_id' => 5,
        'career_stage_id' => 3,
        'job_title_id' => 1,
        'nominal_salary' => 603000,
        'academic_achievement_id' => 7,
        'is_certificate_matching' => true,
        'appointment_date' => '2015-01-01',
        'job_grade_date' => '2020-01-01',
        'career_stage_date' => '2023-01-01',
    ], $overrides));

    return Employee::findOrFail($id);
}

function hrIssuedOrder(string $type, Employee $employee, array $detail): AdministrativeOrder
{
    $order = AdministrativeOrder::create([
        'order_type' => $type,
        'status' => 'issued',
        'created_date' => '2024-01-15',
        'administrative_order_number' => 'AO-1',
        'administrative_order_date' => '2024-01-20',
    ]);

    AdministrativeOrderDetail::create(array_merge([
        'administrative_order_id' => $order->id,
        'employee_id' => $employee->id,
        'eligibility_date' => '2024-01-01',
        'status' => 'pending',
    ], $detail));

    return $order;
}

/** يرجع التواريخ المحسوبة للموظف بصيغة نصية للمقارنة */
function hrDates(Employee $employee): array
{
    $employee->refresh();

    return [
        'next_allowance_date' => $employee->next_allowance_date ? Carbon::parse($employee->next_allowance_date)->toDateString() : null,
        'next_promotion_date' => $employee->next_promotion_date ? Carbon::parse($employee->next_promotion_date)->toDateString() : null,
    ];
}

test('promotion order writes the same dates as a normal recalculation', function () {
    $employee = hrEmployee();
    $order = hrIssuedOrder('promotion', $employee, [
        'from_job_grade' => 5, 'to_job_grade' => 4,
        'from_career_stage' => 3, 'to_career_stage' => 1,
        'old_salary' => 603000, 'new_salary' => 701000,
    ]);

    $result = (new AdministrativeOrderService())->executeOrder($order->id, Carbon::parse('2024-02-01'));

    expect($result['success'])->toBeTrue()
        ->and($result['failed'])->toBe(0);

    $afterOrder = hrDates($employee);
    expect($employee->job_grade_id)->toBe(4)
        ->and(Carbon::parse($employee->job_grade_date)->toDateString())->toBe('2024-01-01')
        // الدرجة 4 تحتاج 5 سنوات: 2024-01-01 + 60 شهر
        ->and($afterOrder['next_promotion_date'])->toBe('2029-01-01')
        ->and($afterOrder['next_allowance_date'])->toBe('2025-01-01');

    (new EmployeeRecalculationService())->recalculateSingleEmployee($employee->id);
    expect(hrDates($employee))->toBe($afterOrder);
});

test('allowance order writes the same dates as a normal recalculation', function () {
    $employee = hrEmployee();
    $order = hrIssuedOrder('allowance', $employee, [
        'from_job_grade' => 5, 'to_job_grade' => 5,
        'from_career_stage' => 3, 'to_career_stage' => 4,
        'old_salary' => 603000, 'new_salary' => 604000,
    ]);

    $result = (new AdministrativeOrderService())->executeOrder($order->id, Carbon::parse('2024-02-01'));

    expect($result['success'])->toBeTrue()
        ->and($result['failed'])->toBe(0);

    $afterOrder = hrDates($employee);
    expect($employee->career_stage_id)->toBe(4)
        ->and($afterOrder['next_allowance_date'])->toBe('2025-01-01')
        // الدرجة 5 تحتاج 4 سنوات من 2020-01-01
        ->and($afterOrder['next_promotion_date'])->toBe('2024-01-01');

    (new EmployeeRecalculationService())->recalculateSingleEmployee($employee->id);
    expect(hrDates($employee))->toBe($afterOrder);
});

test('promotion order consumes appreciation letters from the start of the old grade', function () {
    // ماكو job_grade_date: بداية الدرجة القديمة = appointment_date
    $employee = hrEmployee(['job_grade_date' => null]);

    $letterId = DB::table('appreciation_letters')->insertGetId([
        'title' => 'Thanks', 'letter_number' => 'L-1', 'letter_date' => '2022-06-01',
        'year' => 2022, 'type' => 'individual', 'status' => 'issued', 'letter_category' => 'regular',
    ]);
    DB::table('appreciation_letter_employees')->insert([
        'appreciation_letter_id' => $letterId, 'employee_id' => $employee->id,
    ]);

    $order = hrIssuedOrder('promotion', $employee, [
        'from_job_grade' => 5, 'to_job_grade' => 4,
        'from_career_stage' => 3, 'to_career_stage' => 1,
        'old_salary' => 603000, 'new_salary' => 701000,
    ]);

    (new AdministrativeOrderService())->executeOrder($order->id, Carbon::parse('2024-02-01'));

    expect(DB::table('appreciation_letter_usage')
        ->where('appreciation_letter_id', $letterId)
        ->where('employee_id', $employee->id)
        ->where('used_for', 'promotion')
        ->exists())->toBeTrue();
});
