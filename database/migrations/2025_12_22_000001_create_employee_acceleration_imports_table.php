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
        Schema::create('employee_acceleration_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->string('decision_number', 20)->default('103'); // رقم القرار (103)
            $table->date('graduation_date')->nullable(); // تاريخ التخرج
            $table->date('acceleration_date')->nullable(); // تاريخ التسريع
            $table->string('training_order_number', 50)->nullable(); // رقم أمر الدورة التدريبية
            $table->date('training_date')->nullable(); // تاريخ الدورة التدريبية
            $table->text('notes')->nullable(); // الملاحظات الأصلية
            $table->enum('status', ['pending', 'processed', 'cancelled'])->default('pending'); // حالة السجل
            $table->timestamp('processed_at')->nullable(); // تاريخ المعالجة
            $table->foreignId('processed_by')->nullable()->constrained('users')->onDelete('set null'); // المعالج
            $table->unsignedBigInteger('academic_placement_order_id')->nullable(); // أمر الاحتساب الناتج
            $table->foreign('academic_placement_order_id', 'emp_accel_import_order_fk')
                ->references('id')->on('academic_placement_orders')->onDelete('set null');
            $table->timestamps();

            // فهارس للبحث السريع
            $table->index(['employee_id', 'status']);
            $table->index('decision_number');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_acceleration_imports');
    }
};
