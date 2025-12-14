<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Helper function to create index only if it doesn't exist
        $createIndexIfNotExists = function($table, $indexName, $columns) {
            $exists = DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]);
            if (empty($exists)) {
                $columnList = is_array($columns) ? implode(', ', $columns) : $columns;
                DB::statement("CREATE INDEX {$indexName} ON {$table}({$columnList})");
            }
        };

        // Employees table indexes
        $createIndexIfNotExists('employees', 'idx_employees_job_number', 'job_number');
        $createIndexIfNotExists('employees', 'idx_employees_full_name', 'full_name');
        $createIndexIfNotExists('employees', 'idx_employees_bank_account', 'bank_account');
        $createIndexIfNotExists('employees', 'idx_employees_salary_address_id', 'salary_address_id');

        // Payroll table indexes
        $createIndexIfNotExists('payroll', 'idx_payroll_employee_month', ['employee_id', 'financial_month_id']);

        // Payroll last values table indexes
        $createIndexIfNotExists('payroll_last_values', 'idx_payroll_last_values_employee', 'employee_id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex('idx_employees_job_number');
            $table->dropIndex('idx_employees_full_name');
            $table->dropIndex('idx_employees_bank_account');
            $table->dropIndex('idx_employees_salary_address_id');
        });

        Schema::table('payroll', function (Blueprint $table) {
            $table->dropIndex('idx_payroll_employee_month');
        });

        Schema::table('payroll_last_values', function (Blueprint $table) {
            $table->dropIndex('idx_payroll_last_values_employee');
        });
    }
};
