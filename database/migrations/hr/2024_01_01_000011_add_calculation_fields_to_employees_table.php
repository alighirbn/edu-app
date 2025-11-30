<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->date('next_allowance_date')->nullable()->after('career_stage_date');
            $table->date('next_promotion_date')->nullable()->after('next_allowance_date');
            $table->integer('total_appreciation_months')->default(0)->after('next_promotion_date');
            $table->integer('total_penalty_months')->default(0)->after('total_appreciation_months');
            $table->timestamp('last_recalculation_date')->nullable()->after('total_penalty_months');
            
            $table->index('next_allowance_date');
            $table->index('next_promotion_date');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'next_allowance_date',
                'next_promotion_date',
                'total_appreciation_months',
                'total_penalty_months',
                'last_recalculation_date'
            ]);
        });
    }
};
