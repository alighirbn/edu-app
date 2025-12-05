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
        Schema::table('appreciation_letter_usage', function (Blueprint $table) {
            // إضافة حقل للتمييز بين الاستخدام التلقائي واليدوي
            $table->boolean('selected_by_user')->default(false)
                ->after('months_credited')
                ->comment('true = اختيار يدوي (لإلغاء عقوبة)، false = استخدام تلقائي (للعلاوة/الترفيع)');

            // إضافة حقل لربط الاستخدام بعقوبة معينة (في حالة إلغاء العقوبة)
            $table->foreignId('employee_penalty_id')->nullable()
                ->after('administrative_order_id')
                ->constrained('employee_penalties')
                ->onDelete('set null')
                ->comment('معرف العقوبة التي تم إلغاؤها بهذا الكتاب');

            // إضافة index لتحسين الأداء
            $table->index(['employee_id', 'used_for', 'selected_by_user'], 'alu_emp_used_sel_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appreciation_letter_usage', function (Blueprint $table) {
            $table->dropForeign(['employee_penalty_id']);
            $table->dropIndex(['employee_id', 'used_for', 'selected_by_user']);
            $table->dropColumn(['selected_by_user', 'employee_penalty_id']);
        });
    }
};
