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
        Schema::table('appreciation_letters', function (Blueprint $table) {
            // إضافة حقل الحالة (draft, issued) - تم حذف pending للتبسيط
            $table->enum('status', ['draft', 'issued'])->default('draft')->after('type');

            // جعل رقم وتاريخ الكتاب nullable لأنهما يُضافان عند الإصدار
            $table->string('letter_number')->nullable()->change();
            $table->date('letter_date')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appreciation_letters', function (Blueprint $table) {
            $table->dropColumn('status');

            // إرجاع الحقول لحالتها الأصلية
            $table->string('letter_number')->nullable(false)->change();
            $table->date('letter_date')->nullable(false)->change();
        });
    }
};
