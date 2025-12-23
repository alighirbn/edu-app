<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // جدول أنواع الإجازات
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('اسم نوع الإجازة');
            $table->string('name_en', 100)->nullable()->comment('الاسم بالإنجليزية');
            $table->enum('affects_service', ['none', 'allowance', 'promotion', 'both'])
                ->default('none')
                ->comment('التأثير على الخدمة: none=لا تؤثر, allowance=العلاوة, promotion=الترفيع, both=كليهما');
            $table->unsignedInteger('duration_months')->nullable()->comment('عدد الأشهر الافتراضية للإجازة (فارغ للإجازات غير المحددة أو أقل من شهر)');
            $table->boolean('is_active')->default(true)->comment('فعال؟');
            $table->text('description')->nullable()->comment('وصف النوع');
            $table->timestamps();
        });

        // إدراج الأنواع الأساسية
        DB::table('leave_types')->insert([
            [
                'name' => 'إجازة الخمس سنوات',
                'name_en' => 'Five Years Leave',
                'affects_service' => 'both',
                'duration_months' => 60,
                'is_active' => true,
                'description' => 'إجازة خمس سنوات بدون راتب - توقف احتساب العلاوة والترفيع',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'إجازة سنة بدون راتب',
                'name_en' => 'One Year Leave Without Salary',
                'affects_service' => 'both',
                'duration_months' => 12,
                'is_active' => true,
                'description' => 'إجازة سنة واحدة بدون راتب - توقف احتساب العلاوة والترفيع',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'إجازة بدون راتب (فترة معينة)',
                'name_en' => 'Leave Without Salary (Specific Period)',
                'affects_service' => 'both',
                'duration_months' => null,
                'is_active' => true,
                'description' => 'إجازة بدون راتب لفترة معينة - توقف احتساب العلاوة والترفيع',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'إجازة براتب',
                'name_en' => 'Leave With Salary',
                'affects_service' => 'none',
                'duration_months' => null,
                'is_active' => true,
                'description' => 'إجازة براتب - لا تؤثر على احتساب العلاوة والترفيع',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'إجازة دراسية',
                'name_en' => 'Study Leave',
                'affects_service' => 'none',
                'duration_months' => null,
                'is_active' => true,
                'description' => 'إجازة دراسية - لا تؤثر على احتساب العلاوة والترفيع',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'إجازة مرضية',
                'name_en' => 'Sick Leave',
                'affects_service' => 'none',
                'duration_months' => null,
                'is_active' => true,
                'description' => 'إجازة مرضية - لا تؤثر على احتساب العلاوة والترفيع',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'اجازة 4 سنوات براتب اسمي',
                'name_en' => '4 Years Leave With Nominal Salary',
                'affects_service' => 'both',
                'duration_months' => 48,
                'is_active' => true,
                'description' => 'اجازة 4 سنوات براتب اسمي - توقف احتساب العلاوة والترفيع',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'إجازة أربع سنوات',
                'name_en' => 'Four Years Leave Without Salary',
                'affects_service' => 'both',
                'duration_months' => 48,
                'is_active' => true,
                'description' => 'إجازة أربع سنوات بدون راتب - توقف احتساب العلاوة والترفيع',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // جدول سجل الإجازات للموظفين
        Schema::create('employee_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('leave_type_id')->constrained('leave_types')->onDelete('restrict');
            $table->date('start_date')->comment('تاريخ بداية الإجازة (الانفكاك)');
            $table->date('end_date')->nullable()->comment('تاريخ نهاية الإجازة');
            $table->date('return_date')->nullable()->comment('تاريخ المباشرة الفعلي');
            $table->enum('status', ['active', 'completed', 'cancelled'])
                ->default('active')
                ->comment('حالة الإجازة: active=جارية, completed=منتهية, cancelled=ملغاة');
            $table->string('leave_order_number', 100)->nullable()->comment('رقم أمر الإجازة');
            $table->date('leave_order_date')->nullable()->comment('تاريخ أمر الإجازة');
            $table->string('return_order_number', 100)->nullable()->comment('رقم أمر المباشرة');
            $table->date('return_order_date')->nullable()->comment('تاريخ أمر المباشرة');
            $table->integer('excluded_days')->default(0)->comment('عدد الأيام المستثناة من الاحتساب');
            $table->text('notes')->nullable()->comment('ملاحظات');
            $table->timestamps();

            $table->index(['employee_id', 'status']);
            $table->index(['start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_leaves');
        Schema::dropIfExists('leave_types');
    }
};
