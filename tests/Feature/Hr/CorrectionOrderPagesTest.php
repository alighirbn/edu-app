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
        // نموذج أمر العلاوة: أمر إداري بترويسة الأمر الإداري وتوقيع المدير العام وجدول مرفق
        ->assertSee('أمر إداري')
        ->assertSee('م/ تصويب تاريخ استحقاق')
        ->assertSee('قانون محو الأمية رقم (23) لسنة 2011')
        ->assertSee('للسيد (<b>موظف التصويب</b>)', false)
        ->assertSee('موظفي الدولة والقطاع العام رقم (22) لسنة 2008')
        ->assertSeeInOrder(['<div class="sign-gap">', '<div class="signatory">', config('hr.print.order.signatory.name')], false)
        ->assertSee('جدول مرفق بالأمر الإداري')
        ->assertDontSee('غير نافذ');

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

/*
 * تاريخ الدرجة المستورد محسوب من المرحلة (2024-01-01 − 2 سنين = 2022-01-01)، فكتاب انحسب خطأ
 * بتاريخ المرحلة داخل بتاريخ الدرجة وبالترفيع (2022-01-01 + 4 سنين = 2026-01-01).
 */
function corGradeDate(int $id): string
{
    return Carbon::parse(Employee::find($id)->job_grade_date)->toDateString();
}

test('a wrongly credited letter before the import also delays the derived grade date and the promotion', function () {
    $input = array_merge($this->input, ['new_date' => '2024-02-01', 'reason_type' => 'wrong_credit']);

    $this->actingAs($this->user)
        ->get(route('hr.correction-orders.create', $input + ['preview' => 1]))
        ->assertOk()
        ->assertSee('تصويب تاريخ الدرجة بنفس المدة')
        ->assertSee('2022-02-01');
    expect(corGradeDate($this->employeeId))->toBe('2022-01-01');

    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), $input + ['shift_grade_date' => 1]);
    $order = CorrectionOrder::first();

    expect(corStageDate($this->employeeId))->toBe('2024-02-01')
        ->and(corGradeDate($this->employeeId))->toBe('2022-02-01')
        ->and($order->job_grade_date_after->toDateString())->toBe('2022-02-01')
        ->and($order->next_promotion_date_before->toDateString())->toBe('2026-01-01')
        ->and($order->next_promotion_date_after->toDateString())->toBe('2026-02-01');

    $this->actingAs($this->user)->get(route('hr.correction-orders.print', $order->id))
        ->assertOk()
        ->assertSee('ويُصوَّب تاريخ حصوله على الدرجة من (2022/01/01) إلى (2022/02/01)');
});

test('the grade date follows the reason by default and can be turned off', function () {
    // الافتراضي لكتاب انحسب خطأ = يتصوّب
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'),
        array_merge($this->input, ['new_date' => '2024-02-01', 'reason_type' => 'wrong_credit']));
    expect(corGradeDate($this->employeeId))->toBe('2022-02-01');

    // المستخدم يطفيه
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'),
        array_merge($this->input, ['new_date' => '2024-03-01', 'reason_type' => 'wrong_credit', 'shift_grade_date' => 0]));
    expect(corStageDate($this->employeeId))->toBe('2024-03-01')
        ->and(corGradeDate($this->employeeId))->toBe('2022-02-01');
});

test('a correction for a leave or a late letter keeps the grade date by default', function () {
    // إجازة (الافتراضي بالـ beforeEach): سجلها يأخّر الترفيع بنفسه
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), $this->input);
    expect(corStageDate($this->employeeId))->toBe('2024-03-01')
        ->and(corGradeDate($this->employeeId))->toBe('2022-01-01');

    // كتاب ما انحسب يقدّم المرحلة: تاريخ الدرجة يبقى، حتى ما ينحسب الكتاب مرتين بالترفيع
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'),
        array_merge($this->input, ['new_date' => '2024-02-01', 'reason_type' => 'appreciation_letter']));
    expect(corStageDate($this->employeeId))->toBe('2024-02-01')
        ->and(corGradeDate($this->employeeId))->toBe('2022-01-01');
});

