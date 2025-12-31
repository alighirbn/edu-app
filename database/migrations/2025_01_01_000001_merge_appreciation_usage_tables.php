<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * دمج جدولي استخدام كتب الشكر في جدول واحد
     * وإضافة حقول الدرجة والمرحلة عند الاستخدام
     */
    public function up(): void
    {
        // 1. إضافة الحقول الجديدة لجدول appreciation_letter_usage
        Schema::table('appreciation_letter_usage', function (Blueprint $table) {
            // حقول الدرجة والمرحلة عند الاستخدام
            $table->unsignedBigInteger('used_at_grade')->nullable()
                ->after('year')
                ->comment('الدرجة الوظيفية عند استخدام كتاب الشكر');

            $table->unsignedInteger('used_at_stage')->nullable()
                ->after('used_at_grade')
                ->comment('المرحلة الوظيفية عند استخدام كتاب الشكر');

            // فهارس للبحث السريع
            $table->index(['employee_id', 'used_at_grade', 'used_at_stage'], 'usage_grade_stage_idx');
        });

        // 2. نقل البيانات من pm_appreciation_usage إلى appreciation_letter_usage
        if (Schema::hasTable('pm_appreciation_usage')) {
            $pmUsages = DB::table('pm_appreciation_usage')->get();

            foreach ($pmUsages as $pmUsage) {
                // التحقق من عدم وجود السجل مسبقاً
                $exists = DB::table('appreciation_letter_usage')
                    ->where('appreciation_letter_id', $pmUsage->appreciation_letter_id)
                    ->where('employee_id', $pmUsage->employee_id)
                    ->where('used_for', $pmUsage->used_for)
                    ->where('year', $pmUsage->year)
                    ->exists();

                if (!$exists) {
                    // الحصول على بيانات الموظف الحالية (للدرجة والمرحلة)
                    $employee = DB::table('employees')
                        ->where('id', $pmUsage->employee_id)
                        ->first();

                    DB::table('appreciation_letter_usage')->insert([
                        'appreciation_letter_id' => $pmUsage->appreciation_letter_id,
                        'employee_id' => $pmUsage->employee_id,
                        'administrative_order_id' => $pmUsage->administrative_order_id,
                        'used_for' => $pmUsage->used_for,
                        'used_date' => $pmUsage->used_date,
                        'year' => $pmUsage->year,
                        'used_at_grade' => $employee?->job_grade_id,
                        'used_at_stage' => $employee?->career_stage_id,
                        'months_credited' => 6, // كتب رئيس الوزراء = 6 أشهر
                        'selected_by_user' => false,
                        'created_at' => $pmUsage->created_at ?? now(),
                        'updated_at' => $pmUsage->updated_at ?? now(),
                    ]);
                }
            }

            // 3. حذف جدول pm_appreciation_usage
            Schema::dropIfExists('pm_appreciation_usage');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // إعادة إنشاء جدول pm_appreciation_usage
        Schema::create('pm_appreciation_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('appreciation_letter_id')->constrained('appreciation_letters')->onDelete('cascade');
            $table->integer('year')->comment('السنة المستخدم فيها');
            $table->enum('used_for', ['allowance', 'promotion'])->comment('استخدم للعلاوة أو الترفيع');
            $table->foreignId('administrative_order_id')->nullable()->constrained('administrative_orders')->onDelete('set null');
            $table->date('used_date')->comment('تاريخ الاستخدام');
            $table->timestamps();

            $table->unique(['employee_id', 'appreciation_letter_id', 'year', 'used_for'], 'unique_pm_usage');
        });

        // نقل البيانات من كتب رئيس الوزراء (months_credited = 6)
        $pmRecords = DB::table('appreciation_letter_usage')
            ->where('months_credited', 6)
            ->get();

        foreach ($pmRecords as $record) {
            DB::table('pm_appreciation_usage')->insert([
                'employee_id' => $record->employee_id,
                'appreciation_letter_id' => $record->appreciation_letter_id,
                'year' => $record->year,
                'used_for' => $record->used_for,
                'administrative_order_id' => $record->administrative_order_id,
                'used_date' => $record->used_date,
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ]);
        }

        // حذف السجلات المنقولة من الجدول الرئيسي
        DB::table('appreciation_letter_usage')
            ->where('months_credited', 6)
            ->delete();

        // حذف الحقول الجديدة
        Schema::table('appreciation_letter_usage', function (Blueprint $table) {
            $table->dropIndex('usage_grade_stage_idx');
            $table->dropColumn(['used_at_grade', 'used_at_stage']);
        });
    }
};
