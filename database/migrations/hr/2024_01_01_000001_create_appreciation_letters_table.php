<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appreciation_letters', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('letter_number', 100);
            $table->date('letter_date');
            $table->integer('year');
            $table->enum('type', ['individual', 'collective']);
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['year', 'type']);
            $table->index('letter_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appreciation_letters');
    }
};
