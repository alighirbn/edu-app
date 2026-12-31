<?php

use App\Models\HR\AdministrativeOrder;
use App\Models\HR\AdministrativeOrderDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/*
 * أمر الترفيع: عمود "الدورات" بالطباعة (رمز الدورة بالدرجة الحالية، فارغ للتدريسي)،
 * طباعة القرار، وأزرار المراحل: المحضر ← القرار ← الأمر الإداري.
 */

beforeEach(function () {
    $this->withoutMiddleware([
        \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
        \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
    ]);
    Carbon::setTestNow('2024-06-01');

    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }
    DB::table('job_categories')->insert([
        ['id' => 1, 'category_name' => 'إداري', 'is_teaching' => false],
        ['id' => 2, 'category_name' => 'معلم', 'is_teaching' => true],
    ]);
    DB::table('job_title')->insert([
        ['id' => 1, 'job_title' => 'T5', 'job_category_id' => 1, 'job_grade_id' => 5],
        ['id' => 3, 'job_title' => 'معلم', 'job_category_id' => 2, 'job_grade_id' => 5],
    ]);
    DB::table('training_courses')->insert([
        ['id' => 1, 'course_name' => 'حاسوب', 'course_code' => 'PC-11', 'status' => 'active'],
        ['id' => 2, 'course_name' => 'قديمة', 'course_code' => 'OLD-22', 'status' => 'active'],
        ['id' => 3, 'course_name' => 'تربوية', 'course_code' => 'TCH-33', 'status' => 'active'],
    ]);

    $employee = function (string $name, int $title, ?array $course) {
        $nullForeignKeys = array_fill_keys([
            'academic_achievement_id', 'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id',
            'children_count_id', 'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
            'employee_status_id', 'employment_type_id', 'facility_id', 'gender_id', 'marital_status_id',
            'mother_language_id', 'nationality_id', 'night_watchman_id', 'scientific_title_stage_id',
            'security_guard_id', 'spouse_job_id', 'university_service_id',
        ], null);
        $id = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, [
            'full_name' => $name, 'job_grade_id' => 5, 'career_stage_id' => 3, 'job_title_id' => $title,
            'appointment_date' => '2015-01-01', 'job_grade_date' => '2020-01-01', 'career_stage_date' => '2023-01-01',
        ]));
        if ($course) {
            DB::table('employee_training_course')->insert([
                'employee_id' => $id, 'training_course_id' => $course[0], 'completion_date' => $course[1],
            ]);
        }

        return $id;
    };

    $this->admin = $employee('موظف متدرب', 1, [1, '2021-05-01']);       // دورة بالدرجة الحالية
    $this->oldCourse = $employee('دورته قديمة', 1, [2, '2019-05-01']);  // قبل بداية الدرجة 2020
    $this->teacher = $employee('معلم متدرب', 3, [3, '2021-05-01']);     // تدريسي: فارغ حتى لو عنده دورة

    $this->order = AdministrativeOrder::create([
        'order_type' => 'promotion', 'status' => 'draft', 'created_date' => '2024-05-01',
    ]);
    foreach ([$this->admin, $this->oldCourse, $this->teacher] as $id) {
        AdministrativeOrderDetail::create([
            'administrative_order_id' => $this->order->id, 'employee_id' => $id,
            'from_job_grade' => 5, 'to_job_grade' => 4, 'from_career_stage' => 3, 'to_career_stage' => 1,
            'old_salary' => 600000, 'new_salary' => 700000, 'eligibility_date' => '2024-01-01', 'status' => 'pending',
        ]);
    }

    $this->user = User::forceCreate([
        'name' => 'hr', 'email' => 'hr@test.local', 'password' => bcrypt('x'),
        'department_id' => 1, 'url_address' => str_repeat('a', 60), 'Status' => 'active',
    ]);
    foreach (['hr-administrative-orders-print', 'hr-administrative-orders-show'] as $p) {
        Permission::findOrCreate($p);
    }
    $this->user->givePermissionTo(['hr-administrative-orders-print', 'hr-administrative-orders-show']);
});

