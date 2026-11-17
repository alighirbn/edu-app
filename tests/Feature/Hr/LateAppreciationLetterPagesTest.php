<?php

use App\Models\Basic\Employee\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/*
 * صفحات كتاب الشكر المتأخر: الزر بصفحة كتب الموظف، صفحة المعاينة، والتطبيق.
 */

beforeEach(function () {
    $this->withoutMiddleware([
        \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
        \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
    ]);
    Carbon::setTestNow('2025-06-01');

    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }
    DB::table('job_grade_rules')->insert(['job_grade' => 5, 'required_service_years' => 4, 'max_allowances' => 10, 'allowance_amount' => 1000, 'can_promote' => true]);

    $nullForeignKeys = array_fill_keys([
        'academic_achievement_id', 'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id',
        'children_count_id', 'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
        'employee_status_id', 'employment_type_id', 'facility_id', 'gender_id', 'marital_status_id',
        'mother_language_id', 'nationality_id', 'night_watchman_id', 'scientific_title_stage_id',
        'security_guard_id', 'spouse_job_id', 'university_service_id',
    ], null);
    $this->employeeId = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, [
        'full_name' => 'موظف مستورد', 'job_grade_id' => 5, 'career_stage_id' => 3,
        'job_grade_date' => '2022-01-01', 'career_stage_date' => '2024-01-01',
    ]));
    (new \App\Services\EmployeeCalculation\CareerTimelineService())->createInitialBaseline(Employee::find($this->employeeId));

    // كتاب صادر بتاريخ قبل بداية المرحلة الحالية = متأخر
    $this->letterId = DB::table('appreciation_letters')->insertGetId([
        'title' => 'شكر', 'letter_number' => 'L-77', 'letter_date' => '2023-06-01', 'year' => 2023,
        'type' => 'individual', 'status' => 'issued', 'letter_category' => 'regular',
    ]);
    DB::table('appreciation_letter_employees')->insert(['appreciation_letter_id' => $this->letterId, 'employee_id' => $this->employeeId]);

    $this->user = User::forceCreate([
        'name' => 'hr', 'email' => 'hr@test.local', 'password' => bcrypt('x'),
        'department_id' => 1, 'url_address' => str_repeat('a', 60), 'Status' => 'active',
    ]);
    foreach (['hr-appreciation-employee-letters', 'hr-appreciation-apply-late', 'hr-appreciation-show'] as $p) {
        Permission::findOrCreate($p);
    }
    $this->user->givePermissionTo(['hr-appreciation-employee-letters', 'hr-appreciation-apply-late', 'hr-appreciation-show']);
});

afterEach(fn () => Carbon::setTestNow());

test('the employee letters page renders and offers to apply the late letter', function () {
    $this->actingAs($this->user)
        ->get(route('hr.appreciation-letters.employee', ['employeeId' => $this->employeeId, 'year' => 2023]))
        ->assertOk()
        ->assertSee('L-77')
        ->assertSee('يعود لحدث منفّذ')
        ->assertSee(route('hr.appreciation-letters.late.form', [$this->letterId, $this->employeeId]), false);
});

test('the preview page shows the planned date changes', function () {
    $this->actingAs($this->user)
        ->get(route('hr.appreciation-letters.late.form', [$this->letterId, $this->employeeId]))
        ->assertOk()
        ->assertSee('2024-01-01')
        ->assertSee('2023-12-01')
        ->assertSee('تطبيق التصويب');
});

test('applying moves the stage date and records the correction order', function () {
    $this->actingAs($this->user)
        ->post(route('hr.appreciation-letters.late.apply', [$this->letterId, $this->employeeId]), [
            'order_number' => 'COR-9', 'order_date' => '2025-06-02',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Carbon::parse(Employee::find($this->employeeId)->career_stage_date)->toDateString())->toBe('2023-12-01')
        ->and(DB::table('employee_data_corrections')->where('field_name', 'late_appreciation_letter')->value('notes'))->toContain('COR-9');
});

test('without the permission the late routes are forbidden', function () {
    $other = User::forceCreate([
        'name' => 'viewer', 'email' => 'viewer@test.local', 'password' => bcrypt('x'),
        'department_id' => 1, 'url_address' => str_repeat('b', 60), 'Status' => 'active',
    ]);

    $this->actingAs($other)
        ->post(route('hr.appreciation-letters.late.apply', [$this->letterId, $this->employeeId]))
        ->assertForbidden();
});
