<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email', 150);
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('classes')->restrictOnDelete();
            $table->string('status', 32)->default('pending_verification');
            $table->string('tracking_code_hash', 64)->nullable()->unique();
            $table->timestamp('tracking_expires_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('active_email', 150)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('information_requested_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('public_message')->nullable();
            $table->timestamps();

            $table->index(['academic_year_id', 'email', 'status']);
            $table->unique(['academic_year_id', 'active_email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
    }
};