afterEach(fn () => Carbon::setTestNow());

test('طباعة الترفيع والمحضر: عمود الدورات برمز دورة الدرجة الحالية، وفارغ للتدريسي', function () {
    foreach (['print', 'print-protocol'] as $route) {
        $this->actingAs($this->user)->get(route("hr.administrative-orders.$route", $this->order->id))
            ->assertOk()
            ->assertSee('الدورات')
            ->assertSee('PC-11')
            ->assertDontSee('OLD-22')
            ->assertDontSee('TCH-33');
    }
});

test('المرافقات فوق التواقيع وسطر المدير العام بالأمر والمحضر والقرار', function () {
    foreach (['print', 'print-protocol', 'print-decision'] as $route) {
        $response = $this->actingAs($this->user)->get(route("hr.administrative-orders.$route", $this->order->id))
            ->assertOk()
            ->assertSeeInOrder(['المرافقات:', '<div class="signatory sign-space">', config('hr.print.order.signatory.name')], false);

        expect(substr_count($response->getContent(), 'المرافقات:'))->toBe(1);
        if ($route === 'print-protocol') {
            $response->assertSeeInOrder(['المرافقات:', '<div class="committee sign-space">', '<div class="signatory sign-space">'], false);
        }
    }
});

test('المنفّذ: الدورة من بداية الدرجة القديمة لحد الاستحقاق', function () {
    // بعد الترفيع: درجته 4 من 2024-01-01، والترفيع للدرجة 5 كان 2020-01-01
    DB::table('employees')->where('id', $this->admin)->update(['job_grade_id' => 4, 'job_grade_date' => '2024-01-01']);
    DB::table('promotion_history')->insert([
        ['employee_id' => $this->admin, 'from_job_grade' => 6, 'to_job_grade' => 5, 'from_career_stage' => 5, 'to_career_stage' => 1, 'old_salary' => 1, 'new_salary' => 1, 'promotion_type' => 'regular', 'promotion_date' => '2020-01-01'],
        ['employee_id' => $this->admin, 'from_job_grade' => 5, 'to_job_grade' => 4, 'from_career_stage' => 3, 'to_career_stage' => 1, 'old_salary' => 1, 'new_salary' => 1, 'promotion_type' => 'regular', 'promotion_date' => '2024-01-01'],
    ]);
    AdministrativeOrderDetail::where('employee_id', $this->admin)->update(['status' => 'executed']);

    $this->actingAs($this->user)->get(route('hr.administrative-orders.print', $this->order->id))
        ->assertOk()
        ->assertSee('PC-11');
});

test('طباعة المحضر: ديباجة مختصرة بدون أسماء اللجنة، والأسماء بالتواقيع', function () {
    $member = config('hr.print.order.committee.1');
    $this->actingAs($this->user)->get(route('hr.administrative-orders.print-protocol', $this->order->id))
        ->assertOk()
        ->assertSeeInOrder(['محضر ترقية وترفيع', 'اجتمعت اللجنة الفرعية', 'لسنة 2024 أو توفر', '<div class="committee sign-space">', $member['sign_name']], false)
        ->assertDontSee($member['role']);
});

test('طباعة القرار: عدد وتاريخ القرار، والديباجة تذكر المحضر، بدون تواقيع اللجنة', function () {
    $this->order->update([
        'status' => 'decision', 'protocol_number' => 'P-77', 'protocol_date' => '2024-05-10',
        'decision_number' => 'D-88', 'decision_date' => '2024-05-20',
    ]);

    $committeeSigner = config('hr.print.order.committee.1.sign_title');
    $this->actingAs($this->user)->get(route('hr.administrative-orders.print-decision', $this->order->id))
        ->assertOk()
        ->assertSee('قرار ترقية وترفيع')
        ->assertSee('D-88')
        ->assertSee('وإلحاقاً بمحضر الترفيع المرقم (P-77 في 2024/05/10)', false)
        ->assertSee('PC-11')
        ->assertDontSee($committeeSigner);
});

