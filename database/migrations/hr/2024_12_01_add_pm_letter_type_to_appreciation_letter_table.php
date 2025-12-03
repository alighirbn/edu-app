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
            // نوع كتاب الشكر: 'regular' (اعتيادي) أو 'prime_minister' (رئيس وزراء)
            $table->enum('letter_category', ['regular', 'prime_minister'])
                ->default('regular')
                ->after('type')
                ->comment('نوع كتاب الشكر: اعتيادي (1 شهر) أو من رئيس الوزراء (6 أشهر)');
        });

        // إضافة جدول لتتبع استخدام كتب الشكر من رئيس الوزراء لمنع التكرار
        Schema::create('pm_appreciation_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('appreciation_letter_id')->constrained('appreciation_letters')->onDelete('cascade');
            $table->integer('year')->comment('السنة المستخدم فيها');
            $table->enum('used_for', ['allowance', 'promotion'])->comment('استخدم للعلاوة أو الترفيع');
            $table->foreignId('administrative_order_id')->nullable()->constrained('administrative_orders')->onDelete('set null');
            $table->date('used_date')->comment('تاريخ الاستخدام');
            $table->timestamps();

            // فهرس فريد: لا يمكن استخدام نفس كتاب رئيس الوزراء لنفس الموظف في نفس السنة لنفس الغرض
            $table->unique(['employee_id', 'appreciation_letter_id', 'year', 'used_for'], 'unique_pm_usage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pm_appreciation_usage');

        Schema::table('appreciation_letters', function (Blueprint $table) {
            $table->dropColumn('letter_category');
        });
    }
};