test('no grade date option when the grade date was not derived from the stage', function () {
    // تاريخ الدرجة انصحّح يدوياً بعد الاستيراد: ما يطابق المعادلة
    DB::table('employees')->where('id', $this->employeeId)->update(['job_grade_date' => '2021-06-01']);

    $this->actingAs($this->user)
        ->get(route('hr.correction-orders.create', array_merge($this->input, ['reason_type' => 'wrong_credit', 'preview' => 1])))
        ->assertOk()
        ->assertDontSee('تصويب تاريخ الدرجة بنفس المدة');

    $this->actingAs($this->user)->post(route('hr.correction-orders.store'),
        array_merge($this->input, ['reason_type' => 'wrong_credit', 'shift_grade_date' => 1]));
    expect(corGradeDate($this->employeeId))->toBe('2021-06-01');
});

test('the order names the original order, the replaced letter and what happens to the following orders', function () {
    // علاوة منفّذة بعد بداية المرحلة: تزحف، وأمرها الأصلي من ملاحظة السجل
    DB::table('allowance_history')->insert([
        'employee_id' => $this->employeeId, 'from_career_stage' => 3, 'to_career_stage' => 4, 'job_grade_id' => 5,
        'old_salary' => 0, 'new_salary' => 0, 'allowance_date' => '2025-01-01', 'effective_date' => '2025-01-01',
        'notes' => 'تنفيذ أمر إداري رقم 77',
    ]);

    $this->actingAs($this->user)
        ->get(route('hr.correction-orders.create', $this->input + ['preview' => 1]))
        ->assertOk()
        ->assertSee('الأمر الأصلي (العدد / التاريخ)')
        ->assertSee('name="original_orders[1][number]" value="77"', false);

    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), array_merge($this->input, [
        'reason_type' => 'pm_appreciation_letter', 'reason_text' => 'كتاب 2609102',
        'original_orders' => [0 => ['number' => '450', 'date' => '2023-12-20']],
        'replaced_letter_number' => '3300', 'replaced_letter_date' => '2023-05-01',
    ]));
    $order = CorrectionOrder::with('lines')->first();

    expect($order->lines)->toHaveCount(2)
        ->and($order->lines[0]->original_order_number)->toBe('450')
        ->and($order->lines[1]->original_order_number)->toBe('77')
        ->and($order->replaced_letter_number)->toBe('3300');

    $this->actingAs($this->user)->get(route('hr.correction-orders.print', $order->id))
        ->assertOk()
        ->assertSee('الممنوح بموجب الأمر الإداري ذي العدد (450) في (2023/12/20)')
        ->assertSee('بسبب حصوله على كتاب شكر من دولة رئيس مجلس الوزراء لم يُحتسب له (كتاب 2609102)')
        ->assertSee('واحتسابه بدلاً من كتاب الشكر ذي العدد (3300) في (2023/05/01) المحتسب سابقاً')
        ->assertSee('وتصويب تواريخ استحقاق العلاوات والترفيعات اللاحقة المنفَّذة تبعاً لذلك (الأوامر الإدارية (77))');

    // تكملة الأمر الأصلي بعد الحفظ
    $this->actingAs($this->user)->put(route('hr.correction-orders.update', $order->id), [
        'lines' => [$order->lines[1]->id => ['original_order_number' => '78', 'original_order_date' => '2025-01-05']],
    ])->assertRedirect(route('hr.correction-orders.show', $order->id));
    expect($order->lines[1]->fresh()->original_order_number)->toBe('78');
});

