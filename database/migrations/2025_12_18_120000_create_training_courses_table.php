<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * جدول الدورات التدريبية
     * يحفظ معلومات الدورات التدريبية المطلوبة لآلية التسريع
     */
    public function up(): void
    {
        Schema::create('training_courses', function (Blueprint $table) {
            $table->id();

            // بيانات الدورة
            $table->string('course_name')->comment('اسم الدورة');
            $table->string('course_code')->unique()->comment('رمز الدورة');
            $table->text('description')->nullable()->comment('وصف الدورة');

            // معلومات الدورة
            $table->integer('duration_hours')->nullable()->comment('مدة الدورة بالساعات');
            $table->string('provider')->nullable()->comment('الجهة المانحة للدورة');

            // تواريخ الدورة
            $table->date('start_date')->nullable()->comment('تاريخ البدء');
            $table->date('end_date')->nullable()->comment('تاريخ الانتهاء');

            // حالة الدورة
            $table->enum('status', ['active', 'inactive', 'completed'])->default('active')
                ->comment('active: نشطة، inactive: غير نشطة، completed: منتهية');

            $table->timestamps();

            // Indexes
            $table->index('status', 'tc_status_idx');
            $table->index('start_date', 'tc_start_date_idx');
        });

        // إضافة Foreign Key للجدول الموجود
        Schema::table('academic_placement_accelerations', function (Blueprint $table) {
            $table->foreign('training_course_id', 'ap_accel_training_fk')
                ->references('id')
                ->on('training_courses')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        // حذف Foreign Key أولاً
        Schema::table('academic_placement_accelerations', function (Blueprint $table) {
            $table->dropForeign('ap_accel_training_fk');
        });

        Schema::dropIfExists('training_courses');
    }
};
