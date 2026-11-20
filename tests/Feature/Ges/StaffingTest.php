<?php

use App\Models\Ges\EmployeeMovement;
use App\Models\Ges\EmployeePositionAssignment;
use App\Services\Ges\StaffingService;
use Illuminate\Support\Facades\DB;

/*
 * التعليم العام والملاك (ges): النقل/التكليف/التنسيب (انفكاك ← مباشرة ← انتهاء) وتكليف الإدارة/المعاون.
 * مستقل عن اختبارات الـ HR: php vendor/bin/pest tests/Feature/Ges
 */

function staffingFacility(string $name): int
{
    return DB::table('facilitys')->insertGetId(['name' => $name, 'main_section_id' => null]);
}

function staffingEmployee(int $facilityId): \App\Models\Basic\Employee\Employee
{
    // أعمدة FK بجدول employees عدها قيم افتراضية تشير لجداول مرجعية فارغة بالاختبار
    $nullForeignKeys = array_fill_keys([
        'first_academic_achievement_id', 'academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id',
        'children_count_id', 'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
        'employee_status_id', 'employment_type_id', 'gender_id', 'marital_status_id', 'mother_language_id',
        'nationality_id', 'night_watchman_id', 'scientific_title_stage_id', 'security_guard_id', 'spouse_job_id',
        'university_service_id', 'job_grade_id', 'career_stage_id', 'job_title_id',
    ], null);

    $id = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, [
        'full_name' => 'موظف ' . uniqid(),
        'facility_id' => $facilityId,
    ]));

    return \App\Models\Basic\Employee\Employee::findOrFail($id);
}

test('every ges route requires a permission', function () {
    $routes = collect(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'ges.'));

    $unprotected = $routes
        ->reject(fn ($route) => collect($route->gatherMiddleware())->contains(fn ($m) => str_starts_with($m, 'permission:')))
        ->map(fn ($route) => $route->getName())->values()->all();

    expect($routes->count())->toBeGreaterThan(10)
        ->and($unprotected)->toBe([])
        ->and(collect(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'hr.staffing'))->count())->toBe(0);
});

function staffingOrder(array $overrides): array
{
    return array_merge(['order_number' => '100', 'order_date' => '2026-01-10'], $overrides);
}

test('a transfer changes the permanent post only on commencement', function () {
    [$a, $b] = [staffingFacility('A'), staffingFacility('B')];
    $employee = staffingEmployee($a);
    $service = new StaffingService();

    $movement = $service->createMovement(staffingOrder(['employee_id' => $employee->id, 'type' => 'transfer', 'to_facility_id' => $b]));
    expect($movement->from_facility_id)->toBe($a);

    $service->release($movement, '2026-01-12', 'R1');
    expect($employee->fresh()->facility_id)->toBe($a);

    $service->commence($movement->fresh(), '2026-01-15', 'C1');
    expect($employee->fresh()->facility_id)->toBe($b)
        ->and($movement->fresh()->status)->toBe('commenced');
});

test('commencement must follow release, and dates cannot go backwards', function () {
    [$a, $b] = [staffingFacility('A'), staffingFacility('B')];
    $employee = staffingEmployee($a);
    $service = new StaffingService();
    $movement = $service->createMovement(staffingOrder(['employee_id' => $employee->id, 'type' => 'transfer', 'to_facility_id' => $b]));

    expect(fn () => $service->commence($movement, '2026-01-15', null))->toThrow(DomainException::class);
    expect(fn () => $service->release($movement, '2026-01-01', null))->toThrow(DomainException::class);

    $service->release($movement, '2026-01-12', null);
    expect(fn () => $service->commence($movement->fresh(), '2026-01-11', null))->toThrow(DomainException::class);
});

test('an employee cannot have two open orders, and cannot move to the same place', function () {
    [$a, $b, $c] = [staffingFacility('A'), staffingFacility('B'), staffingFacility('C')];
    $employee = staffingEmployee($a);
    $service = new StaffingService();

    expect(fn () => $service->createMovement(staffingOrder(['employee_id' => $employee->id, 'type' => 'transfer', 'to_facility_id' => $a])))
        ->toThrow(DomainException::class);

    $first = $service->createMovement(staffingOrder(['employee_id' => $employee->id, 'type' => 'assignment', 'to_facility_id' => $b]));
    expect(fn () => $service->createMovement(staffingOrder(['employee_id' => $employee->id, 'type' => 'placement', 'to_facility_id' => $c])))
        ->toThrow(DomainException::class);

    $service->cancelMovement($first, 'خطأ');
    expect($service->createMovement(staffingOrder(['employee_id' => $employee->id, 'type' => 'placement', 'to_facility_id' => $c]))->status)
        ->toBe('issued');
});