test('an order with no following executed events says no later order is corrected', function () {
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), $this->input);

    $this->actingAs($this->user)->get(route('hr.correction-orders.print', CorrectionOrder::first()->id))
        ->assertOk()
        ->assertSee('ولا يترتب عليه تصويب أوامر لاحقة')
        ->assertDontSee('الممنوح بموجب');
});

function corGiveDelete($user): void
{
    Permission::findOrCreate('hr-correction-orders-delete');
    $user->givePermissionTo('hr-correction-orders-delete');
}

test('deleting an order undoes it: dates go back and its letters are free again', function () {
    corGiveDelete($this->user);
    $letterId = DB::table('appreciation_letters')->insertGetId([
        'title' => 'شكر', 'letter_number' => 'L-7', 'letter_date' => '2023-06-01',
        'year' => 2023, 'type' => 'individual', 'status' => 'issued', 'letter_category' => 'regular',
    ]);
    DB::table('appreciation_letter_employees')->insert(['appreciation_letter_id' => $letterId, 'employee_id' => $this->employeeId]);

    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), $this->input + ['letter_ids' => [$letterId]]);
    $order = CorrectionOrder::first();
    expect(corStageDate($this->employeeId))->toBe('2024-03-01')
        ->and(DB::table('appreciation_letter_usage')->where('correction_order_id', $order->id)->count())->toBe(1)
        ->and($order->reason_text)->toBe('إجازة الأمر 55 في 2023/5/1');
    $nextAllowance = $order->next_allowance_date_before->toDateString();

    $this->actingAs($this->user)->get(route('hr.correction-orders.show', $order->id))
        ->assertOk()->assertSee('حذف الأمر');

    $this->actingAs($this->user)->delete(route('hr.correction-orders.destroy', $order->id))
        ->assertRedirect(route('hr.correction-orders.index', ['employee_id' => $this->employeeId]))
        ->assertSessionHas('success');

    expect(CorrectionOrder::count())->toBe(0)
        ->and(corStageDate($this->employeeId))->toBe('2024-01-01')
        ->and(Carbon::parse(Employee::find($this->employeeId)->next_allowance_date)->toDateString())->toBe($nextAllowance)
        ->and(DB::table('appreciation_letter_usage')->where('employee_id', $this->employeeId)->count())->toBe(0)
        ->and(DB::table('employee_data_corrections')->where('field_name', 'correction_order_deleted')->count())->toBe(1);
});

test('only the latest order of the employee can be deleted', function () {
    corGiveDelete($this->user);
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), $this->input);
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), array_merge($this->input, ['new_date' => '2024-04-01']));
    [$first, $second] = CorrectionOrder::orderBy('id')->get()->all();

    $this->actingAs($this->user)->get(route('hr.correction-orders.show', $first->id))
        ->assertOk()->assertSee('يوجد أمر تصويب أحدث')->assertDontSee('حذف الأمر</button>', false);
    $this->actingAs($this->user)->delete(route('hr.correction-orders.destroy', $first->id))
        ->assertSessionHas('error');
    expect(CorrectionOrder::count())->toBe(2);

    // الأحدث أولاً، وبعدين الأقدم
    $this->actingAs($this->user)->delete(route('hr.correction-orders.destroy', $second->id))->assertSessionHas('success');
    expect(corStageDate($this->employeeId))->toBe('2024-03-01');
    $this->actingAs($this->user)->delete(route('hr.correction-orders.destroy', $first->id))->assertSessionHas('success');
    expect(corStageDate($this->employeeId))->toBe('2024-01-01');
});

test('deleting needs its own permission', function () {
    $this->actingAs($this->user)->post(route('hr.correction-orders.store'), $this->input);
    $order = CorrectionOrder::first();

    $this->actingAs($this->user)->get(route('hr.correction-orders.show', $order->id))
        ->assertOk()->assertDontSee('حذف أمر التصويب');
    $this->actingAs($this->user)->delete(route('hr.correction-orders.destroy', $order->id))->assertForbidden();
    expect(CorrectionOrder::count())->toBe(1);
});
