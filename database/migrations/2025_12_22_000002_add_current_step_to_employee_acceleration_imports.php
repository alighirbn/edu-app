<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employee_acceleration_imports', function (Blueprint $table) {
            // المرحلة الحالية من التسريع
            $table->unsignedTinyInteger('current_acceleration_step')->default(1)->after('notes');

            // تواريخ استحقاق التسريع
            $table->date('first_acceleration_due_date')->nullable()->after('current_acceleration_step');
            $table->date('second_acceleration_due_date')->nullable()->after('first_acceleration_due_date');

            // حالة كل مرحلة تسريع
            $table->enum('first_acceleration_status', ['pending', 'eligible', 'executed', 'skipped'])
                ->default('pending')->after('second_acceleration_due_date');
            $table->enum('second_acceleration_status', ['pending', 'eligible', 'executed', 'skipped', 'not_applicable'])
                ->default('not_applicable')->after('first_acceleration_status');

            // تاريخ تنفيذ كل مرحلة
            $table->date('first_acceleration_executed_at')->nullable()->after('second_acceleration_status');
            $table->date('second_acceleration_executed_at')->nullable()->after('first_acceleration_executed_at');

            // هل الدورة التدريبية مكتملة
            $table->boolean('training_completed')->default(false)->after('training_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_acceleration_imports', function (Blueprint $table) {
            $table->dropColumn([
                'current_acceleration_step',
                'first_acceleration_due_date',
                'second_acceleration_due_date',
                'first_acceleration_status',
                'second_acceleration_status',
                'first_acceleration_executed_at',
                'second_acceleration_executed_at',
                'training_completed',
            ]);
        });
    }
};
