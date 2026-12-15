<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/*
 * صفحات الدورات التدريبية: كل موظف بتاريخ إتمامه، تعديل الدورة ما يمسح تواريخ الموظفين،
 * إضافة وحذف موظف، صفحة العرض، والحذف.
 */

beforeEach(function () {
    $this->withoutMiddleware([
        \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
        \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
    ]);

    $nullForeignKeys = array_fill_keys([
        'academic_achievement_id', 'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id',
        'children_count_id', 'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
        'employee_status_id', 'employment_type_id', 'facility_id', 'gender_id', 'marital_status_id',
        'mother_language_id', 'nationality_id', 'night_watchman_id', 'scientific_title_stage_id',
        'security_guard_id', 'spouse_job_id', 'university_service_id', 'job_grade_id', 'career_stage_id', 'job_title_id',
    ], null);
    $this->a = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, ['full_name' => "علي عبد الله", 'job_number' => 1]));
    $this->b = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, ['full_name' => "حسن", 'job_number' => 2]));
    $this->c = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, ['full_name' => "زينب", 'job_number' => 3]));

    $this->courseId = DB::table('training_courses')->insertGetId([
        'course_name' => 'دورة الحاسوب', 'course_code' => 'PC1', 'status' => 'active',
    ]);
    DB::table('employee_training_course')->insert([
        ['employee_id' => $this->a, 'training_course_id' => $this->courseId, 'completion_date' => '2021-03-01'],
        ['employee_id' => $this->b, 'training_course_id' => $this->courseId, 'completion_date' => '2023-09-15'],
    ]);

    $this->user = User::forceCreate([
        'name' => 'hr', 'email' => 'hr@test.local', 'password' => bcrypt('x'),
        'department_id' => 1, 'url_address' => str_repeat('a', 60), 'Status' => 'active',
    ]);
    $permissions = ['hr-training-courses-index', 'hr-training-courses-show', 'hr-training-courses-edit',
        'hr-training-courses-update', 'hr-training-courses-destroy'];
    foreach ($permissions as $p) {
        Permission::findOrCreate($p);
    }
    $this->user->givePermissionTo($permissions);

    $this->courseInput = ['course_name' => 'دورة الحاسوب المتقدمة', 'course_code' => 'PC1', 'status' => 'active'];
});

function tcDates(int $courseId): array
{
    return DB::table('employee_training_course')->where('training_course_id', $courseId)
        ->orderBy('employee_id')->pluck('completion_date', 'employee_id')
        ->map(fn ($d) => $d ? substr($d, 0, 10) : null)->all();
}

test('تعديل اسم الدورة ما يغيّر تواريخ إتمام الموظفين', function () {
    $this->actingAs($this->user)->put(route('hr.training-courses.update', $this->courseId), $this->courseInput + [
        'employee_ids' => [$this->a, $this->b],
        'completion_date' => '2025-01-01', // افتراضي: ما يمس الموظفين اللي إلهم تاريخ
        'completion_dates' => [$this->a => '2021-03-01', $this->b => '2023-09-15'],
    ])->assertRedirect(route('hr.training-courses.index'));

    expect(DB::table('training_courses')->find($this->courseId)->course_name)->toBe('دورة الحاسوب المتقدمة')
        ->and(tcDates($this->courseId))->toBe([$this->a => '2021-03-01', $this->b => '2023-09-15']);
});

test('إضافة موظف بالتاريخ الافتراضي، تعديل تاريخ موظف، وحذف موظف', function () {
    $this->actingAs($this->user)->put(route('hr.training-courses.update', $this->courseId), $this->courseInput + [
        'employee_ids' => [$this->a, $this->c],                 // حسن انشال
        'completion_date' => '2025-02-01',                       // زينب بدون تاريخ خاص ← الافتراضي
        'completion_dates' => [$this->a => '2022-05-05'],        // علي تاريخه تعدّل
    ])->assertSessionHasNoErrors();

    expect(tcDates($this->courseId))->toBe([$this->a => '2022-05-05', $this->c => '2025-02-01']);
});

test('صفحة التعديل تعرض تاريخ كل موظف، وصفحة العرض تشتغل', function () {
    $this->actingAs($this->user)->get(route('hr.training-courses.edit', $this->courseId))
        ->assertOk()
        ->assertSee('2023-09-15')
        ->assertSee(trim(json_encode('علي عبد الله'), '"'), false); // داخل @json

    $this->actingAs($this->user)->get(route('hr.training-courses.show', $this->courseId))
        ->assertOk()
        ->assertSee('حسن')
        ->assertSee('2021-03-01');

    $this->actingAs($this->user)->get(route('hr.training-courses.index'))
        ->assertOk()
        ->assertSee('سينحذف معها تسجيل 2 موظف');
});

test('حذف الدورة يحذف تسجيل موظفيها', function () {
    $this->actingAs($this->user)->delete(route('hr.training-courses.destroy', $this->courseId))
        ->assertRedirect(route('hr.training-courses.index'));

    expect(DB::table('training_courses')->find($this->courseId))->toBeNull()
        ->and(DB::table('employee_training_course')->where('training_course_id', $this->courseId)->count())->toBe(0);
});
