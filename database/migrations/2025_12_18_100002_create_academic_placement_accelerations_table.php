<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * جدول التسريع الخاص باحتساب الشهادات الأولية وفق قرار (103)
     *
     * هذا الجدول يحفظ سجل الترقيات التي تتم بآلية التسريع
     * حيث يتم ترقية الموظف كل سنتين إلى الدرجة التالية / المرحلة الأولى
     * إلى حين وصوله إلى الدرجة والمرحلة التي كان يشغلها قبل احتساب الشهادة
     */
    public function up(): void
    {
        Schema::create('academic_placement_accelerations', function (Blueprint $table) {
            $table->id();

            // بيانات الموظف والأمر
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('academic_placement_order_detail_id');
            $table->unsignedBigInteger('academic_placement_order_id');

            // بيانات الترقية بالتسريع
            $table->unsignedInteger('acceleration_step')->comment('رقم الخطوة في التسريع (1، 2، 3، ...)');

            $table->unsignedBigInteger('from_job_grade')->comment('من الدرجة');
            $table->unsignedBigInteger('to_job_grade')->comment('إلى الدرجة');

            $table->unsignedBigInteger('from_career_stage')->comment('من المرحلة');
            $table->unsignedBigInteger('to_career_stage')->comment('إلى المرحلة (دائماً المرحلة الأولى)');

            $table->decimal('from_salary', 15, 2)->comment('الراتب القديم');
            $table->decimal('to_salary', 15, 2)->comment('الراتب الجديد');

            // تواريخ الاستحقاق والتنفيذ
            $table->date('eligibility_date')->comment('تاريخ استحقاق هذه الترقية');
            $table->date('execution_date')->nullable()->comment('تاريخ التنفيذ الفعلي');

            // متطلبات التسريع
            $table->boolean('training_course_completed')->default(false)
                ->comment('هل تم الاشتراك في دورة تدريبية');

            $table->unsignedBigInteger('training_course_id')->nullable()
                ->comment('معرّف الدورة التدريبية إن وجدت');

            // حالة الترقية
            $table->enum('status', ['pending', 'eligible', 'executed', 'cancelled'])
                ->default('pending')
                ->comment('pending: بانتظار التاريخ، eligible: مستحق، executed: منفذ، cancelled: ملغى');

            // بيانات التنفيذ
            $table->unsignedBigInteger('executed_by')->nullable()->comment('منفذ الترقية');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('employee_id', 'ap_accel_emp_id_idx');
            $table->index('academic_placement_order_detail_id', 'ap_accel_detail_id_idx');
            $table->index('eligibility_date', 'ap_accel_elig_date_idx');
            $table->index('status', 'ap_accel_status_idx');

            // Foreign Keys
            $table->foreign('employee_id', 'ap_accel_emp_fk')
                ->references('id')
                ->on('employees')
                ->onDelete('cascade');

            $table->foreign('academic_placement_order_detail_id', 'ap_accel_detail_fk')
                ->references('id')
                ->on('academic_placement_order_details')
                ->onDelete('cascade');

            $table->foreign('academic_placement_order_id', 'ap_accel_order_fk')
                ->references('id')
                ->on('academic_placement_orders')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_placement_accelerations');
    }
};
