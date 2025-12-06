<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * هذا الجدول يحدد العنوان الوظيفي التالي لكل موظف عند الترفيع
     * مثال: معاون قانوني (درجة 7) → قانوني (درجة 6)
     */
    public function up(): void
    {
        Schema::create('job_title_rules', function (Blueprint $table) {
            $table->id();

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

            // تصنيف الوظيفة (للتسهيل في البحث والفلترة)
            $table->string('job_category', 50)
                ->nullable()
                ->comment('تصنيف الوظيفة: قانوني، تدريسي، إداري، فني، إلخ');

            // ملاحظات إضافية
            $table->text('notes')->nullable();

            // حالة القاعدة
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Index مركب للبحث السريع
            $table->unique(['job_title_id', 'job_grade_id'], 'unique_title_grade');
            $table->index('job_category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_title_rules');
    }
};
