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
        Schema::create('employee_import_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_id')->unique()->comment('معرف فريد لعملية الاستيراد');
            $table->string('file_name')->comment('اسم الملف');
            $table->string('file_path')->nullable()->comment('مسار الملف');
            $table->enum('strategy', ['create-only', 'update-existing', 'create-or-update', 'merge-smart'])
                  ->default('create-or-update')
                  ->comment('استراتيجية الدمج');
            $table->integer('total_rows')->default(0)->comment('إجمالي الصفوف');
            $table->integer('new_employees')->default(0)->comment('موظفين جدد');
            $table->integer('updated_employees')->default(0)->comment('موظفين محدثين');
            $table->integer('skipped_rows')->default(0)->comment('صفوف متخطاة');
            $table->integer('failed_rows')->default(0)->comment('صفوف فاشلة');
            $table->json('errors')->nullable()->comment('تفاصيل الأخطاء');
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])
                  ->default('pending')
                  ->comment('حالة العملية');
            $table->timestamp('started_at')->nullable()->comment('وقت البدء');
            $table->timestamp('completed_at')->nullable()->comment('وقت الانتهاء');
            $table->unsignedBigInteger('user_id')->nullable()->comment('المستخدم الذي نفذ الاستيراد');
            $table->text('notes')->nullable()->comment('ملاحظات');
            $table->timestamps();

            $table->index('batch_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_import_logs');
    }
};