test('طباعة الأمر الإداري للترفيع: م/ ترفيع، يذكر عدد وتاريخ القرار، بدون اللجنة', function () {
    $this->order->update([
        'status' => 'issued', 'protocol_number' => 'P-77', 'protocol_date' => '2024-05-10',
        'decision_number' => 'D-88', 'decision_date' => '2024-05-20',
        'administrative_order_number' => 'A-99', 'administrative_order_date' => '2024-05-25',
    ]);

    $this->actingAs($this->user)->get(route('hr.administrative-orders.print', $this->order->id))
        ->assertOk()
        ->assertSeeInOrder(['A-99', 'أمر إداري', 'م/ ترفيع', 'وإلحاقاً بقرار الترفيع المرقم (D-88 في 2024/05/20)', 'تقرر ترفيع السادة', 'signatory sign-space'], false)
        ->assertDontSee('اجتمعت اللجنة')
        ->assertDontSee('<div class="committee', false)
        ->assertDontSee(':decision')
        ->assertDontSee(config('hr.print.order.committee.1.sign_title'));
});

test('أزرار المراحل: المحضر ← إنشاء قرار ← إنشاء الأمر الإداري ← إصداره', function () {
    $show = fn () => $this->actingAs($this->user)->get(route('hr.administrative-orders.show', $this->order->id))->assertOk();

    // مسودة: طباعة المحضر + إنشاء قرار، بدون طباعة الأمر الإداري
    $show()->assertSee('طباعة المحضر')->assertSee('إنشاء قرار')
        ->assertDontSee('طباعة الأمر الإداري')->assertDontSee('طباعة القرار');

    // بعد إدخال المحضر: طباعة القرار + إنشاء الأمر الإداري
    $this->order->update(['status' => 'protocol', 'protocol_number' => 'P-77', 'protocol_date' => '2024-05-10']);
    $show()->assertSee('طباعة القرار')->assertSee('إنشاء الأمر الإداري')
        ->assertSee(route('hr.administrative-orders.issue-decision-form', $this->order->id))
        ->assertDontSee('طباعة الأمر الإداري');

    // بعد إدخال القرار: طباعة الأمر الإداري + إصداره
    $this->order->update(['status' => 'decision', 'decision_number' => 'D-88', 'decision_date' => '2024-05-20']);
    $show()->assertSee('طباعة الأمر الإداري')->assertSee('إصدار الأمر الإداري')
        ->assertSee(route('hr.administrative-orders.issue-administrative-order-form', $this->order->id));
});

test('أمر العلاوة: ديباجة بدون تكرار، مجال توقيع، وزر الطباعة والإصدار', function () {
    $this->order->update(['order_type' => 'allowance']);

    $html = $this->actingAs($this->user)->get(route('hr.administrative-orders.print', $this->order->id))
        ->assertOk()
        ->assertSeeInOrder(['أمر إداري', 'م/ العلاوات السنوية', 'موازنة عام 2024', '<div class="signatory sign-space">'], false)
        ->getContent();
    expect(substr_count($html, 'قانون محو الأمية رقم (23)'))->toBe(1);

    $issue = route('hr.administrative-orders.issue-form', $this->order->id);
    foreach (['draft' => true, 'pending' => true, 'issued' => false] as $status => $visible) {
        $this->order->update(['status' => $status]);
        $page = $this->get(route('hr.administrative-orders.show', $this->order->id))
            ->assertOk()->assertSee('طباعة الأمر الإداري')->assertDontSee('طباعة القائمة');
        $visible ? $page->assertSee($issue) : $page->assertDontSee($issue);
    }
});
