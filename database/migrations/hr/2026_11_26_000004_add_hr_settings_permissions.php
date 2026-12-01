<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * صلاحيات صفحة إعدادات الـ HR. تنعطى للأدوار اللي تقدر تعيد حساب الكل،
 * لأن تغيير قواعد الحساب يحتاج إعادة حساب الكل بعده.
 */
return new class extends Migration
{
    /** صلاحية جديدة => الصلاحيات المصدر */
    private array $permissions = [
        'hr-settings-edit' => ['hr-promotions-recalculate-all'],
        'hr-settings-update' => ['hr-promotions-recalculate-all'],
    ];

    public function up(): void
    {
        $guard = config('auth.defaults.guard', 'web');

        foreach ($this->permissions as $name => $sources) {
            $permission = Permission::findOrCreate($name, $guard);

            Role::whereHas('permissions', fn ($q) => $q->whereIn('name', $sources))
                ->get()
                ->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', array_keys($this->permissions))->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
