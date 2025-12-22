<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // حذف academic_placement_order_id مع foreign key
        Schema::table('employee_acceleration_imports', function (Blueprint $table) {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('emp_accel_import_order_fk');
            }
            $table->dropColumn('academic_placement_order_id');
        });

        // تبسيط حقل الحالة من (pending, processed, cancelled) إلى (pending, processed)
        DB::statement("ALTER TABLE employee_acceleration_imports
                      MODIFY COLUMN status ENUM('pending', 'processed') DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_acceleration_imports', function (Blueprint $table) {
            // إعادة الحقل
            $table->unsignedBigInteger('academic_placement_order_id')->nullable();

            $table->foreign('academic_placement_order_id', 'emp_accel_import_order_fk')
                ->references('id')->on('academic_placement_orders')->onDelete('set null');
        });

        // إعادة حقل الحالة الأصلي
        DB::statement("ALTER TABLE employee_acceleration_imports
                      MODIFY COLUMN status ENUM('pending', 'processed', 'cancelled') DEFAULT 'pending'");
    }
};
