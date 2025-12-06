<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * هذا الجدول يحدد العنوان الوظيفي التالي لكل موظف عند الترفيع
     * مع الربط بجدول الفئات الوظيفية
     * 
     * مثال: معاون قانوني (درجة 7) → قانوني (درجة 6) [فئة: قانوني]
     */
    public function up(): void
    {
        Schema::create('job_title_rules', function (Blueprint $table) {
            $table->id();

            // ✅ ربط بالفئة الوظيفية
            $table->foreignId('job_category_id')
                ->nullable()
                ->constrained('job_categories')
                ->onDelete('cascade')
                ->comment('الفئة الوظيفية المرتبطة');

            // العنوان الوظيفي الحالي
            $table->foreignId('job_title_id')
                ->constrained('job_title')
                ->onDelete('cascade')
                ->comment('العنوان الوظيفي الحالي');

            // الدرجة الوظيفية المرتبطة بهذا العنوان
            $table->unsignedTinyInteger('job_grade_id')
                ->comment('الدرجة الوظيفية (1-10)');

            // العنوان الوظيفي التالي عند الترفيع
            $table->foreignId('next_job_title_id')
                ->nullable()
                ->constrained('job_title')
                ->onDelete('set null')
                ->comment('العنوان الوظيفي التالي عند الترفيع');

            // ✅ تصنيف الوظيفة (نص للتوافق مع البيانات القديمة)
            // سيتم استخدام job_category_id بشكل أساسي
            $table->string('job_category', 50)
                ->nullable()
                ->comment('تصنيف الوظيفة: قانوني، تدريسي، إداري (للتوافق مع البيانات القديمة)');

            // ملاحظات إضافية
            $table->text('notes')->nullable()->comment('ملاحظات على القاعدة');

            // حالة القاعدة
            $table->boolean('is_active')
                ->default(true)
                ->comment('حالة القاعدة: نشط/غير نشط');

            $table->timestamps();

            // ✅ Indexes للأداء
            // Index مركب للبحث السريع (يجب أن يكون فريد لكل عنوان+درجة)
            $table->unique(['job_title_id', 'job_grade_id'], 'unique_title_grade');

            // Index للبحث حسب الفئة
            $table->index('job_category_id', 'idx_job_category_id');
            $table->index('job_category', 'idx_job_category_text');

            // Index للحالة
            $table->index('is_active', 'idx_is_active');

            // Index مركب للبحث حسب الفئة والحالة
            $table->index(['job_category_id', 'is_active'], 'idx_category_active');
        });

        // ✅ إضافة تعليق على الجدول
        DB::statement("
            ALTER TABLE job_title_rules 
            COMMENT 'جدول قواعد الترفيع الوظيفي - يحدد المسار الوظيفي لكل عنوان ودرجة'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_title_rules');
    }
};
