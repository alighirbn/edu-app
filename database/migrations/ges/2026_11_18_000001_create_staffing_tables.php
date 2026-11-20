<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * موديول التعليم العام والملاك (ges)، مستقل عن الـ HR:
 * - employee_movements: أوامر النقل والتكليف والتنسيب، مع الانفكاك والمباشرة.
 * - employee_position_assignments: تكليف الموظف بالإدارة (مدير) أو معاون.
 * الصلاحيات تنعطى للأدوار اللي عندها dashboard-ges (مدخل الموديول بالقائمة الرئيسية).
 * انشغّلت أول مرة من database/migrations/hr بصلاحيات hr-staffing-*، والتسمية تتصلّح بـ 000002.
 */
return new class extends Migration
{
    public const PERMISSIONS = [
        'ges-facility',
        'ges-employees-search',
        'ges-movements-index',
        'ges-movements-create',
        'ges-movements-store',
        'ges-movements-show',
        'ges-movements-release',
        'ges-movements-commence',
        'ges-movements-end',
        'ges-movements-cancel',
        'ges-positions-index',
        'ges-positions-create',
        'ges-positions-store',
        'ges-positions-commence',
        'ges-positions-end',
        'ges-positions-cancel',
        'ges-facility-correction',
        'ges-facility-correction-store',
    ];

    private string $source = 'dashboard-ges';

    public function up(): void
    {
        if (!Schema::hasTable('employee_movements')) {
            Schema::create('employee_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->enum('type', ['transfer', 'assignment', 'placement']); // نقل / تكليف / تنسيب

                $table->unsignedBigInteger('from_facility_id')->nullable();
                $table->foreign('from_facility_id')->references('id')->on('facilitys');
                $table->unsignedBigInteger('to_facility_id');
                $table->foreign('to_facility_id')->references('id')->on('facilitys');

                $table->string('order_number', 50);
                $table->date('order_date');
                $table->date('expected_end_date')->nullable(); // للتكليف والتنسيب المحدد بمدة

                // issued → released (انفكاك) → commenced (مباشرة) → ended (انتهاء التكليف/التنسيب)
                $table->enum('status', ['issued', 'released', 'commenced', 'ended', 'cancelled'])->default('issued');

                $table->date('release_date')->nullable();
                $table->string('release_order_number', 50)->nullable();
                $table->date('commencement_date')->nullable();
                $table->string('commencement_order_number', 50)->nullable();
                $table->date('end_date')->nullable();
                $table->string('end_order_number', 50)->nullable();
                $table->string('cancellation_reason')->nullable();

                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['employee_id', 'type', 'status']);
                $table->index(['to_facility_id', 'status']);
            });
        }

        if (!Schema::hasTable('employee_position_assignments')) {
            Schema::create('employee_position_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->unsignedBigInteger('facility_id');
                $table->foreign('facility_id')->references('id')->on('facilitys');
                $table->enum('position', ['manager', 'assistant']); // مدير (الإدارة) / معاون
                $table->string('assistant_title', 100)->nullable();  // مثلاً: معاون إداري، معاون فني

                $table->string('order_number', 50);
                $table->date('order_date');

                // issued → active (مباشرة) → ended (انتهاء)
                $table->enum('status', ['issued', 'active', 'ended', 'cancelled'])->default('issued');
                $table->date('commencement_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('end_order_number', 50)->nullable();
                $table->string('end_reason')->nullable();

                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['facility_id', 'position', 'status']);
                $table->index(['employee_id', 'status']);
            });
        }

        $guard = config('auth.defaults.guard', 'web');
        $roles = Role::whereHas('permissions', fn ($q) => $q->where('name', $this->source))->get();
        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::findOrCreate($name, $guard);
            $roles->each(fn (Role $role) => $role->givePermissionTo($permission));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_position_assignments');
        Schema::dropIfExists('employee_movements');
        Permission::whereIn('name', self::PERMISSIONS)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
