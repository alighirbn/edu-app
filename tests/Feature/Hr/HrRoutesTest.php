<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/*
 * مسارات HR: كل مسار عليه صلاحية، وما في مسار مخفي ورا /{id}.
 */

test('every hr route requires a permission', function () {
    $unprotected = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'hr.'))
        ->reject(fn ($route) => collect($route->gatherMiddleware())->contains(fn ($m) => str_starts_with($m, 'permission:')))
        ->map(fn ($route) => $route->getName())
        ->values()
        ->all();

    expect($unprotected)->toBe([]);
});

test('static paths are not swallowed by /{id}', function (string $method, string $uri, string $action) {
    $route = Route::getRoutes()->match(Request::create($uri, $method));

    expect($route->getActionMethod())->toBe($action);
})->with([
    ['GET', '/hr/employee-import/history', 'history'],
    ['GET', '/hr/employee-import/status/abc-123', 'status'],
    ['GET', '/hr/employee-import/5', 'show'],
    ['GET', '/hr/administrative-orders/check-recalculation', 'checkRecalculationStatus'],
    ['GET', '/hr/administrative-orders/recalculation-monitor', 'recalculationMonitor'],
    ['GET', '/hr/administrative-orders/7', 'show'],
]);

test('views never hardcode /hr/ paths (the site runs under /edu-app/public/{lang}/)', function () {
    $offenders = collect(\Illuminate\Support\Facades\File::allFiles(resource_path('views')))
        ->filter(fn ($file) => preg_match('/[`\'"]\/hr\//', $file->getContents()))
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

test('the permissions migration grants new permissions to roles holding the source permission', function () {
    $migration = require database_path('migrations/hr/2026_11_17_000001_add_missing_hr_route_permissions.php');
    $migration->down();

    Permission::findOrCreate('hr-administrative-orders-issue');
    Permission::findOrCreate('hr-dashboard');
    $issuer = Role::create(['name' => 'issuer']);
    $issuer->givePermissionTo('hr-administrative-orders-issue');
    $viewer = Role::create(['name' => 'viewer']);
    $viewer->givePermissionTo('hr-dashboard');

    $migration->up();
    $migration->up(); // التكرار آمن

    expect($issuer->fresh()->hasPermissionTo('hr-administrative-orders-issue-decision'))->toBeTrue()
        ->and($issuer->fresh()->hasPermissionTo('hr-employee-import-upload'))->toBeFalse()
        ->and($viewer->fresh()->hasPermissionTo('hr-career-timeline-show'))->toBeTrue()
        ->and($viewer->fresh()->hasPermissionTo('hr-career-timeline-correct'))->toBeFalse()
        ->and(Permission::where('name', 'like', 'hr-employee-import-%')->count())->toBe(3);
});
