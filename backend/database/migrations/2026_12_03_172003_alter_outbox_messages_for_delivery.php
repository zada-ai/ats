<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outbox_messages', function (Blueprint $table) {
            $table->foreignId('candidate_id')->nullable()->after('id')->constrained('candidates')->nullOnDelete();
            $table->unsignedTinyInteger('attempts')->default(0)->after('status');
            $table->text('last_error')->nullable()->after('attempts');
            $table->timestamp('sent_at')->nullable()->after('last_error');
        });
    }

    public function down(): void
    {
        Schema::table('outbox_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('candidate_id');
            $table->dropColumn(['attempts', 'last_error', 'sent_at']);
        });
    }
};
