<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appreciation_letter_employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appreciation_letter_id')->constrained('appreciation_letters')->onDelete('cascade');
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['appreciation_letter_id', 'employee_id'], 'letter_employee_unique');
            $table->index('employee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appreciation_letter_employees');
    }
};
