<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('employer_id')->nullable()->after('role')->constrained('employers')->nullOnDelete();
            $table->timestamp('employer_verified_at')->nullable()->after('employer_id');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->tinyInteger('cnic_hash_version')->unsigned()->default(1)->after('cnic_hash');
            $table->timestamp('account_contact_verified_at')->nullable()->after('whatsapp_opt_in');
            $table->timestamp('account_ownership_verified_at')->nullable()->after('account_contact_verified_at');
            $table->foreignId('ownership_verified_by')->nullable()->after('account_ownership_verified_at')->constrained('users')->nullOnDelete();
            $table->timestamp('identity_verified_at')->nullable()->after('nadra_checked_at');
            $table->foreignId('identity_verified_by')->nullable()->after('identity_verified_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('candidate_documents', function (Blueprint $table) {
            $table->string('file_path')->nullable()->after('file_name');
            $table->foreignId('assigned_verifier_id')->nullable()->after('reviewer_name')->constrained('users')->nullOnDelete();
        });

        Schema::table('client_cv_submissions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->timestamp('account_ownership_verified_at')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('client_cv_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('account_ownership_verified_at');
        });

        Schema::table('candidate_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_verifier_id');
            $table->dropColumn('file_path');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('identity_verified_by');
            $table->dropConstrainedForeignId('ownership_verified_by');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'cnic_hash_version',
                'account_contact_verified_at',
                'account_ownership_verified_at',
                'identity_verified_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employer_id');
            $table->dropColumn('employer_verified_at');
        });
    }
};