test('an assignment keeps the permanent post and ending it returns the employee', function () {
    [$a, $b, $c] = [staffingFacility('A'), staffingFacility('B'), staffingFacility('C')];
    $employee = staffingEmployee($a);
    $service = new StaffingService();

    $first = $service->createMovement(staffingOrder(['employee_id' => $employee->id, 'type' => 'assignment', 'to_facility_id' => $b]));
    $service->release($first, '2026-01-12', null);
    $service->commence($first->fresh(), '2026-01-15', null);

    $employee->refresh();
    expect($employee->facility_id)->toBe($a)
        ->and($employee->facility_id_assignment)->toBe($b)
        ->and($employee->work_facility_id)->toBe($b);

    // تكليف جديد من مكان العمل الحالي: يبدأ من B، ومباشرته تنهي الأول
    $second = $service->createMovement(staffingOrder(['employee_id' => $employee->id, 'type' => 'assignment', 'to_facility_id' => $c, 'order_date' => '2026-03-01']));
    expect($second->from_facility_id)->toBe($b);
    $service->release($second, '2026-03-02', null);
    $service->commence($second->fresh(), '2026-03-05', null);

    expect($first->fresh()->status)->toBe('ended')
        ->and($first->fresh()->end_date->format('Y-m-d'))->toBe('2026-03-05')
        ->and($employee->fresh()->facility_id_assignment)->toBe($c);

    $service->endMovement($second->fresh(), '2026-06-01', 'E1');
    expect($employee->fresh()->facility_id_assignment)->toBeNull()
        ->and($employee->fresh()->facility_id)->toBe($a)
        ->and($second->fresh()->status)->toBe('ended');
});

test('a transfer cannot be ended and a commenced order cannot be cancelled', function () {
    [$a, $b] = [staffingFacility('A'), staffingFacility('B')];
    $employee = staffingEmployee($a);
    $service = new StaffingService();
    $movement = $service->createMovement(staffingOrder(['employee_id' => $employee->id, 'type' => 'transfer', 'to_facility_id' => $b]));
    $service->release($movement, '2026-01-12', null);
    $service->commence($movement->fresh(), '2026-01-15', null);

    expect(fn () => $service->endMovement($movement->fresh(), '2026-02-01', null))->toThrow(DomainException::class)
        ->and(fn () => $service->cancelMovement($movement->fresh(), 'x'))->toThrow(DomainException::class);
});

test('a facility has one active manager: the new one ends the old one', function () {
    $school = staffingFacility('School');
    [$old, $new, $assistant] = [staffingEmployee($school), staffingEmployee($school), staffingEmployee($school)];
    $service = new StaffingService();

    $first = $service->createPosition(staffingOrder(['employee_id' => $old->id, 'facility_id' => $school, 'position' => 'manager']));
    $service->commencePosition($first, '2026-01-15');

    $help = $service->createPosition(staffingOrder(['employee_id' => $assistant->id, 'facility_id' => $school, 'position' => 'assistant', 'assistant_title' => 'معاون إداري']));
    $service->commencePosition($help, '2026-01-15');

    $second = $service->createPosition(staffingOrder(['employee_id' => $new->id, 'facility_id' => $school, 'position' => 'manager', 'order_number' => '200', 'order_date' => '2026-05-01']));
    expect(fn () => $service->createPosition(staffingOrder(['employee_id' => $old->id, 'facility_id' => $school, 'position' => 'manager'])))
        ->toThrow(DomainException::class); // القديم بعده نافذ

    $service->commencePosition($second, '2026-05-03');

    expect($first->fresh()->status)->toBe('ended')
        ->and($first->fresh()->end_date->format('Y-m-d'))->toBe('2026-05-03')
        ->and($help->fresh()->status)->toBe('active')
        ->and($help->fresh()->position_label)->toBe('معاون إداري')
        ->and(EmployeePositionAssignment::where('facility_id', $school)->where('position', 'manager')->active()->count())->toBe(1);

    $service->endPosition($help->fresh(), '2026-06-01', 'E9', 'تقاعد');
    expect($help->fresh()->status)->toBe('ended');
});

