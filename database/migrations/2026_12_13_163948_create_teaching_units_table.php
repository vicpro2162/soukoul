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
        Schema::create('teaching_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_class_id')
                ->constrained('classes')
                ->restrictOnDelete();
            $table->string('name');
            $table->unsignedInteger('credits');
            $table->unsignedTinyInteger('semester_number');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teaching_units');
    }
};
