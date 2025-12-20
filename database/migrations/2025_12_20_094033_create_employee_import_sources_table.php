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
        Schema::create('employee_import_sources', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id')->comment('معرف الموظف');
            $table->unsignedBigInteger('import_log_id')->comment('معرف سجل الاستيراد');
            $table->string('source_file')->comment('اسم الملف المصدر');
            $table->integer('row_number')->comment('رقم الصف في الملف');
            $table->boolean('is_latest')->default(true)->comment('هل هو آخر تحديث؟');
            $table->timestamp('imported_at')->comment('وقت الاستيراد');
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('import_log_id')->references('id')->on('employee_import_logs')->onDelete('cascade');

            $table->index('employee_id');
            $table->index('import_log_id');
            $table->index('is_latest');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_import_sources');
    }
};
