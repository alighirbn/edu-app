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
        Schema::table('employees', function (Blueprint $table) {
            $table->index(['next_allowance_date'], 'idx_next_allowance_date');
            $table->index(['next_promotion_date'], 'idx_next_promotion_date');
        });

        Schema::table('employee_leaves', function (Blueprint $table) {
            $table->index(['employee_id', 'status'], 'idx_employee_leaves_status');
        });

        Schema::table('employee_absences', function (Blueprint $table) {
            $table->index(['employee_id', 'status'], 'idx_employee_absences_status');
        });

        Schema::table('academic_placement_accelerations', function (Blueprint $table) {
            $table->index(['employee_id', 'status'], 'idx_accelerations_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex('idx_next_allowance_date');
            $table->dropIndex('idx_next_promotion_date');
        });

        Schema::table('employee_leaves', function (Blueprint $table) {
            $table->dropIndex('idx_employee_leaves_status');
        });

        Schema::table('employee_absences', function (Blueprint $table) {
            $table->dropIndex('idx_employee_absences_status');
        });

        Schema::table('academic_placement_accelerations', function (Blueprint $table) {
            $table->dropIndex('idx_accelerations_status');
        });
    }
};
