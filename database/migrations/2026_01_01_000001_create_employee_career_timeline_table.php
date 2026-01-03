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
        Schema::create('employee_career_timeline', function (Blueprint $table) {
            $table->id();

            // معلومات الموظف
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->onDelete('cascade');

            // ترتيب المراحل
            $table->unsignedInteger('sequence_number')
                ->comment('رقم تسلسلي للمرحلة');

            // نوع الحدث
            $table->enum('event_type', [
                'appointment',       // تعيين
                'allowance',         // علاوة
                'promotion',         // ترفيع
                'academic_placement' // توظيف أكاديمي
            ])->comment('نوع الحدث');

            // الدرجة والمرحلة (قبل وبعد)
            $table->unsignedBigInteger('from_job_grade')->nullable();
            $table->unsignedBigInteger('to_job_grade');
            $table->unsignedBigInteger('from_career_stage')->nullable();
            $table->unsignedBigInteger('to_career_stage');
            $table->unsignedBigInteger('from_job_title')->nullable();
            $table->unsignedBigInteger('to_job_title')->nullable();

            // الراتب (قبل وبعد)
            $table->decimal('old_salary', 15, 2)->nullable();
            $table->decimal('new_salary', 15, 2);

            // معلومات الأمر الإداري
            $table->foreignId('administrative_order_id')
                ->nullable()
                ->constrained('administrative_orders')
                ->onDelete('set null');
            $table->string('order_number', 100)->nullable();
            $table->date('order_date')->nullable();

            // التواريخ المهمة
            $table->date('start_date')->comment('تاريخ بداية هذه المرحلة');
            $table->date('end_date')->nullable()->comment('تاريخ نهاية المرحلة (= بداية التالية)');
            $table->date('original_eligibility_date')->nullable()->comment('تاريخ الاستحقاق الأصلي');
            $table->date('adjusted_eligibility_date')->nullable()->comment('تاريخ الاستحقاق المعدل (بعد كتب الشكر/العقوبات)');

            // كتب الشكر المستخدمة
            $table->unsignedInteger('appreciation_letters_count')
                ->default(0)
                ->comment('عدد كتب الشكر المستخدمة');
            $table->unsignedInteger('appreciation_months_credited')
                ->default(0)
                ->comment('مجموع أشهر القدم من كتب الشكر');
            $table->json('appreciation_letters_details')
                ->nullable()
                ->comment('تفاصيل كتب الشكر [letter_id, letter_number, months, type]');

            // تفاصيل الإجازات/العقوبات/الغيابات خلال هذه المرحلة
            $table->json('leaves_during_stage')
                ->nullable()
                ->comment('الإجازات خلال هذه المرحلة');
            $table->json('penalties_during_stage')
                ->nullable()
                ->comment('العقوبات خلال هذه المرحلة');
            $table->json('absences_during_stage')
                ->nullable()
                ->comment('الغيابات خلال هذه المرحلة');

            // معلومات الحساب
            $table->unsignedInteger('penalty_delay_months')
                ->default(0)
                ->comment('مجموع أشهر التأخير من العقوبات');
            $table->unsignedInteger('leave_delay_months')
                ->default(0)
                ->comment('مجموع أشهر التأخير من الإجازات');
            $table->unsignedInteger('absence_delay_days')
                ->default(0)
                ->comment('مجموع أيام الغياب');

            // حقول التتبع والتدقيق
            $table->json('calculation_snapshot')
                ->nullable()
                ->comment('لقطة من الحسابات للتدقيق');
            $table->boolean('is_current_stage')
                ->default(false)
                ->comment('هل هذه المرحلة الحالية؟');
            $table->boolean('is_corrected')
                ->default(false)
                ->comment('هل تم تصحيح هذه المرحلة؟');
            $table->text('correction_notes')->nullable();

            $table->timestamps();

            // Indexes للأداء
            $table->index(['employee_id', 'sequence_number'], 'ect_employee_sequence_idx');
            $table->index(['employee_id', 'event_type'], 'ect_employee_event_idx');
            $table->index(['employee_id', 'is_current_stage'], 'ect_employee_current_idx');
            $table->index('start_date', 'ect_start_date_idx');
            $table->index('end_date', 'ect_end_date_idx');

            // Foreign Keys
            $table->foreign('from_job_grade')
                ->references('id')->on('job_grade')
                ->onDelete('set null');
            $table->foreign('to_job_grade')
                ->references('id')->on('job_grade')
                ->onDelete('restrict');
            $table->foreign('from_career_stage')
                ->references('id')->on('career_stage')
                ->onDelete('set null');
            $table->foreign('to_career_stage')
                ->references('id')->on('career_stage')
                ->onDelete('restrict');
            $table->foreign('from_job_title')
                ->references('id')->on('job_title')
                ->onDelete('set null');
            $table->foreign('to_job_title')
                ->references('id')->on('job_title')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_career_timeline');
    }
};
