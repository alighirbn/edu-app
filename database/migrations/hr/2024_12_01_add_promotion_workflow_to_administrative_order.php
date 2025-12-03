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
        Schema::table('administrative_orders', function (Blueprint $table) {
            // إضافة حقول مراحل الترفيع (محضر → قرار → أمر)

            // مرحلة المحضر
            $table->string('protocol_number', 100)->nullable()->after('order_type')->comment('رقم المحضر');
            $table->date('protocol_date')->nullable()->after('protocol_number')->comment('تاريخ المحضر');
            $table->foreignId('protocol_created_by')->nullable()->after('protocol_date')
                ->constrained('users')->onDelete('set null')->comment('من أنشأ المحضر');

            // مرحلة القرار
            $table->string('decision_number', 100)->nullable()->after('protocol_created_by')->comment('رقم القرار');
            $table->date('decision_date')->nullable()->after('decision_number')->comment('تاريخ القرار');
            $table->foreignId('decision_issued_by')->nullable()->after('decision_date')
                ->constrained('users')->onDelete('set null')->comment('من أصدر القرار');

            // تحديث حقل الحالة لدعم المراحل الجديدة
            // الحالات: draft, pending (للعلاوات), pending_protocol, protocol, pending_decision, decision, pending_order, issued, executed
            $table->dropColumn('status');
        });

        Schema::table('administrative_orders', function (Blueprint $table) {
            $table->enum('status', [
                'draft',                // مسودة
                'pending',              // ✅ للعلاوات: في انتظار الصادرة (المسار المبسط)
                'pending_protocol',     // للترفيعات: في انتظار إنشاء المحضر
                'protocol',             // للترفيعات: تم إنشاء المحضر
                'pending_decision',     // للترفيعات: في انتظار القرار
                'decision',             // للترفيعات: تم إصدار القرار
                'pending_order',        // للترفيعات: في انتظار الأمر الإداري
                'issued',               // تم إصدار الأمر الإداري
                'executed'              // تم التنفيذ
            ])->default('draft')->after('order_type')->comment('حالة الأمر');
        });

        // إعادة تسمية الحقول القديمة لتوضيح أنها للأمر الإداري
        Schema::table('administrative_orders', function (Blueprint $table) {
            $table->renameColumn('order_number', 'administrative_order_number');
            $table->renameColumn('order_date', 'administrative_order_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('administrative_orders', function (Blueprint $table) {
            $table->renameColumn('administrative_order_number', 'order_number');
            $table->renameColumn('administrative_order_date', 'order_date');
        });

        Schema::table('administrative_orders', function (Blueprint $table) {
            $table->dropColumn([
                'protocol_number',
                'protocol_date',
                'protocol_created_by',
                'decision_number',
                'decision_date',
                'decision_issued_by',
            ]);

            $table->dropColumn('status');
        });

        Schema::table('administrative_orders', function (Blueprint $table) {
            $table->enum('status', ['draft', 'pending', 'issued', 'executed'])
                ->default('draft')
                ->after('order_type');
        });
    }
};
