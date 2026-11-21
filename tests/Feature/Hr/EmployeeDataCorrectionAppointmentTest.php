<?php

use App\Models\Basic\Employee\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/*
 * تاريخ التعيين من صفحة تصحيح البيانات: منه تنحسب سنوات الخدمة لشرط ترفيع الدبلوم الإداري،
 * فتغييره يعيد الحساب.
 * موظف دبلوم إداري مطابق بالدرجة 4: الترفيع الطبيعي 2028-01-01، وبدون تاريخ تعيين وخبرة صفر = ما يترفّع.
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
    DB::table('job_grade_rules')->insert(['job_grade' => 4, 'required_service_years' => 4, 'max_allowances' => 10, 'allowance_amount' => 1000, 'can_promote' => true]);
    DB::table('academic_achievements')->insert(['id' => 6, 'academic_achievement' => 'دبلوم', 'amount' => 6]);
    DB::table('job_categories')->insert(['id' => 1, 'category_name' => 'إداري']);
    DB::table('job_title')->insert(['id' => 3, 'job_title' => 'T4', 'job_category_id' => 1, 'job_grade_id' => 4]);

    $nullForeignKeys = array_fill_keys([
        'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id',
        'children_count_id', 'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
        'employee_status_id', 'employment_type_id', 'facility_id', 'gender_id', 'marital_status_id',
        'mother_language_id', 'nationality_id', 'night_watchman_id', 'scientific_title_stage_id',
        'security_guard_id', 'spouse_job_id', 'university_service_id',
    ], null);
    $this->employeeId = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, [
        'full_name' => 'دبلوم إداري', 'job_grade_id' => 4, 'career_stage_id' => 2, 'job_title_id' => 3,
        'academic_achievement_id' => 6, 'is_certificate_matching' => true, 'appointment_date' => null,
        'job_grade_date' => '2024-01-01', 'career_stage_date' => '2025-01-01',
    ]));
    DB::table('employee_training_course')->insert(['employee_id' => $this->employeeId, 'training_course_id' => DB::table('training_courses')->insertGetId(['course_name' => 'دورة', 'course_code' => 'C1']), 'completion_date' => '2024-06-01']);
    (new \App\Services\EmployeeCalculation\EmployeeRecalculationService())->recalculateSingleEmployee($this->employeeId);

    $this->user = User::forceCreate([
        'name' => 'hr', 'email' => 'hr@test.local', 'password' => bcrypt('x'),
        'department_id' => 1, 'url_address' => str_repeat('a', 60), 'Status' => 'active',
    ]);
    Permission::findOrCreate('hr-employee-data-correction-update');
    $this->user->givePermissionTo('hr-employee-data-correction-update');
});

afterEach(fn () => Carbon::setTestNow());

test('entering the appointment date recalculates the service-gated promotion', function () {
    expect(Employee::find($this->employeeId)->next_promotion_date)->toBeNull();

    $this->actingAs($this->user)
        ->patchJson(route('hr.employee-data-correction.update', $this->employeeId), ['field' => 'appointment_date', 'value' => '2010-01-01'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('recalculated', true);

    // التعيين 2010 + 20 سنة = 2030-01-01 (بعد الترفيع الطبيعي 2028)
    expect(Carbon::parse(Employee::find($this->employeeId)->next_promotion_date)->toDateString())->toBe('2030-01-01')
        ->and(DB::table('employee_data_corrections')->where('field_name', 'appointment_date')->value('new_value'))->toBe('2010-01-01');
});
