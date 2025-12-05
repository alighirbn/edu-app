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
        Schema::create('penalty_types', function (Blueprint $table) {
            $table->id();

            // اسم العقوبة
            $table->string('penalty_name');

            // ✅ كود العقوبة حسب القانون (للبرمجة)
            $table->enum('penalty_code', [
                'attention',        // لفت النظر
                'warning',          // الإنذار
                'salary_cut',       // قطع الراتب
                'reprimand',        // التوبيخ
                'salary_reduction', // إنقاص الراتب
                'grade_demotion',   // تنزيل الدرجة
                'dismissal',        // الفصل
                'termination'       // العزل
            ])->unique();

            // ✅ مدة التأخير الأساسية (بالأشهر)
            // قد تكون null إذا كانت العقوبة تعتمد على عدد الأيام (مثل قطع الراتب)
            $table->integer('base_delay_months')->nullable();

            // ✅ هل تحتاج حساب خاص (مثل قطع الراتب حسب عدد الأيام)
            $table->boolean('requires_custom_calculation')->default(false);

            // ✅ الصيغة الحسابية (للعقوبات الخاصة)
            // مثلاً: "days <= 5 ? 5 : days * 1" لقطع الراتب
            $table->text('calculation_formula')->nullable();

            // التأثير
            $table->boolean('affects_allowance')->default(true);
            $table->boolean('affects_promotion')->default(true);

            // ✅ شدة العقوبة (للمادة 9 ثانياً - العقوبة الأشد)
            // 1 = أخف، 8 = أشد
            $table->tinyInteger('severity_level')->default(1);

            // ✅ هل يمكن إلغاؤها بالشكر (المادة 21)
            $table->boolean('can_be_cancelled_by_appreciation')->default(false);

            // ✅ عدد الشكر المطلوب للإلغاء
            $table->tinyInteger('appreciations_required_to_cancel')->default(0);

            // الوصف القانوني
            $table->text('legal_description')->nullable();

            // ملاحظات عامة
            $table->text('notes')->nullable();

            // ✅ نشط/غير نشط
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Indexes
            $table->index('penalty_code');
            $table->index('severity_level');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penalty_types');
    }
};
