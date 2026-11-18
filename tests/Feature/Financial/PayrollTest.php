<?php

use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Financial_Accountant;
use App\Models\Financial\Payroll;
use App\Models\Financial\Payroll_Date;
use App\Models\Financial\Payroll_Last_Values;
use App\Models\User;
use App\Services\Financial\Payroll_Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/*
 * المالية والرواتب: الحساب على السيرفر، آخر القيم، الملء التلقائي، التصدير، نطاق المحاسب، والصفحات.
 * php vendor/bin/pest tests/Feature/Financial
 *
 * الأرقام: اسمي 296,000 (درجة 7/مرحلة 1)، ملاك (مقطوعة 150,000، تقاعد 10%، رعاية 0.2%، دعم 1,000)،
 * نقل 20,000، شهادة 45% = 133,200.
 */

const PAYROLL_PERMISSIONS = [
    'dashboard-financial', 'payroll-list', 'payroll-employees_list', 'payroll-show', 'payroll-create', 'payroll-update',
    'payroll-delete', 'payroll_date-list', 'payroll_date-show', 'payroll_date-create', 'payroll_date-update', 'payroll_date-delete',
    'financial_accountant-list', 'financial_accountant-show', 'financial_accountant-create', 'financial_accountant-update',
    'financial_accountant-delete', 'financial_default-list', 'employee-update',
];

beforeEach(function () {
    $this->withoutMiddleware([
        \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
        \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
    ]);

    DB::table('amount_types')->insert([['id' => 1, 'amount_type' => 'مبلغ'], ['id' => 2, 'amount_type' => 'نسبة']]);
    DB::table('department')->insert(['id' => 1, 'department' => 'الحسابات']);
    DB::table('contract_type')->insert([
        ['id' => 1, 'contract_type' => 'غير محدد', 'amount_type_id' => 1, 'amount' => 0, 'amount_type_id_retirement' => 2, 'amount_retirement' => 0,
            'amount_type_id_Social_Welfare_Fund' => 2, 'amount_Social_Welfare_Fund' => 0, 'amount_type_id_support_fund' => 1, 'amount_support_fund' => 0],
        ['id' => 2, 'contract_type' => 'ملاك', 'amount_type_id' => 1, 'amount' => 150000, 'amount_type_id_retirement' => 2, 'amount_retirement' => 0.1,
            'amount_type_id_Social_Welfare_Fund' => 2, 'amount_Social_Welfare_Fund' => 0.002, 'amount_type_id_support_fund' => 1, 'amount_support_fund' => 1000],
    ]);
    DB::table('main_sections')->insert([
        ['id' => 1, 'main_sections' => 'غير محدد', 'amount_type_id' => 1, 'amount' => 0],
        ['id' => 2, 'main_sections' => 'مركز', 'amount_type_id' => 1, 'amount' => 20000],
    ]);
    DB::table('academic_achievements')->insert(['id' => 7, 'academic_achievement' => 'بكلوريوس', 'amount_type_id' => 2, 'amount' => 0.45]);
    foreach ([6, 7] as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    DB::table('career_stage')->insert(['id' => 1, 'career_stage' => 'S1']);
    DB::table('salary_scales')->insert([
        ['job_grade_id' => 7, 'career_stage_id' => 1, 'salary' => 296000],
        ['job_grade_id' => 6, 'career_stage_id' => 1, 'salary' => 362000],
    ]);

    $this->user = payrollUser('acc@example.test');
    $this->facility = DB::table('facilitys')->insertGetId(['name' => 'مدرسة أ', 'main_section_id' => 2]);
    $this->accountant = Financial_Accountant::create([
        'name' => 'محاسب', 'url_address' => Str::random(60), 'status' => 'active', 'department_id' => 1, 'user_id' => $this->user->id,
    ]);
    DB::table('facilitys')->where('id', $this->facility)->update(['facility_accountent_id' => $this->accountant->id]);
    $this->employee = payrollEmployee($this->facility);
    $this->month = payrollMonth(2026, 11);
});

function payrollUser(string $email): User
{
    $user = User::forceCreate([
        'name' => $email, 'email' => $email, 'password' => bcrypt('secret'), 'department_id' => 1,
        'url_address' => Str::random(60), 'Status' => 'active',
    ]);
    foreach (PAYROLL_PERMISSIONS as $permission) {
        Permission::findOrCreate($permission);
    }
    $user->givePermissionTo(PAYROLL_PERMISSIONS);
    $user->assignRole(Role::findOrCreate('accountant'));

    return $user;
}

function payrollEmployee(int $facilityId, array $overrides = []): Employee
{
    $nullForeignKeys = array_fill_keys([
        'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id', 'children_count_id',
        'danager_provision_id', 'driver_allowance_id', 'electric_shock_id', 'employee_status_id', 'employment_type_id',
        'gender_id', 'marital_status_id', 'mother_language_id', 'nationality_id', 'night_watchman_id',
        'scientific_title_stage_id', 'security_guard_id', 'spouse_job_id', 'university_service_id', 'job_title_id',
    ], null);

    $id = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, [
        'full_name' => 'موظف ' . uniqid(), 'job_number' => (string) random_int(100000000, 999999999),
        'url_address' => Str::random(60), 'salary_address_id' => $facilityId, 'facility_id' => $facilityId,
        'contract_type_id' => 2, 'academic_achievement_id' => 7, 'job_grade_id' => 7, 'career_stage_id' => 1,
    ], $overrides));

    return Employee::findOrFail($id);
}

