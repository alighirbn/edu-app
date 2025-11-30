<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * جدول قواعد الدرجات الوظيفية
     * يحدد عدد العلاوات والسنوات المطلوبة لكل درجة
     */
    public function up(): void
    {
        Schema::create('job_grade_rules', function (Blueprint $table) {
            $table->id();
            
            // الدرجة الوظيفية (1-10)
            $table->integer('job_grade');
            
            // عدد السنوات المطلوبة للخدمة في هذه الدرجة قبل الترفيع
            $table->integer('required_service_years');
            
            // عدد العلاوات المسموحة داخل هذه الدرجة
            $table->integer('max_allowances');
            
            // مقدار العلاوة (بالألف دينار)
            $table->integer('allowance_amount');
            
            // هل يمكن الترفيع من هذه الدرجة؟
            $table->boolean('can_promote')->default(true);
            
            // ملاحظات
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            // فهرس فريد على الدرجة
            $table->unique('job_grade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_grade_rules');
    }
};
