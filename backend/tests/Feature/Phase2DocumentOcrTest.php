<?php

namespace Tests\Feature;

use App\Jobs\DispatchOutboxMessageJob;
use App\Jobs\ProcessDocumentOcrJob;
use App\Models\Candidate;
use App\Models\CandidateDocument;
use App\Models\ClientCvSubmission;
use App\Models\Delegation;
use App\Models\DocumentVerificationLog;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\Notifications\NotificationDispatcher;
use App\Services\Ocr\OcrExtractorInterface;
use App\Services\Ocr\OcrResult;
use App\Services\Ocr\PassportMrzParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase2DocumentOcrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function loginAs(string $email): string
    {
        $token = $this->withoutToken()->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'demo1234',
        ])->assertOk()->json('token');

        $this->app['auth']->forgetGuards();

        return $token;
    }

    public function test_document_upload_versioning_checklist_and_private_download(): void
    {
        Storage::fake('local');
        $candToken = $this->loginAs('client@example.pk');
        $cand = Candidate::where('email', 'client@example.pk')->firstOrFail();

        // v1 upload (CNIC Front)
        $v1 = $this->withToken($candToken)->post("/api/v1/candidates/{$cand->id}/documents", [
            'doc_type' => 'CNIC Front',
            'document_file' => UploadedFile::fake()->create('cnic_front_v1.pdf', 120, 'application/pdf'),
            'expiry_date' => now()->addDays(20)->format('Y-m-d'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $v1Id = $v1->json('id');
        $v1->assertJsonPath('version', 1)
            ->assertJsonPath('is_current', true)
            ->assertJsonMissingPath('file_path');

        // v2 re-upload (CNIC Front) — preserves v1, sets v2 as current
        $v2 = $this->withToken($candToken)->post("/api/v1/candidates/{$cand->id}/documents", [
            'doc_type' => 'CNIC Front',
            'document_file' => UploadedFile::fake()->create('cnic_front_v2.pdf', 150, 'application/pdf'),
            'expiry_date' => now()->addYears(3)->format('Y-m-d'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $v2Id = $v2->json('id');
        $v2->assertJsonPath('version', 2)
            ->assertJsonPath('is_current', true)
            ->assertJsonPath('parent_document_id', $v1Id);

        $this->assertFalse(CandidateDocument::findOrFail($v1Id)->is_current);

        // Version history returns both v2 and v1
        $this->withToken($candToken)
            ->getJson("/api/v1/documents/{$v2Id}/versions")
            ->assertOk()
            ->assertJsonCount(2);

        // Checklist shows CNIC Front uploaded with 2 versions
        $checklist = $this->withToken($candToken)
            ->getJson("/api/v1/candidates/{$cand->id}/documents/checklist")
            ->assertOk()
            ->json('checklist');

        $cnicSlot = collect($checklist)->firstWhere('doc_type', 'CNIC Front');
        $this->assertTrue($cnicSlot['uploaded']);
        $this->assertSame(2, $cnicSlot['version_count']);

        // Authenticated owner download works; unauthorized Finance Officer blocked
        $this->withToken($candToken)->get("/api/v1/documents/{$v2Id}/download")->assertOk();

        $finToken = $this->loginAs('finance@foreignrecruit.pk');
        $this->withToken($finToken)->get("/api/v1/documents/{$v2Id}/download")->assertForbidden();
    }

    public function test_verification_workflow_rejection_reason_and_verifier_assignment(): void
    {
        Storage::fake('local');
        $recruiterToken = $this->loginAs('recruiter@foreignrecruit.com');
        $verifier = \App\Models\User::where('email', 'verifier@foreignrecruit.pk')->firstOrFail();

        $doc = CandidateDocument::firstOrFail();

        // Assign verifier
        $this->withToken($recruiterToken)
            ->postJson("/api/v1/documents/{$doc->id}/assign", ['assigned_verifier_id' => $verifier->id])
            ->assertOk()
            ->assertJsonPath('assigned_verifier_id', $verifier->id);

        $verifierToken = $this->loginAs('verifier@foreignrecruit.pk');

        // Rejection without rejection_reason must fail 422
        $this->withToken($verifierToken)
            ->patchJson("/api/v1/documents/{$doc->id}/review", [
                'verification_status' => 'Rejected',
            ])->assertUnprocessable();

        // Rejection with mandatory reason succeeds & writes verification log
        $this->withToken($verifierToken)
            ->patchJson("/api/v1/documents/{$doc->id}/review", [
                'verification_status' => 'Rejected',
                'rejection_reason' => 'Tampered issue date detected.',
            ])->assertOk()
            ->assertJsonPath('verification_status', 'Rejected')
            ->assertJsonPath('rejection_reason', 'Tampered issue date detected.');

        $this->assertDatabaseHas('document_verification_logs', [
            'candidate_document_id' => $doc->id,
            'to_status' => 'Rejected',
        ]);
    }

    public function test_passport_mrz_parser_validates_td3_check_digits_and_cross_check(): void
    {
        // Construct a valid TD3 MRZ for "SALMAN HAIDER"
        $l1 = 'P<PAKHAIDER<<SALMAN<<<<<<<<<<<<<<<<<<<<<<<<<';
        $pNum = 'AB1234567';
        $pChk = PassportMrzParser::computeCheckDigit($pNum);
        $dob = '920514';
        $dobChk = PassportMrzParser::computeCheckDigit($dob);
        $exp = '300820';
        $expChk = PassportMrzParser::computeCheckDigit($exp);
        $personal = '<<<<<<<<<<<<<<';
        $persChk = '0';
        $compInput = $pNum.$pChk.$dob.$dobChk.$exp.$expChk.$personal.$persChk;
        $compChk = PassportMrzParser::computeCheckDigit($compInput);
        $l2 = $pNum.$pChk.'PAK'.$dob.$dobChk.'M'.$exp.$expChk.$personal.$persChk.$compChk;

        $parsed = PassportMrzParser::parse($l1."\n".$l2);
        $this->assertNotNull($parsed);
        $this->assertTrue($parsed['all_checks_valid']);
        $this->assertSame('HAIDER', $parsed['surname']);
        $this->assertSame('SALMAN', $parsed['given_names']);
        $this->assertSame('2030-08-20', $parsed['expiry_date']);

        $cand = Candidate::where('full_name', 'Salman Haider')->firstOrFail();
        $cross = PassportMrzParser::crossCheckCandidate($parsed, $cand);
        $this->assertTrue($cross['name_matches_profile']);
        $this->assertFalse($cross['is_expired']);
    }

    public function test_ocr_job_never_fabricates_and_never_auto_approves(): void
    {
        Storage::fake('local');
        $cand = Candidate::firstOrFail();
        $path = UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf')->store('candidate_documents/'.$cand->id, 'local');

        $doc = CandidateDocument::create([
            'candidate_id' => $cand->id,
            'doc_type' => 'Passport',
            'file_name' => 'passport.pdf',
            'file_path' => $path,
            'file_hash' => 'abc',
            'verification_status' => 'OCR Processing',
            'is_current' => true,
            'version' => 1,
        ]);

        // 1. When OCR engine is unavailable (NullOcrFallbackService), status stays Pending (no fake confidence)
        $this->app->bind(OcrExtractorInterface::class, fn () => new \App\Services\Ocr\NullOcrFallbackService);
        ProcessDocumentOcrJob::dispatchSync($doc->id);
        $doc->refresh();
        $this->assertSame('Unavailable', $doc->ocr_status);
        $this->assertSame(0, $doc->ocr_confidence);
        $this->assertSame('Pending', $doc->verification_status);

        // 2. When OCR succeeds, status becomes OCR Extracted (NEVER Officially verified)
        $this->app->bind(OcrExtractorInterface::class, fn () => new class implements OcrExtractorInterface {
            public function isAvailable(): bool { return true; }
            public function extract(string $absolutePath, string $docType): OcrResult {
                return new OcrResult(true, true, 'Extracted', 92, 'RAW TEXT', ['ocr_available' => true]);
            }
        });

        ProcessDocumentOcrJob::dispatchSync($doc->id);
        $doc->refresh();
        $this->assertSame('Extracted', $doc->ocr_status);
        $this->assertSame(92, $doc->ocr_confidence);
        $this->assertSame('OCR Extracted', $doc->verification_status);
        $this->assertNotSame('Officially verified', $doc->verification_status);
    }

    public function test_expiry_command_and_whatsapp_opt_in_and_outbox_delivery(): void
    {
        $candOptOut = Candidate::create([
            'candidate_code' => 'FR-CND-EXP1',
            'full_name' => 'OptOut User',
            'phone' => '+92 300 1111111',
            'email' => 'optout@example.pk',
            'preferred_trade' => 'Welder',
            'experience_years' => 3,
            'city' => 'Lahore',
            'cnic_masked' => '35202-****111-1',
            'cnic_hash' => hash('sha256', 'optout-1'),
            'whatsapp_opt_in' => false,
        ]);

        $expiredDoc = CandidateDocument::create([
            'candidate_id' => $candOptOut->id,
            'doc_type' => 'Passport',
            'file_name' => 'exp.pdf',
            'file_hash' => 'exp1',
            'verification_status' => 'Officially verified',
            'expiry_date' => now()->subDays(2)->format('Y-m-d'),
            'is_current' => true,
            'version' => 1,
        ]);

        $this->artisan('ats:check-document-expiries')->assertSuccessful();

        $expiredDoc->refresh();
        $this->assertSame('Expired', $expiredDoc->verification_status);

        // Opted-out candidate must NOT receive WhatsApp; falls back to Email
        $outbox = OutboxMessage::where('candidate_id', $candOptOut->id)->latest('id')->first();
        $this->assertNotNull($outbox);
        $this->assertSame('Email', $outbox->channel);

        // WhatsApp Cloud API delivery with Http::fake() vs unconfigured Pending Configuration
        $candOptIn = Candidate::where('whatsapp_opt_in', true)->firstOrFail();
        $dispatcher = app(NotificationDispatcher::class);

        config(['ats.whatsapp.enabled' => false]);
        $unconfMsg = $dispatcher->queueCandidateNotification($candOptIn, 'test_tpl', 'Test unconfigured', 'WhatsApp');
        $this->assertSame('Pending Configuration', $unconfMsg->fresh()->status);

        config([
            'ats.whatsapp.enabled' => true,
            'ats.whatsapp.phone_number_id' => '123456',
            'ats.whatsapp.access_token' => 'fake-token',
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.REAL123']]], 200)]);

        $realMsg = $dispatcher->queueCandidateNotification($candOptIn, 'test_tpl', 'Test delivered', 'WhatsApp');
        $this->assertSame('Delivered', $realMsg->fresh()->status);
        $this->assertSame('wamid.REAL123', $realMsg->fresh()->provider_ref);
    }

    public function test_30_60_90_day_expiry_warnings_prevent_duplicates_and_outbox_tracks_failures(): void
    {
        $cand = Candidate::where('whatsapp_opt_in', true)->firstOrFail();

        // 25 days left -> <= 30 day warning
        $doc30 = CandidateDocument::create([
            'candidate_id' => $cand->id,
            'doc_type' => 'Passport',
            'file_name' => 'p30.pdf',
            'file_hash' => 'p30',
            'verification_status' => 'Officially verified',
            'expiry_date' => now()->addDays(25)->format('Y-m-d'),
            'is_current' => true,
            'version' => 1,
        ]);

        // 55 days left -> <= 60 day warning
        $doc60 = CandidateDocument::create([
            'candidate_id' => $cand->id,
            'doc_type' => 'Police Clearance',
            'file_name' => 'p60.pdf',
            'file_hash' => 'p60',
            'verification_status' => 'Officially verified',
            'expiry_date' => now()->addDays(55)->format('Y-m-d'),
            'is_current' => true,
            'version' => 1,
        ]);

        // 85 days left -> <= 90 day warning
        $doc90 = CandidateDocument::create([
            'candidate_id' => $cand->id,
            'doc_type' => 'CNIC Front',
            'file_name' => 'p90.pdf',
            'file_hash' => 'p90',
            'verification_status' => 'Officially verified',
            'expiry_date' => now()->addDays(85)->format('Y-m-d'),
            'is_current' => true,
            'version' => 1,
        ]);

        $initialOutbox = OutboxMessage::count();
        $this->artisan('ats:check-document-expiries')->assertSuccessful();
        $this->assertSame($initialOutbox + 3, OutboxMessage::count());

        // Second immediate run must NOT send duplicate warnings
        $this->artisan('ats:check-document-expiries')->assertSuccessful();
        $this->assertSame($initialOutbox + 3, OutboxMessage::count());

        // Outbox failure tracking when Meta WhatsApp Cloud API returns HTTP 500
        config([
            'ats.whatsapp.enabled' => true,
            'ats.whatsapp.phone_number_id' => '123456',
            'ats.whatsapp.access_token' => 'fake-token',
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Gateway error']], 500)]);

        $msg = OutboxMessage::create([
            'candidate_id' => $cand->id,
            'event_id' => 'EVT-FAIL-1',
            'channel' => 'WhatsApp',
            'category' => 'utility',
            'recipient_masked' => $cand->phone,
            'template_name' => 'test_fail',
            'payload_summary' => 'Failure test',
            'status' => 'Queued',
            'cost_pkr' => 4.20,
        ]);

        try {
            DispatchOutboxMessageJob::dispatchSync($msg->id);
            $this->fail('Expected RuntimeException on HTTP 500.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('HTTP 500', $e->getMessage());
        }

        $msg->refresh();
        $this->assertSame('Failed', $msg->status);
        $this->assertSame(1, (int) $msg->attempts);
        $this->assertStringContainsString('HTTP 500', (string) $msg->last_error);
    }

    public function test_database_queue_worker_executes_jobs_and_prevents_duplicate_outbox(): void
    {
        config(['queue.default' => 'database']);

        $cand = Candidate::where('whatsapp_opt_in', true)->firstOrFail();
        $doc = CandidateDocument::create([
            'candidate_id' => $cand->id,
            'doc_type' => 'Passport',
            'file_name' => 'queue_test.pdf',
            'file_hash' => 'qhash',
            'verification_status' => 'OCR Processing',
            'is_current' => true,
            'version' => 1,
        ]);

        $this->app->bind(OcrExtractorInterface::class, fn () => new \App\Services\Ocr\NullOcrFallbackService);
        ProcessDocumentOcrJob::dispatch($doc->id);
        $this->assertDatabaseCount('jobs', 1);

        $this->artisan('queue:work', ['--once' => true])->assertSuccessful();
        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame('Unavailable', $doc->fresh()->ocr_status);

        // Already-Delivered outbox message must not be re-sent when job runs again
        $delivered = OutboxMessage::create([
            'candidate_id' => $cand->id,
            'event_id' => 'EVT-NODUP-1',
            'channel' => 'WhatsApp',
            'category' => 'utility',
            'recipient_masked' => $cand->phone,
            'template_name' => 'test_tpl',
            'payload_summary' => 'No dup',
            'status' => 'Delivered',
            'provider_ref' => 'wamid.ORIG1',
            'cost_pkr' => 4.20,
        ]);

        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.DUP2']]], 200)]);
        DispatchOutboxMessageJob::dispatchSync($delivered->id);
        $this->assertSame('wamid.ORIG1', $delivered->fresh()->provider_ref);
    }

    public function test_legacy_notification_endpoints_use_dispatcher_and_never_fake_delivered(): void
    {
        config([
            'ats.whatsapp.enabled' => false,
            'ats.whatsapp.access_token' => null,
            'ats.whatsapp.phone_number_id' => null,
        ]);

        $admin = User::role('Super Admin')->firstOrFail();
        Sanctum::actingAs($admin);

        // 1. CandidateController::store
        $candRes = $this->postJson('/api/v1/candidates', [
            'full_name' => 'Quick Polish Candidate',
            'cnic_raw' => '37405-9988776-1',
            'phone' => '+92 300 9988776',
            'email' => 'quickpolish@example.com',
            'preferred_trade' => 'Electrician',
            'experience_years' => 5,
            'city' => 'Rawalpindi',
            'whatsapp_opt_in' => true,
        ])->assertCreated();

        $regOutbox = OutboxMessage::where('candidate_id', $candRes->json('id'))->latest('id')->firstOrFail();
        $this->assertSame('Pending Configuration', $regOutbox->status);
        $this->assertNull($regOutbox->provider_ref);

        // 2. DelegationController::invite
        $delegation = Delegation::firstOrFail();
        $this->postJson("/api/v1/delegations/{$delegation->id}/invite", [
            'candidate_id' => $candRes->json('id'),
            'slot_time' => '11:30 AM',
        ])->assertCreated();

        $invOutbox = OutboxMessage::where('candidate_id', $candRes->json('id'))
            ->where('template_name', 'like', 'interview_invite_qr_%')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('Pending Configuration', $invOutbox->status);
        $this->assertNull($invOutbox->provider_ref);

        // 3. ClientCvController::contact (unconfigured -> Pending Configuration; configured + 200 -> Delivered)
        $submission = ClientCvSubmission::create([
            'reference_code' => 'CV-TEST-001',
            'full_name' => 'Client CV Applicant',
            'phone' => '+92 301 7766554',
            'email' => 'clientcv@example.com',
            'preferred_trade' => 'Plumber',
            'experience_years' => 4,
            'city' => 'Rawalpindi',
            'file_name' => 'client_cv.pdf',
            'file_path' => 'client_cvs/client_cv.pdf',
            'status' => 'New',
        ]);

        $this->postJson("/api/v1/client-cvs/{$submission->id}/contact", [
            'contact_channel' => 'WhatsApp',
            'contact_message' => 'Please share passport scan.',
        ])->assertOk();

        $cvPending = OutboxMessage::where('template_name', 'client_cv_response')->latest('id')->firstOrFail();
        $this->assertSame('Pending Configuration', $cvPending->status);
        $this->assertNull($cvPending->provider_ref);

        config([
            'ats.whatsapp.enabled' => true,
            'ats.whatsapp.access_token' => 'wa-live-token',
            'ats.whatsapp.phone_number_id' => '99887766',
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.REAL123']]], 200)]);

        $this->postJson("/api/v1/client-cvs/{$submission->id}/contact", [
            'contact_channel' => 'WhatsApp',
            'contact_message' => 'Confirmed interview slot.',
        ])->assertOk();

        $cvDelivered = OutboxMessage::where('template_name', 'client_cv_response')->latest('id')->firstOrFail();
        $this->assertSame('Delivered', $cvDelivered->status);
        $this->assertSame('wamid.REAL123', $cvDelivered->provider_ref);
    }

    public function test_recruiter_cannot_approve_or_reject_documents(): void
    {
        $recruiter = User::role('Recruiter')->firstOrFail();
        $doc = CandidateDocument::where('is_current', true)->firstOrFail();

        Sanctum::actingAs($recruiter);

        $this->patchJson("/api/v1/documents/{$doc->id}/review", [
            'verification_status' => 'Officially verified',
        ])->assertForbidden();

        $this->patchJson("/api/v1/documents/{$doc->id}/review", [
            'verification_status' => 'Rejected',
            'rejection_reason' => 'Blurry scan',
        ])->assertForbidden();
    }

    public function test_document_verifier_only_sees_assigned_documents_while_admin_sees_all(): void
    {
        $verifierA = User::role('Document Verifier')->firstOrFail();
        $verifierB = User::factory()->create(['email' => 'verifier2@foreignrecruit.pk']);
        $verifierB->assignRole('Document Verifier');

        $cand = Candidate::firstOrFail();
        $docA = CandidateDocument::create([
            'candidate_id' => $cand->id,
            'doc_type' => 'Passport',
            'file_name' => 'assigned_a.pdf',
            'file_hash' => 'hash-a',
            'verification_status' => 'Submitted',
            'assigned_verifier_id' => $verifierA->id,
            'is_current' => true,
            'version' => 1,
        ]);
        $docB = CandidateDocument::create([
            'candidate_id' => $cand->id,
            'doc_type' => 'Police Clearance',
            'file_name' => 'assigned_b.pdf',
            'file_hash' => 'hash-b',
            'verification_status' => 'Submitted',
            'assigned_verifier_id' => $verifierB->id,
            'is_current' => true,
            'version' => 1,
        ]);

        Sanctum::actingAs($verifierA);

        $showIds = collect($this->getJson("/api/v1/candidates/{$cand->id}")->assertOk()->json('documents'))
            ->pluck('id')
            ->all();
        $this->assertContains($docA->id, $showIds);
        $this->assertNotContains($docB->id, $showIds);

        $checklistDocIds = collect($this->getJson("/api/v1/candidates/{$cand->id}/documents/checklist")->assertOk()->json('all_current_documents'))
            ->pluck('id')
            ->all();
        $this->assertContains($docA->id, $checklistDocIds);
        $this->assertNotContains($docB->id, $checklistDocIds);

        $this->getJson("/api/v1/documents/{$docA->id}/versions")->assertOk();
        $this->getJson("/api/v1/documents/{$docB->id}/versions")->assertForbidden();
        $this->getJson("/api/v1/documents/{$docB->id}/download")->assertForbidden();

        // Super Admin retains full access to all documents
        $admin = User::role('Super Admin')->firstOrFail();
        Sanctum::actingAs($admin);

        $adminShowIds = collect($this->getJson("/api/v1/candidates/{$cand->id}")->assertOk()->json('documents'))
            ->pluck('id')
            ->all();
        $this->assertContains($docA->id, $adminShowIds);
        $this->assertContains($docB->id, $adminShowIds);
        $this->getJson("/api/v1/documents/{$docB->id}/versions")->assertOk();
    }
}