function payrollMonth(int $year, int $month, string $status = 'active'): Payroll_Date
{
    return Payroll_Date::create(['payroll_year' => $year, 'payroll_month' => $month, 'status' => $status, 'url_address' => Str::random(60)]);
}

function payrollInput(array $extra = []): array
{
    return array_merge([
        'payroll_days' => 30, 'payroll_missing_days' => 0,
        'Trustees_amount' => 5000, 'tax_deduction_amount' => 3000,
        'implementation_mail_1_id' => 'K-1', 'implementation_mail_1_amount' => 10000,
    ], $extra);
}

test('every financial route requires a permission', function () {
    $routes = collect(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => preg_match('/^(payroll|payroll_date|financial_accountant|financial_default|financial)\./', (string) $r->getName()));

    $unprotected = $routes
        ->reject(fn ($r) => collect($r->gatherMiddleware())->contains(fn ($m) => str_starts_with($m, 'permission:')))
        ->map(fn ($r) => $r->getName())->values()->all();

    expect($routes->count())->toBeGreaterThan(20)->and($unprotected)->toBe([]);
});

test('the server computes nominal, allowances, deductions and net, ignoring client totals', function () {
    $this->actingAs($this->user)
        ->post(route('payroll.store', $this->employee->url_address), payrollInput([
            'nominal_salary_amount' => 1, 'total_salary_amount' => 1, 'Fixed_allowances_amount' => 999,
        ]))
        ->assertRedirect(route('payroll.employees_list'));

    $payroll = Payroll::sole();
    expect($payroll->nominal_salary_amount)->toBe(296000)
        ->and($payroll->Fixed_allowances_amount)->toBe(150000)
        ->and($payroll->transportation_allowances_amount)->toBe(20000)
        ->and($payroll->Certificate_allowance_amount)->toBe(133200)
        ->and($payroll->retirement_amount)->toBe(29600)
        ->and($payroll->Social_Welfare_Fund_amount)->toBe(592)
        ->and($payroll->support_fund_amount)->toBe(1000)
        ->and($payroll->gross_amount)->toBe(604200)
        ->and($payroll->deductions_total)->toBe(44192)
        ->and($payroll->total_salary_amount)->toBe(560008)
        ->and($payroll->implementation_mail_1_id)->toBe('K-1')
        ->and($payroll->financial_accountent_id)->toBe($this->accountant->id)
        ->and($payroll->facility_id)->toBe($this->facility);

    $last = Payroll_Last_Values::where('employee_id', $this->employee->id)->sole();
    expect($last->contract_type_id)->toBe(2)
        ->and($last->main_section_id)->toBe(2)
        ->and($last->implementation_mail_1_id)->toBe('K-1');

    expect($this->employee->fresh()->nominal_salary)->toBe(296000)
        ->and($this->employee->fresh()->total_salary)->toBe(560008);
});

