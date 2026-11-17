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
