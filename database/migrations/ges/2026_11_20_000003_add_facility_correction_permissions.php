<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * صفحة تصحيح الملاك جماعياً (ges.facility-correction): صلاحيتين جديدتين تنعطى لأدوار dashboard-ges.
 * آمن للتكرار (على تنصيب جديد 000001 أنشأتها أصلاً).
 */
return new class extends Migration
{
    private const PERMISSIONS = ['ges-facility-correction', 'ges-facility-correction-store'];

    public function up(): void
    {
        $guard = config('auth.defaults.guard', 'web');
        $roles = Role::whereHas('permissions', fn ($q) => $q->where('name', 'dashboard-ges'))->get();

        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::findOrCreate($name, $guard);
            $roles->each(fn (Role $role) => $role->givePermissionTo($permission));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', self::PERMISSIONS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
