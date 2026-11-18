<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - overridden_fields: الحقول اللي المحاسب تجاوز قيمتها المحسوبة يدوياً (حتى الملء التلقائي يحافظ عليها).
 * - راتب واحد لكل موظف بالشهر، وشهر مالي واحد لكل سنة/شهر.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll', function (Blueprint $table) {
            $table->json('overridden_fields')->nullable()->after('nominal_salary_amount');
            $table->unique(['employee_id', 'financial_month_id'], 'payroll_employee_month_unique');
        });

        Schema::table('payroll_date', function (Blueprint $table) {
            $table->unique(['payroll_year', 'payroll_month'], 'payroll_date_year_month_unique');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_date', function (Blueprint $table) {
            $table->dropUnique('payroll_date_year_month_unique');
        });

        Schema::table('payroll', function (Blueprint $table) {
            $table->dropUnique('payroll_employee_month_unique');
            $table->dropColumn('overridden_fields');
        });
    }
};
