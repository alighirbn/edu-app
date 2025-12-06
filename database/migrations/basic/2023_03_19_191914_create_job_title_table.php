<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_title', function (Blueprint $table) {
            $table->id();

            // البيانات الأساسية
            $table->string('job_title', 40);

            // ✅ ربط بالفئة الوظيفية
            $table->foreignId('job_category_id')
                ->constrained('job_categories')
                ->cascadeOnDelete();

            // الربط التسلسلي للمسار
            $table->foreignId('next_job_title_id')
                ->nullable()
                ->constrained('job_title')
                ->nullOnDelete();

            // الدرجة الوظيفية
            $table->foreignId('job_grade_id')
                ->constrained('job_grade')
                ->cascadeOnDelete();

            $table->timestamps();

            // ✅ تحسين الأداء
            $table->index(['job_category_id', 'job_grade_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_title');
    }
};
