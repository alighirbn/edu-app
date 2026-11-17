<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * صلاحيات للمسارات اللي كانت بدون صلاحية (أو بصلاحية hr-dashboard فقط).
 *
 * كل صلاحية جديدة تنعطى للأدوار اللي عندها الصلاحية "المصدر" المقابلة،
 * فما أحد يفقد وصول كان عنده، والأدوار الجديدة تقدر تتحكم بيها بشكل منفصل.
 */
return new class extends Migration
{
    /** صلاحية جديدة => الصلاحية المصدر (من عنده المصدر ياخذ الجديدة) */
    private array $permissions = [
        // مراحل المحضر والقرار والأمر الإداري للترفيع
        'hr-administrative-orders-send-protocol' => 'hr-administrative-orders-issue',
        'hr-administrative-orders-create-protocol' => 'hr-administrative-orders-issue',
        'hr-administrative-orders-send-decision' => 'hr-administrative-orders-issue',
        'hr-administrative-orders-issue-decision' => 'hr-administrative-orders-issue',
        'hr-administrative-orders-send-order' => 'hr-administrative-orders-issue',
        'hr-administrative-orders-issue-order' => 'hr-administrative-orders-issue',

        // استيراد الموظفين من Excel
        'hr-employee-import-index' => 'hr-employee-data-correction-update',
        'hr-employee-import-upload' => 'hr-employee-data-correction-update',
        'hr-employee-import-delete' => 'hr-employee-data-correction-update',

        // المسار الوظيفي (كان كله بـ hr-dashboard حتى التصحيح)
        'hr-career-timeline-index' => 'hr-dashboard',
        'hr-career-timeline-show' => 'hr-dashboard',
        'hr-career-timeline-correct' => 'hr-employee-data-correction-update',
        'hr-career-timeline-recalculate' => 'hr-employee-data-correction-update',
    ];

    public function up(): void
    {
        $guard = config('auth.defaults.guard', 'web');

        foreach ($this->permissions as $name => $source) {
            $permission = Permission::findOrCreate($name, $guard);

            Role::whereHas('permissions', fn ($q) => $q->where('name', $source))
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
