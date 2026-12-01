<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * إعدادات الـ HR من الواجهة (صفحة hr.settings). كل سطر يكتب فوق مفتاح من config/hr.php،
 * والمفتاح اللي ماله سطر يبقى على قيمة الملف. App\Services\Hr\HrSettings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 150)->unique()->comment('المفتاح بعد hr. مثل allowances.max_career_stage');
            $table->json('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_settings');
    }
};
