<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_penalties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('penalty_type_id')->constrained('penalty_types')->onDelete('restrict');
            $table->date('penalty_date');
            $table->string('penalty_order_number', 100)->nullable();
            $table->integer('delay_months');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_cancelled')->default(false);
            $table->string('cancellation_order_number', 100)->nullable();
            $table->date('cancellation_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['employee_id', 'is_cancelled']);
            $table->index('penalty_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_penalties');
    }
};
