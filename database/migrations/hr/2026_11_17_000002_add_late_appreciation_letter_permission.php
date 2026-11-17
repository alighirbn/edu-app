<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * صلاحية تطبيق كتاب شكر متأخر على علاوة/ترفيع منفّذ (LateAppreciationLetterService).
 * تنعطى للأدوار اللي تقدر تصدر كتب الشكر.
 */
return new class extends Migration
{
    private string $permission = 'hr-appreciation-apply-late';
    private string $source = 'hr-appreciation-issue';

    public function up(): void
    {
        $permission = Permission::findOrCreate($this->permission, config('auth.defaults.guard', 'web'));

        Role::whereHas('permissions', fn ($q) => $q->where('name', $this->source))
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', $this->permission)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
