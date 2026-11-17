<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/*
 * صفحة البحث عن الموظفين: الروابط تنبني بـ route() (الموقع يشتغل تحت /edu-app/public/{lang}/)،
 * والبحث يرجع نتائج.
 */

beforeEach(function () {
    // بالاختبار المسارات تنسجل بدون بادئة اللغة، فـ middleware اللغة يحوّل الطلب. مو جزء من اللي نختبره.
    $this->withoutMiddleware([
        \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
        \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
    ]);
});

function searchPageUser(array $permissions): User
{
    $user = User::forceCreate([
        'name' => 'tester',
        'email' => 'tester@example.test',
        'password' => bcrypt('secret'),
        'department_id' => 1, // عمود رقمي إلزامي بدون جدول مرتبط
        'url_address' => str_repeat('a', 60),
        'Status' => 'active',
    ]);

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission);
    }
    $user->givePermissionTo($permissions);

    return $user;
}

test('the search page builds its URLs with route(), not hardcoded paths', function () {
    $user = searchPageUser(['hr-employee-details-index']);

    $html = $this->actingAs($user)->get(route('hr.employee-details.index'))->assertOk()->getContent();

    expect($html)->toContain(route('hr.employee-details.search') . '?q=')
        ->toContain(route('hr.employee-details.show', 987654321))
        ->not->toContain('fetch(`/hr/');
});

test('the search endpoint returns matching employees', function () {
    $user = searchPageUser(['hr-employee-details-search']);

    $nullForeignKeys = array_fill_keys([
        'academic_achievement_id', 'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id',
        'children_count_id', 'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
        'employee_status_id', 'employment_type_id', 'facility_id', 'gender_id', 'marital_status_id',
        'mother_language_id', 'nationality_id', 'night_watchman_id', 'scientific_title_stage_id',
        'security_guard_id', 'spouse_job_id', 'university_service_id', 'job_grade_id', 'career_stage_id',
    ], null);
    DB::table('employees')->insert(array_merge($nullForeignKeys, ['full_name' => 'هناء عبد زيد عودة']));

    $this->actingAs($user)
        ->getJson(route('hr.employee-details.search', ['q' => 'هناء']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.full_name', 'هناء عبد زيد عودة');
});
