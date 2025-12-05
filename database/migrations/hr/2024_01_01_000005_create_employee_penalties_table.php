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
        Schema::create('employee_penalties', function (Blueprint $table) {
            $table->id();

            // الموظف ونوع العقوبة
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('penalty_type_id')->constrained('penalty_types')->onDelete('restrict');

            // تاريخ ورقم الأمر
            $table->date('penalty_date');
            $table->string('penalty_order_number', 100);
            $table->date('penalty_order_date')->nullable();

            // ✅ تفاصيل العقوبة (خاصة بقطع الراتب وإنقاص الراتب)
            $table->integer('salary_cut_days')->nullable(); // عدد أيام قطع الراتب (1-10)
            $table->decimal('salary_reduction_percentage', 5, 2)->nullable(); // نسبة إنقاص الراتب (حتى 10%)
            $table->integer('salary_reduction_months')->nullable(); // مدة إنقاص الراتب (6-24 شهر)

            // ✅ مدة التأخير المحسوبة فعلياً (بالأشهر)
            $table->integer('calculated_delay_months');

            // تواريخ نفاذ العقوبة
            $table->date('start_date'); // تاريخ بدء احتساب التأخير
            $table->date('end_date')->nullable(); // تاريخ نهاية التأخير (إن وُجد)

            // ✅ حالة العقوبة
            $table->enum('status', [
                'active',    // نافذة
                'expired',   // استنفدت أثرها
                'cancelled'  // ملغاة
            ])->default('active');

            // الإلغاء
            $table->string('cancellation_order_number', 100)->nullable();
            $table->date('cancellation_date')->nullable();
            $table->enum('cancellation_reason', [
                'administrative',  // إداري
                'appreciation',    // بالشكر (المادة 21)
                'judicial',        // قضائي
                'other'           // أخرى
            ])->nullable();

            // ملاحظات
            $table->text('penalty_reason')->nullable(); // سبب فرض العقوبة
            $table->text('notes')->nullable();

            $table->timestamps();

            // Indexes
            $table->index(['employee_id', 'status']);
            $table->index('penalty_date');
            $table->index('start_date');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_penalties');
    }
};
