<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * أوامر التصويب: تصويب تاريخ استحقاق علاوة/ترفيع منفّذ لموظف، وتزحيف اللي بعده.
 * سطر لكل استحقاق منفّذ تغيّر تاريخه، والتواريخ القادمة قبل/بعد بالأمر نفسه.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correction_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('order_number', 100)->nullable()->comment('عدد أمر التصويب (فارغ = غير صادر بعد)');
            $table->date('order_date')->nullable();
            $table->string('reason_type', 50)->comment('CorrectionOrder::REASONS');
            $table->text('reason_text')->nullable()->comment('المستند: كتاب، إجازة، ...');
            $table->foreignId('appreciation_letter_id')->nullable()->constrained('appreciation_letters')->nullOnDelete();

            // حالة الموظف قبل التصويب وبعده (بعد إعادة الحساب)
            $table->date('career_stage_date_before')->nullable();
            $table->date('career_stage_date_after')->nullable();
            $table->date('job_grade_date_before')->nullable();
            $table->date('job_grade_date_after')->nullable();
            $table->date('next_allowance_date_before')->nullable();
            $table->date('next_allowance_date_after')->nullable();
            $table->date('next_promotion_date_before')->nullable();
            $table->date('next_promotion_date_after')->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'created_at']);
        });

        Schema::create('correction_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('correction_order_id')->constrained('correction_orders')->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('event_type', 20)->comment('allowance / promotion');
            $table->boolean('is_anchor')->default(false)->comment('الاستحقاق المصوَّب نفسه، والباقي زحف');
            $table->boolean('is_pre_import')->default(false)->comment('بداية المرحلة وقت الاستيراد، بدون سجل بالنظام');
            $table->unsignedBigInteger('allowance_history_id')->nullable();
            $table->unsignedBigInteger('promotion_history_id')->nullable();
            $table->unsignedTinyInteger('from_job_grade')->nullable();
            $table->unsignedTinyInteger('from_career_stage')->nullable();
            $table->unsignedTinyInteger('to_job_grade')->nullable();
            $table->unsignedTinyInteger('to_career_stage')->nullable();
            $table->date('old_date');
            $table->date('new_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correction_order_lines');
        Schema::dropIfExists('correction_orders');
    }
};
