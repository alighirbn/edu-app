<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * صلاحيات أوامر التصويب. كل صلاحية تنعطى للأدوار اللي عندها أي وحدة من مصادرها:
 * اللي يصحح المسار يقدر ينشئ أمر تصويب، واللي يطبّق كتاب شكر متأخر يشوف الأمر اللي ينخلق منه.
 */
return new class extends Migration
{
    /** صلاحية جديدة => الصلاحيات المصدر */
    private array $permissions = [
        'hr-correction-orders-index' => ['hr-career-timeline-show', 'hr-appreciation-apply-late'],
        'hr-correction-orders-show' => ['hr-career-timeline-show', 'hr-appreciation-apply-late'],
        'hr-correction-orders-create' => ['hr-career-timeline-correct', 'hr-appreciation-apply-late'],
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