test('an override replaces the computed value and is remembered', function () {
    $service = app(Payroll_Services::class);
    $payroll = $service->store($this->accountant, $this->employee, payrollInput(['Fixed_allowances_amount' => 100000]), ['Fixed_allowances_amount'], $this->user->id);

    expect($payroll->Fixed_allowances_amount)->toBe(100000)
        ->and($payroll->total_salary_amount)->toBe(510008)
        ->and($payroll->overridden_fields)->toBe(['Fixed_allowances_amount'])
        ->and(Payroll_Last_Values::sole()->contract_type_id)->toBe(Payroll::UNSPECIFIED_ID);
});

test('a second payroll for the same month is rejected', function () {
    $service = app(Payroll_Services::class);
    $service->store($this->accountant, $this->employee, payrollInput(), [], $this->user->id);

    expect(fn () => $service->store($this->accountant, $this->employee, payrollInput(), [], $this->user->id))
        ->toThrow(DomainException::class);
    expect(Payroll::count())->toBe(1);
});

test('a closed month blocks saving', function () {
    $this->month->update(['status' => 'closed']);

    expect(fn () => app(Payroll_Services::class)->store($this->accountant, $this->employee, payrollInput(), [], $this->user->id))
        ->toThrow(DomainException::class, 'مغلق');
});

test('auto fill keeps manual values and recomputes the rest for the current grade', function () {
    $this->month->delete();
    payrollMonth(2026, 10);
    $service = app(Payroll_Services::class);
    $october = $service->store($this->accountant, $this->employee, payrollInput(['Fixed_allowances_amount' => 7000]), ['Fixed_allowances_amount'], $this->user->id);

    payrollMonth(2026, 11);
    DB::table('employees')->where('id', $this->employee->id)->update(['job_grade_id' => 6]);

    $this->actingAs($this->user)->post(route('payroll.auto_fill', $october->url_address))->assertRedirect();

    $november = Payroll::where('payroll_month', 11)->sole();
    expect($november->nominal_salary_amount)->toBe(362000)
        ->and($november->Certificate_allowance_amount)->toBe(162900)
        ->and($november->Trustees_amount)->toBe(5000)
        ->and($november->Fixed_allowances_amount)->toBe(7000)
        ->and($november->implementation_mail_1_amount)->toBe(10000)
        ->and($november->user_id_create)->toBe($this->user->id);

    // ضغطة ثانية ما تضيف راتب ثاني
    $this->actingAs($this->user)->post(route('payroll.auto_fill', $october->url_address));
    expect(Payroll::where('payroll_month', 11)->count())->toBe(1);
});

test('add all fills only employees with a previous payroll', function () {
    $this->month->delete();
    payrollMonth(2026, 10);
    app(Payroll_Services::class)->store($this->accountant, $this->employee, payrollInput(), [], $this->user->id);
    $newcomer = payrollEmployee($this->facility);
    payrollMonth(2026, 11);

    $result = app(Payroll_Services::class)->addAll($this->accountant, $this->user->id);

    expect($result['created'])->toBe(1)->and($result['skipped'])->toBe(1)
        ->and(Payroll::where('employee_id', $newcomer->id)->exists())->toBeFalse();
});

test('the bank export does not subtract deductions twice', function () {
    app(Payroll_Services::class)->store($this->accountant, $this->employee, payrollInput(), [], $this->user->id);

    $files = app(Payroll_Services::class)->exportPayrollsByBank($this->accountant, $this->month);
    $rows = array_map('str_getcsv', file($files[0]['path'], FILE_IGNORE_NEW_LINES));
    @unlink($files[0]['path']);

    // [.., الراتب الاسمي, الراتب الكلي, المواصلات, الاستقطاعات, صافي الراتب, ..]
    expect(array_slice($rows[1], 4, 5))->toBe(['296000', '604200', '20000', '44192', '560008']);
});

