<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * أمر التصويب يذكر:
 * - الأمر الأصلي لكل استحقاق مصوَّب أو زاحف (العدد والتاريخ): من السجل إذا موجود، أو يدوي (قبل الاستيراد).
 * - كتاب الشكر المستبدَل: الكتاب الاعتيادي اللي انحسب سابقاً وانشال بدال كتاب رئيس الوزراء.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('correction_orders', function (Blueprint $table) {
            $table->string('replaced_letter_number', 100)->nullable()->after('appreciation_letter_id')
                ->comment('كتاب الشكر المستبدَل (انحسب سابقاً وانشال بدال الكتاب الجديد)');
            $table->date('replaced_letter_date')->nullable()->after('replaced_letter_number');
        });

        Schema::table('correction_order_lines', function (Blueprint $table) {
            $table->string('original_order_number', 100)->nullable()->after('promotion_history_id')
                ->comment('الأمر الإداري اللي منح الاستحقاق');
            $table->date('original_order_date')->nullable()->after('original_order_number');
        });
    }

    public function down(): void
    {
        Schema::table('correction_order_lines', function (Blueprint $table) {
            $table->dropColumn(['original_order_number', 'original_order_date']);
        });

        Schema::table('correction_orders', function (Blueprint $table) {
            $table->dropColumn(['replaced_letter_number', 'replaced_letter_date']);
        });
    }
};
