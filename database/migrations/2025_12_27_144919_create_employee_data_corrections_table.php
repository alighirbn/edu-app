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
        Schema::create('employee_data_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('field_name');           // اسم الحقل المعدل
            $table->text('old_value')->nullable();  // القيمة القديمة
            $table->text('new_value')->nullable();  // القيمة الجديدة
            $table->text('notes')->nullable();      // ملاحظات
            $table->timestamps();

            $table->index(['employee_id', 'created_at']);
            $table->index('user_id');
            $table->index('field_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_data_corrections');
    }
};
