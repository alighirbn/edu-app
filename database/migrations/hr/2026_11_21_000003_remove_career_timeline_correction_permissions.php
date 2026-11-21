<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * المسار الوظيفي صار عرض فقط (2026-11-21): انشال تصويب المرحلة وإعادة الحساب منه.
 * تصويب تواريخ الاستحقاق بأمر التصويب، وتصحيح الدرجة/المرحلة/تاريخ الدرجة من تصحيح البيانات.
 * down يرجّع الصلاحيتين لأدوار hr-employee-data-correction-update (نفس 2026_11_17_000001).
 */
return new class extends Migration
{
    private array $permissions = ['hr-career-timeline-correct', 'hr-career-timeline-recalculate'];
    private string $source = 'hr-employee-data-correction-update';

    public function up(): void
    {
        Permission::whereIn('name', $this->permissions)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $guard = config('auth.defaults.guard', 'web');

        foreach ($this->permissions as $name) {
            $permission = Permission::findOrCreate($name, $guard);

            Role::whereHas('permissions', fn ($q) => $q->where('name', $this->source))
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
