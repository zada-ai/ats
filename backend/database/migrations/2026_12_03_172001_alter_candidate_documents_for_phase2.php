<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_documents', function (Blueprint $table) {
            $table->foreignId('parent_document_id')->nullable()->after('candidate_id')->constrained('candidate_documents')->nullOnDelete();
            $table->unsignedSmallInteger('version')->default(1)->after('parent_document_id');
            $table->boolean('is_current')->default(true)->after('version');
            $table->string('mime_type', 100)->nullable()->after('file_hash');
            $table->unsignedInteger('file_size_kb')->nullable()->after('mime_type');
            $table->date('issue_date')->nullable()->after('verification_status');
            $table->json('metadata')->nullable()->after('extracted_fields');
            $table->json('mrz_data')->nullable()->after('metadata');
            $table->text('rejection_reason')->nullable()->after('notes');
            $table->timestamp('correction_requested_at')->nullable()->after('rejection_reason');
            $table->timestamp('expiry_notified_at')->nullable()->after('correction_requested_at');

            $table->index(['candidate_id', 'doc_type', 'is_current'], 'cand_doc_current_idx');
            $table->index(['expiry_date', 'verification_status'], 'cand_doc_expiry_idx');
        });
    }

    public function down(): void
    {
        Schema::table('candidate_documents', function (Blueprint $table) {
            $table->dropIndex('cand_doc_current_idx');
            $table->dropIndex('cand_doc_expiry_idx');
            $table->dropConstrainedForeignId('parent_document_id');
            $table->dropColumn([
                'version',
                'is_current',
                'mime_type',
                'file_size_kb',
                'issue_date',
                'metadata',
                'mrz_data',
                'rejection_reason',
                'correction_requested_at',
                'expiry_notified_at',
            ]);
        });
    }
};