test('an accountant cannot reach employees or payrolls outside their facilities', function () {
    $otherFacility = DB::table('facilitys')->insertGetId(['name' => 'مدرسة ب', 'main_section_id' => 2]);
    $stranger = payrollEmployee($otherFacility);

    $this->actingAs($this->user)->get(route('payroll.create', $stranger->url_address))->assertNotFound();
    $this->actingAs($this->user)->get(route('payroll.employee_edit', $stranger->url_address))->assertNotFound();
    $this->actingAs($this->user)->post(route('payroll.store', $stranger->url_address), payrollInput())->assertNotFound();

    $mine = app(Payroll_Services::class)->store($this->accountant, $this->employee, payrollInput(), [], $this->user->id);
    $outsider = payrollUser('other@example.test');
    $this->actingAs($outsider)->get(route('payroll.show', $mine->url_address))->assertForbidden();
});

test('the financial employee form cannot change HR-owned fields', function () {
    foreach (['employee_status', 'employment_type', 'assignment_type', 'scientific_title_stage', 'danager_provision', 'university_service',
        'marital_status', 'children_count', 'electric_shock', 'security_guard', 'night_watchman', 'driver_allowance', 'agricultural_risk'] as $table) {
        $columns = \Illuminate\Support\Facades\Schema::getColumnListing($table);
        DB::table($table)->insert(array_intersect_key(
            ['id' => 1, $table => 'غير محدد', 'amount' => 0, 'amount_type_id' => 1],
            array_flip($columns),
        ));
    }

    $this->actingAs($this->user)->patch(route('payroll.employee_update', $this->employee->url_address), [
        'job_number' => $this->employee->job_number, 'job_grade_id' => 6,
        'employee_status_id' => 1, 'contract_type_id' => 2, 'employment_type_id' => 1, 'assignment_type_id' => 1,
        'scientific_title_stage_id' => 1, 'danager_provision_id' => 1, 'university_service_id' => 1, 'marital_status_id' => 1,
        'children_count_id' => 1, 'electric_shock_id' => 1, 'security_guard_id' => 1, 'night_watchman_id' => 1,
        'driver_allowance_id' => 1, 'agricultural_risk_id' => 1,
    ])->assertRedirect();

    expect($this->employee->fresh()->job_grade_id)->toBe(7)
        ->and($this->employee->fresh()->employee_status_id)->toBe(1);
});

test('the financial pages render', function () {
    $payroll = app(Payroll_Services::class)->store($this->accountant, $this->employee, payrollInput(), ['Fixed_allowances_amount'], $this->user->id);
    $other = payrollEmployee($this->facility);

    $pages = [
        route('financial.index'),
        route('payroll.employees_list'),
        route('payroll.employees_list', ['status' => 'pending', 'search' => 'موظف', 'sort' => 'job_number', 'direction' => 'desc']),
        route('payroll.create', $other->url_address),
        route('payroll.edit', $payroll->url_address),
        route('payroll.show', $payroll->url_address),
        route('payroll.index'),
        route('payroll.facility_sum'),
        route('payroll.facility_sum', ['print' => 1]),
        route('payroll.facility_sum', ['view' => 'allowances']),
        route('payroll.facility_sum', ['view' => 'deductions']),
        route('payroll.employee_edit', $this->employee->url_address),
        route('payroll_date.index'),
        route('payroll_date.create'),
        route('payroll_date.edit', $this->month->url_address),
        route('financial_accountant.index'),
        route('financial_accountant.create'),
        route('financial_accountant.edit', $this->accountant->url_address),
        route('financial_accountant.show', $this->accountant->url_address),
        route('financial_default.index'),
    ];

    foreach ($pages as $url) {
        $response = $this->actingAs($this->user)->get($url);
        expect($response->status())->toBe(200, $url);
    }
});

test('a month with payrolls cannot be deleted and the same year/month cannot be added twice', function () {
    app(Payroll_Services::class)->store($this->accountant, $this->employee, payrollInput(), [], $this->user->id);

    $this->actingAs($this->user)->delete(route('payroll_date.destroy', $this->month->url_address))->assertSessionHas('error');
    $this->actingAs($this->user)->post(route('payroll_date.store'), ['payroll_year' => 2026, 'payroll_month' => 11, 'status' => 'active'])
        ->assertSessionHasErrors('payroll_month');

    expect(Payroll_Date::count())->toBe(1);
});

