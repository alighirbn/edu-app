<?php

use App\Models\Basic\Employee\Employee;
use App\Models\Hr\CorrectionOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/*
 * صفحات أمر التصويب: الإنشاء والمعاينة (بدون كتابة)، الحفظ، العرض، الطباعة، Excel، والصلاحيات.
 * موظف مستورد: درجة 5 مرحلة 3، بداية المرحلة 2024-01-01 (الحدث 0 = بداية المرحلة وقت الاستيراد).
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
        'full_name' => 'موظف التصويب', 'job_number' => 321, 'job_grade_id' => 5, 'career_stage_id' => 3,
        'job_grade_date' => '2022-01-01', 'career_stage_date' => '2024-01-01',
    ]));
    (new \App\Services\EmployeeCalculation\CareerTimelineService())->createInitialBaseline(Employee::find($this->employeeId));

    $this->user = User::forceCreate([
        'name' => 'hr', 'email' => 'hr@test.local', 'password' => bcrypt('x'),
        'department_id' => 1, 'url_address' => str_repeat('a', 60), 'Status' => 'active',
    ]);
    foreach (['hr-correction-orders-index', 'hr-correction-orders-show', 'hr-correction-orders-create'] as $p) {
        Permission::findOrCreate($p);
    }
    $this->user->givePermissionTo(['hr-correction-orders-index', 'hr-correction-orders-show', 'hr-correction-orders-create']);

    $this->input = [
        'employee_id' => $this->employeeId, 'event_index' => 0, 'new_date' => '2024-03-01',
        'reason_type' => 'leave_not_counted', 'reason_text' => 'إجازة الأمر 55 في 2023/5/1',
    ];
});

afterEach(fn () => Carbon::setTestNow());

function corStageDate(int $id): string
{
    return Carbon::parse(Employee::find($id)->career_stage_date)->toDateString();
}

test('the create page lists the executed events of the employee', function () {
    $this->actingAs($this->user)
        ->get(route('hr.correction-orders.create', ['employee_id' => $this->employeeId]))
        ->assertOk()
        ->assertSee('موظف التصويب')
        ->assertSee('(قبل الاستيراد)')
        ->assertSee('2024-01-01')
        ->assertDontSee('حفظ أمر التصويب');
});

test('the preview shows the new dates and next due without writing anything', function () {
    $this->actingAs($this->user)
        ->get(route('hr.correction-orders.create', $this->input + ['preview' => 1]))
        ->assertOk()
        ->assertSee('2024-03-01')
        ->assertSee('2025-03-01') // العلاوة القادمة بعد التصويب
        ->assertSee('تأخير شهرين')
        ->assertSee('حفظ أمر التصويب');

    expect(corStageDate($this->employeeId))->toBe('2024-01-01')
        ->and(CorrectionOrder::count())->toBe(0);
});

test('an invalid preview explains the problem', function () {
    $this->actingAs($this->user)
        ->get(route('hr.correction-orders.create', array_merge($this->input, ['new_date' => '2024-01-01', 'preview' => 1])))
        ->assertOk()
        ->assertSee('نفس التاريخ الحالي')
        ->assertDontSee('حفظ أمر التصويب');
});

test('saving applies the correction and opens the order', function () {
    $response = $this->actingAs($this->user)
        ->post(route('hr.correction-orders.store'), $this->input + ['order_number' => 'T-9', 'order_date' => '2025-06-02']);

    $order = CorrectionOrder::first();
    $response->assertRedirect(route('hr.correction-orders.show', $order->id))->assertSessionHas('success');

    expect(corStageDate($this->employeeId))->toBe('2024-03-01')
        ->and($order->order_number)->toBe('T-9')
        ->and($order->lines)->toHaveCount(1);
});

test('show, print and excel render the order', function () {
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), $this->input);
    $order = CorrectionOrder::first();

    $this->actingAs($this->user)->get(route('hr.correction-orders.show', $order->id))
        ->assertOk()
        ->assertSee('موظف التصويب')
        ->assertSee('إجازة لم تُحتسب')
        ->assertSee('غير صادر بعد');

    $this->actingAs($this->user)->get(route('hr.correction-orders.print', $order->id))
        ->assertOk()
        ->assertSee('تصويب تاريخ استحقاق')
        ->assertSee('2024/01/01')
        ->assertSee('2024/03/01')
        ->assertSee('ويصبح استحقاقه القادم')
        ->assertSee('غير نافذ');

    $response = $this->actingAs($this->user)->get(route('hr.correction-orders.excel', $order->id));
    $response->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $path = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive();
    expect($zip->open($path))->toBeTrue();
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    @unlink($path);

    expect($sheet)->toContain('rightToLeft="1"')
        ->and($sheet)->toContain('موظف التصويب')
        ->and($sheet)->toContain('2024/03/01')
        ->and($sheet)->toContain('تأخير شهرين');
});

test('the order details can be completed after issuing', function () {
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), $this->input);
    $order = CorrectionOrder::first();

    $this->actingAs($this->user)
        ->put(route('hr.correction-orders.update', $order->id), ['order_number' => 'T-10', 'order_date' => '2025-06-05'])
        ->assertRedirect(route('hr.correction-orders.show', $order->id));

    expect($order->fresh()->order_number)->toBe('T-10')
        ->and($order->fresh()->isIssued())->toBeTrue();
});

test('the index lists orders and filters by employee name', function () {
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), $this->input);

    $this->actingAs($this->user)->get(route('hr.correction-orders.index', ['q' => 'التصويب']))
        ->assertOk()
        ->assertSee('موظف التصويب');

    $this->actingAs($this->user)->get(route('hr.correction-orders.index', ['q' => 'غير موجود']))
        ->assertOk()
        ->assertDontSee('موظف التصويب');
});

test('without the permission the pages are forbidden', function () {
    $other = User::forceCreate([
        'name' => 'viewer', 'email' => 'viewer@test.local', 'password' => bcrypt('x'),
        'department_id' => 1, 'url_address' => str_repeat('b', 60), 'Status' => 'active',
    ]);

    $this->actingAs($other)->get(route('hr.correction-orders.create'))->assertForbidden();
    $this->actingAs($other)->post(route('hr.correction-orders.store'), $this->input)->assertForbidden();

    expect(corStageDate($this->employeeId))->toBe('2024-01-01');
});

test('the hr dashboard links to correction orders', function () {
    Permission::findOrCreate('hr-dashboard');
    $this->user->givePermissionTo('hr-dashboard');

    $this->actingAs($this->user)->get(route('hr.dashboard'))
        ->assertOk()
        ->assertSee('أوامر التصويب')
        ->assertSee(route('hr.correction-orders.index'), false);
});

test('the employee details page lists the employee correction orders and offers a new one', function () {
    Permission::findOrCreate('hr-employee-details-show');
    $this->user->givePermissionTo('hr-employee-details-show');
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), $this->input);
    $order = CorrectionOrder::first();

    $this->actingAs($this->user)->get(route('hr.employee-details.show', $this->employeeId))
        ->assertOk()
        ->assertSee('أوامر التصويب')
        ->assertSee('2024-03-01')
        ->assertSee(route('hr.correction-orders.show', $order->id), false)
        ->assertSee(route('hr.correction-orders.create', ['employee_id' => $this->employeeId]), false);
});

test('the career timeline is view only and points to correction orders', function () {
    Permission::findOrCreate('hr-career-timeline-show');
    $this->user->givePermissionTo('hr-career-timeline-show');

    $this->actingAs($this->user)->get(route('hr.career-timeline.show', $this->employeeId))
        ->assertOk()
        ->assertDontSee('openCorrectionModal')
        ->assertDontSee('حفظ التصويب')
        ->assertSee(route('hr.correction-orders.create', ['employee_id' => $this->employeeId]), false);

    foreach (['entry.correct', 'entry.recalculate', 'entry.available-letters', 'correction-form-data'] as $name) {
        expect(\Illuminate\Support\Facades\Route::has("hr.career-timeline.{$name}"))->toBeFalse();
    }
});
