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
        // إضافة حالة 'queued' إلى enum
        DB::statement("ALTER TABLE recalculation_locks MODIFY COLUMN status ENUM('processing', 'queued', 'completed', 'failed') NOT NULL DEFAULT 'processing' COMMENT 'حالة العملية'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // إزالة حالة 'queued' من enum
        DB::statement("ALTER TABLE recalculation_locks MODIFY COLUMN status ENUM('processing', 'completed', 'failed') NOT NULL DEFAULT 'processing' COMMENT 'حالة العملية'");
    }
};