test('accountant facilities follow the checkboxes and deletion frees them', function () {
    $free = DB::table('facilitys')->insertGetId(['name' => 'مدرسة ج', 'main_section_id' => 2]);
    $user = payrollUser('new@example.test');

    $this->actingAs($this->user)->post(route('financial_accountant.store'), [
        'name' => 'محاسب 2', 'department_id' => 1, 'user_id' => $user->id, 'status' => 'active', 'facility' => [$free, $this->facility],
    ])->assertRedirect(route('financial_accountant.index'));

    $second = Financial_Accountant::where('user_id', $user->id)->sole();
    // جهة المحاسب الأول ما تنسحب منه
    expect(DB::table('facilitys')->where('id', $free)->value('facility_accountent_id'))->toBe($second->id)
        ->and(DB::table('facilitys')->where('id', $this->facility)->value('facility_accountent_id'))->toBe($this->accountant->id);

    $this->actingAs($this->user)->delete(route('financial_accountant.destroy', $second->url_address));
    expect(Financial_Accountant::find($second->id))->toBeNull()
        ->and(DB::table('facilitys')->where('id', $free)->value('facility_accountent_id'))->toBeNull();
});

test('without a salary address the permanent facility is the payroll facility', function () {
    $employee = payrollEmployee($this->facility, ['salary_address_id' => null]);

    $html = $this->actingAs($this->user)->get(route('payroll.employees_list', ['facility_id' => $this->facility]))->assertOk()->getContent();
    expect($html)->toContain($employee->full_name);

    $payroll = app(Payroll_Services::class)->store($this->accountant, $employee, payrollInput(), [], $this->user->id);
    expect($payroll->facility_id)->toBe($this->facility)
        ->and($payroll->transportation_allowances_amount)->toBe(20000)
        ->and(Payroll_Last_Values::where('employee_id', $employee->id)->value('main_section_id'))->toBe(2);
});

test('the facility report counts pending employees and sums each facility', function () {
    app(Payroll_Services::class)->store($this->accountant, $this->employee, payrollInput(), [], $this->user->id);
    payrollEmployee($this->facility); // لم يُحسب

    $rows = app(Payroll_Services::class)->facilityReport($this->accountant, $this->month);
    expect($rows)->toHaveCount(1)
        ->and($rows[0]->employees)->toBe(2)
        ->and($rows[0]->paid)->toBe(1)
        ->and((int) $rows[0]->sums->total_salary_amount)->toBe(560008);

    $this->actingAs($this->user)->get(route('payroll.facility_sum'))
        ->assertOk()->assertSee('1 متبقي')->assertSee('560,008');
    $this->actingAs($this->user)->get(route('payroll.facility_sum', ['view' => 'allowances']))
        ->assertOk()->assertSee(__('word.Certificate_allowance_amount'))->assertDontSee(__('word.electric_shock_allowance_amount'));
});

test('the employee detail report lists each payroll with totals across all pages', function () {
    $service = app(Payroll_Services::class);
    $service->store($this->accountant, $this->employee, payrollInput(), [], $this->user->id);
    $second = payrollEmployee($this->facility);
    $service->store($this->accountant, $second, payrollInput(['Trustees_amount' => 0]), ['Fixed_allowances_amount'], $this->user->id);
    payrollEmployee($this->facility); // لم يُحسب

    $totals = $service->aggregate($service->detailQuery($this->accountant, $this->month, $this->facility));
    expect((int) $totals->employees_count)->toBe(2)
        ->and((int) $totals->total_salary_amount)->toBe(560008 + (560008 - 5000 - 150000));

    $this->actingAs($this->user)->get(route('payroll.facility_detail', ['facility_id' => $this->facility]))
        ->assertOk()->assertSee($this->employee->full_name)->assertSee($second->full_name)
        ->assertSee('1 موظف لم يُحسب راتبه')->assertSee('1 يدوي');

    foreach (['allowances', 'deductions'] as $view) {
        $this->actingAs($this->user)->get(route('payroll.facility_detail', ['view' => $view]))->assertOk();
    }

    $this->actingAs($this->user)->get(route('payroll.facility_detail', ['search' => $second->full_name]))
        ->assertOk()->assertSee($second->full_name)->assertDontSee($this->employee->full_name);

    $this->actingAs($this->user)->get(route('payroll.facility_detail', ['print' => 1]))
        ->assertOk()->assertSee('كشف الرواتب المفصّل')->assertSee('المجموع الكلي');
});
