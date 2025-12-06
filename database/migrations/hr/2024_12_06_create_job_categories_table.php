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
        // جدول الفئات الوظيفية
        Schema::create('job_categories', function (Blueprint $table) {
            $table->id();
            $table->string('category_name')->unique(); // اسم الفئة (مثل: قانوني، تدريسي)
            $table->string('category_name_en')->nullable(); // الاسم بالإنجليزية
            $table->text('description')->nullable(); // وصف الفئة
            $table->integer('sort_order')->default(0); // ترتيب العرض
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // تعديل جدول job_title لإضافة رابط للفئة
        Schema::table('job_title', function (Blueprint $table) {
            $table->foreignId('job_category_id')->nullable()->after('id')->constrained('job_categories')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_title', function (Blueprint $table) {
            $table->dropForeign(['job_category_id']);
            $table->dropColumn('job_category_id');
        });

        Schema::dropIfExists('job_categories');
    }
};