test('facility staff splits own, assigned-in and working-outside employees', function () {
    [$a, $b] = [staffingFacility('A'), staffingFacility('B')];
    $stays = staffingEmployee($a);
    $leaves = staffingEmployee($a);
    $service = new StaffingService();

    $m = $service->createMovement(staffingOrder(['employee_id' => $leaves->id, 'type' => 'placement', 'to_facility_id' => $b]));
    $service->release($m, '2026-01-12', null);
    $service->commence($m->fresh(), '2026-01-15', null);

    $staffA = $service->facilityStaff($a);
    $staffB = $service->facilityStaff($b);

    expect($staffA['own_working']->pluck('id')->all())->toBe([$stays->id])
        ->and($staffA['own_outside']->pluck('id')->all())->toBe([$leaves->id])
        ->and($staffB['placed_in']->pluck('id')->all())->toBe([$leaves->id])
        ->and($staffB['own_working'])->toHaveCount(0);
});

// بدون رسم الصفحة بالـ layout: يخرّب node بـ EmployeeImportWithoutQueueTest (docs/hr.md §8)
test('controller passes view data and records release with a redirect', function () {
    [$a, $b] = [staffingFacility('A'), staffingFacility('B')];
    $employee = staffingEmployee($a);
    $movement = (new StaffingService())->createMovement(staffingOrder(['employee_id' => $employee->id, 'type' => 'assignment', 'to_facility_id' => $b]));
    $controller = new \App\Http\Controllers\Ges\StaffingController();

    expect($controller->index()->getData()['counts']['pending_release'])->toBe(1)
        ->and($controller->movementsIndex(\Illuminate\Http\Request::create('/', 'GET', ['type' => 'assignment']))->getData()['movements']->total())->toBe(1)
        ->and($controller->movementsShow($movement->id)->getData()['movement']->id)->toBe($movement->id)
        ->and($controller->facility(\Illuminate\Http\Request::create('/', 'GET', ['facility_id' => $b]))->getData()['staff']['incoming'])->toHaveCount(1);

    $request = \Illuminate\Http\Request::create('/', 'POST', ['release_date' => '2026-01-12']);
    app()->instance('request', $request);
    $controller->movementsRelease($request, $movement->id);
    expect($movement->fresh()->status)->toBe('released');

    // خطأ منطقي يرجع برسالة بدل exception
    $controller->movementsRelease($request, $movement->id);
    expect(session('error'))->toBe('لا يمكن تسجيل الانفكاك لهذا الأمر بحالته الحالية.');
});

test('facility correction changes the permanent post directly and refuses employees with orders', function () {
    [$a, $b, $c] = [staffingFacility('A'), staffingFacility('B'), staffingFacility('C')];
    [$e1, $e2, $withOrder] = [staffingEmployee($a), staffingEmployee($a), staffingEmployee($a)];
    $service = new StaffingService();

    expect($service->correctFacilities([$e1->id => $b, $e2->id => $c]))->toBe(2)
        ->and($e1->fresh()->facility_id)->toBe($b)
        ->and($e2->fresh()->facility_id)->toBe($c)
        ->and(EmployeeMovement::count())->toBe(0)
        // نفس الجهة ما تنحسب
        ->and($service->correctFacilities([$e1->id => $b]))->toBe(0);

    $service->createMovement(staffingOrder(['employee_id' => $withOrder->id, 'type' => 'transfer', 'to_facility_id' => $b]));
    expect($service->correctionLockedIds([$e1->id, $withOrder->id]))->toBe([$withOrder->id]);

    // الكل يترفض إذا واحد مقفول
    expect(fn () => $service->correctFacilities([$e1->id => $c, $withOrder->id => $c]))->toThrow(DomainException::class);
    expect($e1->fresh()->facility_id)->toBe($b);

    $controller = new \App\Http\Controllers\Ges\StaffingController();
    $data = $controller->facilityCorrection(\Illuminate\Http\Request::create('/', 'GET', ['facility_id' => $a]))->getData();
    expect($data['employees']->pluck('id')->all())->toBe([$withOrder->id])
        ->and($data['locked'])->toBe([$withOrder->id]);

    $request = \Illuminate\Http\Request::create('/', 'POST', ['changes' => [$e2->id => $a]]);
    app()->instance('request', $request);
    $controller->facilityCorrectionStore($request);
    expect($e2->fresh()->facility_id)->toBe($a)
        ->and(session('success'))->toBe('تم تصحيح ملاك 1 موظف.');
});
