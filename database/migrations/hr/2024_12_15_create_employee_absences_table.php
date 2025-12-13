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
        Schema::create('employee_absences', function (Blueprint $table) {
            $table->id();

            // معرف الموظف
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->onDelete('cascade')
                ->comment('معرف الموظف');

            // فترة الغياب
            $table->date('start_date')->comment('تاريخ بداية الغياب');
            $table->date('end_date')->comment('تاريخ نهاية الغياب');

            // الأيام المستثناة (JSON)
            $table->json('excluded_dates')
                ->nullable()
                ->comment('الأيام المستثناة من الحساب (جمعة، سبت، عطلات) - JSON array');

            // أمر الغياب الإداري
            $table->string('absence_order_number', 100)->comment('رقم أمر الغياب');
            $table->date('absence_order_date')->comment('تاريخ أمر الغياب');

            // حالة الغياب
            $table->enum('status', ['active', 'completed', 'cancelled'])
                ->default('active')
                ->comment('حالة الغياب: active=نشط, completed=منتهي, cancelled=ملغي');

            // أمر الإلغاء (إذا تم الإلغاء)
            $table->string('cancellation_order_number', 100)
                ->nullable()
                ->comment('رقم أمر الإلغاء');
            $table->date('cancellation_order_date')
                ->nullable()
                ->comment('تاريخ أمر الإلغاء');
            $table->text('cancellation_reason')
                ->nullable()
                ->comment('سبب الإلغاء');

            // حساب التأثير
            $table->integer('total_days')
                ->default(0)
                ->comment('عدد أيام الغياب الفعلية (بعد استثناء الأيام)');
            $table->float('excluded_months', 8, 2)
                ->default(0)
                ->comment('الأشهر المستثناة (المحسوبة من الأيام / 30)');

            // ملاحظات
            $table->text('notes')->nullable()->comment('ملاحظات');

            $table->timestamps();

            // Indexes للأداء
            $table->index(['employee_id', 'status'], 'idx_employee_status');
            $table->index(['start_date', 'end_date'], 'idx_dates');
            $table->index('status', 'idx_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_absences');
    }
};
