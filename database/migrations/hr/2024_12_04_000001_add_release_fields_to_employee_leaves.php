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
        Schema::table('employee_leaves', function (Blueprint $table) {
            // تاريخ وأمر الانفكاك
            $table->date('release_date')->nullable()->after('start_date')
                ->comment('تاريخ الانفكاك الفعلي');
            $table->string('release_order_number', 100)->nullable()->after('release_date')
                ->comment('رقم أمر الانفكاك');
            $table->date('release_order_date')->nullable()->after('release_order_number')
                ->comment('تاريخ أمر الانفكاك');

            // تعديل التعليقات الموجودة للتوضيح
            $table->date('start_date')->comment('تاريخ بداية الإجازة (حسب الأمر الأصلي)')->change();
            $table->date('return_date')->nullable()->comment('تاريخ المباشرة الفعلي')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_leaves', function (Blueprint $table) {
            $table->dropColumn([
                'release_date',
                'release_order_number',
                'release_order_date',
            ]);
        });
    }
};
