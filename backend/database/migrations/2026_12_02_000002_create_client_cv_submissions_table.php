<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_cv_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code')->unique();
            $table->string('full_name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('preferred_trade');
            $table->integer('experience_years')->default(0);
            $table->string('city')->default('Rawalpindi');
            $table->text('cv_summary')->nullable();
            $table->string('file_name');
            $table->string('file_path');
            $table->integer('file_size_kb')->default(0);
            $table->string('mime_type')->nullable();
            $table->string('status')->default('Submitted to Admin'); // Submitted to Admin, Under Review, Contacted, Shortlisted
            $table->string('contact_channel')->nullable();
            $table->text('contact_message')->nullable();
            $table->string('contacted_by')->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_cv_submissions');
    }
};
