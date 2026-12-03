<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('country');
            $table->string('city')->nullable();
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('commercial_terms')->nullable();
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('demands', function (Blueprint $table) {
            $table->id();
            $table->string('oep_licence')->default('5355/RWP');
            $table->string('beoe_permission_no')->unique();
            $table->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('standardized_trade');
            $table->string('country');
            $table->string('city')->nullable();
            $table->integer('quantity');
            $table->integer('remaining_vacancies');
            $table->string('salary');
            $table->string('currency')->default('SAR');
            $table->string('benefits')->nullable();
            $table->json('required_skills');
            $table->integer('min_experience_years')->default(2);
            $table->json('required_certs')->nullable();
            $table->string('source_status')->default('Approved');
            $table->string('local_status')->default('Active'); // Draft, Pending Verification, Active, Paused, Filled, Expired, Cancelled, Stale
            $table->string('import_method')->default('Manual Authorized Import');
            $table->timestamp('valid_until')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->string('candidate_code')->unique();
            $table->string('full_name');
            $table->string('father_name')->nullable();
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('preferred_trade');
            $table->json('sub_trades')->nullable();
            $table->integer('experience_years')->default(0);
            $table->json('preferred_countries')->nullable();
            $table->string('availability')->default('Immediate');
            $table->string('cnic_masked');
            $table->string('cnic_hash')->unique();
            $table->string('passport_no_masked')->nullable();
            $table->date('passport_expiry')->nullable();
            $table->string('city')->default('Rawalpindi');
            $table->string('language')->default('en');
            $table->string('consent_version')->default('v2.1-2026');
            $table->timestamp('consent_at')->nullable();
            $table->boolean('whatsapp_opt_in')->default(true);
            $table->string('status')->default('Submitted'); // Draft, Submitted, Needs Correction, Review, Available Talent Pool, Inactive
            $table->string('identity_verification_status')->default('Pending'); // Not requested, Pending, Officially verified, Mismatch, Unavailable
            $table->string('nadra_ref')->nullable();
            $table->timestamp('nadra_checked_at')->nullable();
            $table->text('cv_summary')->nullable();
            $table->json('skills')->nullable();
            $table->json('certifications')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('doc_type');
            $table->string('file_name');
            $table->string('file_hash');
            $table->string('ocr_status')->default('Extracted');
            $table->integer('ocr_confidence')->default(94);
            $table->json('extracted_fields')->nullable();
            $table->string('verification_status')->default('OCR extracted'); // Pending, OCR extracted, Needs correction, Staff reviewed, Officially verified, Mismatch, Expired, Unavailable
            $table->date('expiry_date')->nullable();
            $table->string('reviewer_name')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('demand_id')->constrained()->cascadeOnDelete();
            $table->integer('match_score')->default(0);
            $table->json('match_explanation')->nullable();
            $table->json('missing_evidence')->nullable();
            $table->string('status')->default('New');
            $table->text('recruiter_decision_reason')->nullable();
            $table->string('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['candidate_id', 'demand_id']);
        });

        Schema::create('delegations', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('demand_id')->constrained()->cascadeOnDelete();
            $table->string('trade');
            $table->integer('target_vacancies');
            $table->integer('invitation_target');
            $table->integer('interview_capacity');
            $table->string('venue');
            $table->dateTime('event_date');
            $table->string('timezone')->default('Asia/Karachi');
            $table->integer('slot_duration_min')->default(20);
            $table->dateTime('confirmation_cutoff')->nullable();
            $table->string('status')->default('Approved');
            $table->json('employer_panel')->nullable();
            $table->timestamps();
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delegation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('qr_token')->unique();
            $table->string('slot_time');
            $table->string('rsvp_status')->default('Invited'); // Invited, Confirmed, Declined, Reschedule Requested, Waitlisted
            $table->string('attendance_status')->default('Pending'); // Pending, Checked In, No Show
            $table->integer('trade_test_score')->nullable();
            $table->text('trade_test_notes')->nullable();
            $table->string('assessment_outcome')->default('Pending'); // Pending, Selected, Reserve, Further Assessment, Declined, Absent
            $table->string('channel')->default('WhatsApp');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('processing_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('demand_id')->constrained()->cascadeOnDelete();
            $table->string('offer_status')->default('Issued');
            $table->string('offer_salary')->nullable();
            $table->timestamp('offer_accepted_at')->nullable();
            $table->string('medical_clinic')->nullable();
            $table->string('medical_status')->default('Pending'); // Pending, Scheduled, Fit, Unfit, Expired
            $table->date('medical_expiry')->nullable();
            $table->string('medical_ref')->nullable();
            $table->string('visa_status')->default('Not Started'); // Not Started, Submitted, Stamped, Issued
            $table->string('visa_ref')->nullable();
            $table->string('protector_status')->default('Not Started'); // Not Started, Pending, Cleared
            $table->string('protector_ref')->nullable();
            $table->string('ticket_ref')->nullable();
            $table->dateTime('departure_date')->nullable();
            $table->timestamp('arrival_confirmed_at')->nullable();
            $table->text('follow_up_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('finance_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('demand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // Fee Schedule, Invoice, Receipt, Refund, Reversal, API Spend
            $table->string('category');
            $table->string('description');
            $table->decimal('amount_pkr', 12, 2);
            $table->string('currency')->default('PKR');
            $table->string('status')->default('Approved');
            $table->string('reference_no')->unique();
            $table->string('approved_by');
            $table->unsignedBigInteger('reversal_of_id')->nullable();
            $table->timestamps();
        });

        Schema::create('workflow_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trigger_event');
            $table->string('condition_summary');
            $table->string('action_summary');
            $table->boolean('is_active')->default(true);
            $table->string('version')->default('v1.0');
            $table->timestamp('last_run_at')->nullable();
            $table->integer('runs_count')->default(0);
            $table->timestamps();
        });

        Schema::create('outbox_messages', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('channel'); // WhatsApp, Email
            $table->string('category'); // utility, authentication, marketing, ses
            $table->string('recipient_masked');
            $table->string('template_name');
            $table->string('payload_summary');
            $table->string('status')->default('Delivered');
            $table->decimal('cost_pkr', 8, 2)->default(0);
            $table->string('provider_ref')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->string('actor_name');
            $table->string('actor_role');
            $table->string('action');
            $table->string('entity_type');
            $table->string('entity_id');
            $table->string('old_state')->nullable();
            $table->string('new_state')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address')->default('127.0.0.1');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('outbox_messages');
        Schema::dropIfExists('workflow_rules');
        Schema::dropIfExists('finance_transactions');
        Schema::dropIfExists('processing_cases');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('delegations');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('candidate_documents');
        Schema::dropIfExists('candidates');
        Schema::dropIfExists('demands');
        Schema::dropIfExists('employers');
    }
};
