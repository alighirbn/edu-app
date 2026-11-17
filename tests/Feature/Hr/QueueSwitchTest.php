<?php

use App\Jobs\RecalculateEmployeesBatchJob;
use App\Models\Basic\Employee\Employee;
use App\Models\HR\RecalculationLock;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/*
 * config('hr.use_queue') يحدد: إعادة الحساب الجماعية تنفذ مباشرة أو ترسل للـ Queue.
 */

beforeEach(function () {
    Carbon::setTestNow('2024-06-01');

    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }
    DB::table('job_grade_rules')->insert([
        'job_grade' => 5, 'required_service_years' => 4, 'max_allowances' => 10, 'allowance_amount' => 1000, 'can_promote' => true,
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

function queueTestEmployee(): int
{
    $nullForeignKeys = array_fill_keys([
        'academic_achievement_id', 'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id',
        'children_count_id', 'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
        'employee_status_id', 'employment_type_id', 'facility_id', 'gender_id', 'marital_status_id',
        'mother_language_id', 'nationality_id', 'night_watchman_id', 'scientific_title_stage_id',
        'security_guard_id', 'spouse_job_id', 'university_service_id',
    ], null);

    return DB::table('employees')->insertGetId(array_merge($nullForeignKeys, [
        'full_name' => 'Queue Test',
        'job_grade_id' => 5,
        'career_stage_id' => 3,
        'appointment_date' => '2015-01-01',
        'job_grade_date' => '2020-01-01',
        'career_stage_date' => '2023-01-01',
    ]));
}

test('with the queue disabled, recalculation runs immediately and completes its lock', function () {
    // نفس إعداد الإنتاج (QUEUE_CONNECTION=database): لو انرسل للـ Queue ما راح يتنفذ وينضاف لجدول jobs
    config(['hr.use_queue' => false, 'queue.default' => 'database']);

    $ids = [queueTestEmployee(), queueTestEmployee()];

    $result = (new EmployeeRecalculationService())->dispatchRecalculationJobs($ids, 'manual');

    expect(DB::table('jobs')->count())->toBe(0)
        ->and($result['success'])->toBeTrue()
        ->and($result['queued'])->toBeFalse()
        ->and($result['message'])->toBe('تمت إعادة حساب 2 موظف');

    foreach ($ids as $id) {
        $employee = Employee::find($id);
        expect(Carbon::parse($employee->next_allowance_date)->toDateString())->toBe('2024-01-01')
            ->and($employee->last_recalculation_date)->not->toBeNull();
    }

    expect(RecalculationLock::find($result['lock_id'])->status)->toBe('completed');
});

test('with the queue enabled, recalculation is pushed to the queue', function () {
    config(['hr.use_queue' => true]);
    Queue::fake();

    $id = queueTestEmployee();

    $result = (new EmployeeRecalculationService())->dispatchRecalculationJobs([$id], 'manual');

    Queue::assertPushed(RecalculateEmployeesBatchJob::class, 1);
    expect($result['success'])->toBeTrue()
        ->and(Employee::find($id)->last_recalculation_date)->toBeNull();
});

test('an empty employee list recalculates nobody and leaves no stuck lock', function () {
    config(['hr.use_queue' => false]);

    $id = queueTestEmployee();

    $result = (new EmployeeRecalculationService())->dispatchRecalculationJobs([], 'manual');

    expect($result['total_employees'])->toBe(0)
        ->and(Employee::find($id)->last_recalculation_date)->toBeNull()
        ->and(RecalculationLock::count())->toBe(0);
});
