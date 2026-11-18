<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * التعليم العام والملاك طلع من الـ HR لموديول مستقل (ges).
 * صلاحيات hr-staffing-* القديمة تنحذف، وصلاحيات ges-* تنعطى للأدوار اللي عندها dashboard-ges.
 * الجداول ما تتغير (بيها بيانات). آمن للتكرار، وعلى تنصيب جديد ما يسوي شي غير التأكد.
 */
return new class extends Migration
{
    public function up(): void
    {
        Permission::where('name', 'like', 'hr-staffing-%')->delete();

        $create = require __DIR__ . '/2026_11_18_000001_create_staffing_tables.php';
        $guard = config('auth.defaults.guard', 'web');
        $roles = Role::whereHas('permissions', fn ($q) => $q->where('name', 'dashboard-ges'))->get();

        foreach ($create::PERMISSIONS as $name) {
            $permission = Permission::findOrCreate($name, $guard);
            $roles->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // لا رجوع: الصلاحيات القديمة كانت لنفس الصفحات
    }
};
