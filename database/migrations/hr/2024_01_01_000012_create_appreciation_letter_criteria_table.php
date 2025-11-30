<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appreciation_letter_criteria', function (Blueprint $table) {
            $table->id();

            $table->foreignId('appreciation_letter_id')
                ->constrained('appreciation_letters')
                ->onDelete('cascade');

            $table->enum('criterion_type', [
                'all',
                'job_title',
                'facility',
                'employment_type',
                'job_grade',
                'gender',
                'contract_type',
            ]);

            $table->string('criterion_value')->nullable();
            $table->timestamps();

            // اسم مختصر للـ index حتى ما يتجاوز 64 حرف
            $table->index(
                ['appreciation_letter_id', 'criterion_type'],
                'letter_criteria_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appreciation_letter_criteria');
    }
};
