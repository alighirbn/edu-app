<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * حذف أمر التصويب = تراجع عنه: التواريخ ترجع، والكتب المسجّلة بيه تنفك.
 * - appreciation_letter_usage.correction_order_id: الكتب اللي انسجّلت مستعملة بالأمر (حتى تنفك عند الحذف).
 * - صلاحية hr-correction-orders-delete: تنعطى للأدوار اللي تنشئ أوامر تصويب.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appreciation_letter_usage', function (Blueprint $table) {
            $table->foreignId('correction_order_id')->nullable()->after('employee_penalty_id')
                ->constrained('correction_orders')->nullOnDelete();
        });

        $permission = Permission::findOrCreate('hr-correction-orders-delete', config('auth.defaults.guard', 'web'));
        Role::whereHas('permissions', fn ($q) => $q->where('name', 'hr-correction-orders-create'))
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('appreciation_letter_usage', function (Blueprint $table) {
            $table->dropConstrainedForeignId('correction_order_id');
        });

        Permission::where('name', 'hr-correction-orders-delete')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
