<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_application_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_application_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('public_message')->nullable();
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');

            $table->index(
                ['admission_application_id', 'created_at'],
                'admission_app_hist_app_created_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_application_histories');
    }
};
