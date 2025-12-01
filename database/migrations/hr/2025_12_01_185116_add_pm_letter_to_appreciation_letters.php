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
        Schema::table('appreciation_letters', function (Blueprint $table) {
            // ✅ إضافة حقل لتحديد إذا كان كتاب شكر من رئيس الوزراء
            $table->boolean('is_pm_letter')->default(false)->after('type')
                ->comment('هل هو كتاب شكر من رئيس الوزراء؟');

            // ✅ إضافة حقل لعدد الأشهر (للمرونة المستقبلية)
            $table->integer('credit_months')->default(1)->after('is_pm_letter')
                ->comment('عدد أشهر القدم (1 عادي، 6 رئيس وزراء)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appreciation_letters', function (Blueprint $table) {
            $table->dropColumn(['is_pm_letter', 'credit_months']);
        });
    }
};
