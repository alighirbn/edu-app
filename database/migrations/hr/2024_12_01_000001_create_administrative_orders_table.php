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
        Schema::create('administrative_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_type'); // 'allowance' or 'promotion'
            $table->string('order_number')->nullable(); // رقم الأمر (يُملأ بعد الصادرة)
            $table->date('order_date')->nullable(); // تاريخ الأمر (يُملأ بعد الصادرة)
            $table->string('status')->default('draft'); // draft, pending, issued, executed
            $table->date('created_date'); // تاريخ إنشاء القائمة
            $table->date('execution_date')->nullable(); // تاريخ التنفيذ الفعلي
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('issued_by')->nullable()->constrained('users');
            $table->foreignId('executed_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index('order_type');
            $table->index('status');
            $table->index('order_number');
        });

        // جدول تفاصيل الموظفين في الأمر الإداري
        Schema::create('administrative_order_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('administrative_order_id')->constrained()->onDelete('cascade');
            $table->foreignId('employee_id')->constrained();

            // للعلاوات
            $table->integer('from_career_stage')->nullable();
            $table->integer('to_career_stage')->nullable();

            // للترفيعات
            $table->integer('from_job_grade')->nullable();
            $table->integer('to_job_grade')->nullable();

            $table->decimal('old_salary', 10, 2)->nullable();
            $table->decimal('new_salary', 10, 2)->nullable();

            // تواريخ الاستحقاق
            $table->date('eligibility_date')->nullable();

            // التفاصيل الحسابية
            $table->json('calculation_details')->nullable();

            $table->string('status')->default('pending'); // pending, executed, cancelled
            $table->text('notes')->nullable();

            $table->timestamps();

            // ✅ الفهرس القصير
            $table->index(['administrative_order_id', 'employee_id'], 'ao_emp_idx');
        });


        // جدول ربط كتب الشكر بالأوامر (لتجنب إعادة الاستخدام)
        Schema::create('appreciation_letter_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appreciation_letter_id')->constrained();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('administrative_order_id')->nullable()->constrained();
            $table->string('used_for'); // 'allowance' or 'promotion'
            $table->date('used_date');
            $table->integer('year'); // السنة التي استُخدم فيها
            $table->integer('months_credited')->default(1); // عدد الأشهر المحتسبة
            $table->timestamps();

            $table->unique(['appreciation_letter_id', 'employee_id', 'used_for', 'year'], 'unique_letter_usage');
            $table->index(['employee_id', 'used_for']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appreciation_letter_usage');
        Schema::dropIfExists('administrative_order_details');
        Schema::dropIfExists('administrative_orders');
    }
};
