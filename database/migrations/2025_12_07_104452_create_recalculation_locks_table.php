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
        Schema::create('recalculation_locks', function (Blueprint $table) {
            $table->id();
            $table->string('lock_key')->unique()->comment('مفتاح العملية (collective_letter_123, manual, etc)');
            $table->string('lock_type')->default('recalculation')->comment('نوع العملية');
            $table->enum('status', ['processing', 'completed', 'failed'])->default('processing')->comment('حالة العملية');
            $table->integer('total_jobs')->default(0)->comment('إجمالي عدد Jobs');
            $table->integer('completed_jobs')->default(0)->comment('عدد Jobs المنتهية');
            $table->integer('failed_jobs')->default(0)->comment('عدد Jobs الفاشلة');
            $table->integer('total_employees')->default(0)->comment('إجمالي عدد الموظفين');
            $table->text('description')->nullable()->comment('وصف العملية');
            $table->timestamp('started_at')->useCurrent()->comment('وقت البدء');
            $table->timestamp('completed_at')->nullable()->comment('وقت الانتهاء');
            $table->timestamps();

            $table->index('status');
            $table->index(['status', 'started_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recalculation_locks');
    }
};
