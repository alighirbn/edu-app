<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('job_categories', function (Blueprint $table) {
            $table->id();

            // معلومات الفئة الأساسية
            $table->string('category_name', 100)->unique()->comment('اسم الفئة الوظيفية بالعربية');
            $table->string('category_name_en', 100)->nullable()->comment('اسم الفئة بالإنجليزية');
            $table->text('description')->nullable()->comment('وصف الفئة الوظيفية');

            // إعدادات العرض والترتيب
            $table->integer('sort_order')->default(0)->comment('ترتيب العرض');
            $table->boolean('is_active')->default(true)->comment('حالة الفئة');

            $table->timestamps();

            // Indexes لتحسين الأداء
            $table->index('category_name');
            $table->index('is_active');
            $table->index('sort_order');
        });

        // إضافة تعليق على الجدول
        DB::statement("ALTER TABLE job_categories COMMENT 'جدول الفئات الوظيفية - يحتوي على التصنيفات الرئيسية للوظائف'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_categories');
    }
};
