<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_rules', function (Blueprint $table) {
            $table->id();
            $table->integer('from_job_grade');
            $table->integer('to_job_grade');
            $table->integer('required_years');
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->unique('from_job_grade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_rules');
    }
};
