<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_update_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('old_academic_achievement_id')->nullable()->constrained('academic_achievements');
            $table->foreignId('new_academic_achievement_id')->constrained('academic_achievements');
            $table->date('update_date');
            $table->boolean('required_placement')->default(false);
            $table->boolean('placement_executed')->default(false);
            $table->date('placement_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['employee_id', 'update_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_update_history');
    }
};
