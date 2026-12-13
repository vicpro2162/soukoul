<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_application_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 32);
            $table->string('disk', 32)->default('local');
            $table->string('path')->unique();
            $table->string('original_name', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('size');
            $table->boolean('is_requested_response')->default(false);
            $table->timestamps();

            $table->index('admission_application_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_attachments');
    }
};
