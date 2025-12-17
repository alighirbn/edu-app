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
        Schema::create('academic_placement_orders', function (Blueprint $table) {
            $table->id();
            $table->enum('placement_type', ['all', 'higher_only'])->default('all')->comment('نوع الاحتساب: الكل أو الشهادات العليا فقط');
            $table->enum('status', [
                'draft',              // مسودة
                'pending_protocol',   // في انتظار المحضر
                'protocol',           // تم إنشاء المحضر
                'pending_decision',   // في انتظار القرار
                'decision',           // تم إصدار القرار
                'pending_order',      // في انتظار الأمر الإداري
                'issued',             // صادر
                'executed'            // منفذ
            ])->default('draft');

            // معلومات المحضر
            $table->string('protocol_number')->nullable();
            $table->date('protocol_date')->nullable();
            $table->unsignedBigInteger('protocol_by')->nullable();

            // معلومات القرار
            $table->string('decision_number')->nullable();
            $table->date('decision_date')->nullable();
            $table->unsignedBigInteger('decision_by')->nullable();

            // معلومات الأمر الإداري
            $table->string('administrative_order_number')->nullable()->unique();
            $table->date('administrative_order_date')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();

            // معلومات التنفيذ
            $table->date('execution_date')->nullable();
            $table->unsignedBigInteger('executed_by')->nullable();

            // معلومات عامة
            $table->integer('employee_count')->default(0);
            $table->date('created_date');
            $table->unsignedBigInteger('created_by');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('status');
            $table->index('placement_type');
            $table->index('created_date');
            $table->index('execution_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_placement_orders');
    }
};
