<?php

use App\Models\HR\AdministrativeOrder;
use App\Services\EmployeeCalculation\AdministrativeOrderService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * إنشاء قائمة علاوات بدون أي تفصيل صالح لازم ما يترك أمر مسودة فارغ بالقاعدة،
 * وما يترك transaction مفتوحة.
 */

beforeEach(function () {
    Carbon::setTestNow('2024-06-01');
    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }
    DB::table('academic_achievements')->insert(['id' => 7, 'academic_achievement' => 'Bachelor', 'amount' => 7]);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('does not leave an empty draft order when no eligible employee has a salary scale', function () {
    // مستحق علاوة، بس سلم الرواتب فارغ ← ولا تفصيل ينضاف
    $employee = hrEmployee(['next_allowance_date' => '2024-01-01', 'job_title_id' => null]);

    $result = (new AdministrativeOrderService())->createAllowanceOrder([$employee->id]);

    expect($result['success'])->toBeFalse()
        ->and(AdministrativeOrder::count())->toBe(0)
        ->and(DB::transactionLevel())->toBe(1); // مستوى RefreshDatabase فقط
});

it('closes the transaction when there are no eligible employees', function () {
    $result = (new AdministrativeOrderService())->createAllowanceOrder();

    expect($result['success'])->toBeFalse()
        ->and(DB::transactionLevel())->toBe(1);
});

it('lists employees due up to a chosen future date for preparing lists in advance', function () {
    $due = hrEmployee(['next_allowance_date' => '2024-05-01', 'job_title_id' => null]);
    $nextMonth = hrEmployee(['next_allowance_date' => '2024-07-15', 'job_title_id' => null]);
    $later = hrEmployee(['next_allowance_date' => '2024-09-01', 'job_title_id' => null]);
    $ids = [$due->id, $nextMonth->id, $later->id];
    $service = new AdministrativeOrderService();

    // الافتراضي = اليوم (2024-06-01)
    expect($service->getEligibleEmployeesForAllowance($ids)['employees']->pluck('id')->all())
        ->toBe([$due->id]);

    // لحد نهاية الشهر القادم
    expect($service->getEligibleEmployeesForAllowance($ids, null, Carbon::parse('2024-07-31'))['employees']->pluck('id')->all())
        ->toBe([$due->id, $nextMonth->id]);
});

it('passes until_date from the eligible-allowances API', function () {
    $this->withoutMiddleware();
    hrEmployee(['next_allowance_date' => '2024-07-15', 'job_title_id' => null]);

    $this->getJson(route('hr.administrative-orders.api.eligible-allowances'))
        ->assertJsonPath('total_count', 0);

    $this->getJson(route('hr.administrative-orders.api.eligible-allowances', ['until_date' => '2024-07-31']))
        ->assertJsonPath('total_count', 1);
});

it('does not list an employee who is already in an order that has not been executed', function () {
    $employee = hrEmployee(['next_allowance_date' => '2024-05-01', 'job_title_id' => null]);
    $service = new AdministrativeOrderService();

    $order = AdministrativeOrder::create(['order_type' => 'allowance', 'status' => 'draft', 'created_date' => now()]);
    DB::table('administrative_order_details')->insert([
        'administrative_order_id' => $order->id, 'employee_id' => $employee->id,
        'from_career_stage' => 3, 'to_career_stage' => 4, 'from_job_grade' => 5, 'to_job_grade' => 5,
        'old_salary' => 1, 'new_salary' => 2, 'eligibility_date' => '2024-05-01', 'status' => 'pending',
    ]);

    // بقائمة علاوات مفتوحة ← ما يطلع بقائمة علاوات ثانية
    expect($service->getEligibleEmployeesForAllowance([$employee->id])['total_count'])->toBe(0);

    // حذف المسودة يرجّعه
    $order->delete();
    expect($service->getEligibleEmployeesForAllowance([$employee->id])['total_count'])->toBe(1);
});

it('passes until_date to both create pages (today when missing or invalid)', function () {
    // بدون رسم الـ layout الكامل: رسمه بالاختبار يخرّب أول تشغيل لـ node بعده (اختبار الاستيراد)
    $controller = app(\App\Http\Controllers\Hr\AdministrativeOrderController::class);

    foreach (['createAllowanceList', 'createPromotionList'] as $method) {
        $dateOf = fn (array $query) => $controller->{$method}(\Illuminate\Http\Request::create('/', 'GET', $query))
            ->getData()['untilDate']->format('Y-m-d');

        expect($dateOf([]))->toBe('2024-06-01')
            ->and($dateOf(['until_date' => '2024-07-31']))->toBe('2024-07-31')
            ->and($dateOf(['until_date' => 'garbage']))->toBe('2024-06-01');
    }
});
