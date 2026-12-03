<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\CandidateDocument;
use App\Models\Demand;
use App\Models\Employer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RbacPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function loginAs(string $email): string
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'demo1234',
        ])->assertOk()->json('token');
    }

    public function test_candidate_cannot_review_own_documents_or_access_finance_and_audit(): void
    {
        Storage::fake('local');
        $token = $this->loginAs('client@example.pk');

        $cand = $this->withToken($token)->getJson('/api/v1/candidates')->assertOk()->json('0');
        $candId = $cand['id'];

        // Candidate can upload own document
        $doc = $this->withToken($token)->post("/api/v1/candidates/{$candId}/documents", [
            'doc_type' => 'Passport',
            'document_file' => UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $docId = $doc->json('id');

        // Candidate can download own document
        $this->withToken($token)->get("/api/v1/documents/{$docId}/download")->assertOk();

        // Candidate CANNOT review or approve own document
        $this->withToken($token)->patchJson("/api/v1/documents/{$docId}/review", [
            'verification_status' => 'Officially verified',
        ])->assertForbidden();

        // Candidate CANNOT access finance, audit logs, outbox, or workflows
        $this->withToken($token)->getJson('/api/v1/finance')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/audit-logs')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/outbox')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/workflows')->assertForbidden();
    }

    public function test_finance_officer_cannot_access_documents_or_modify_recruitment_decisions(): void
    {
        $token = $this->loginAs('finance@foreignrecruit.pk');

        $this->withToken($token)->getJson('/api/v1/finance')->assertOk();

        // Cannot access candidate documents or client CVs
        $this->withToken($token)->getJson('/api/v1/client-cvs')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/documents/1/download')->assertForbidden();
        $this->withToken($token)->patchJson('/api/v1/documents/1/review', [
            'verification_status' => 'Staff reviewed',
        ])->assertForbidden();

        // Cannot decide applications or create demands
        $this->withToken($token)->postJson('/api/v1/applications/1/decide', [
            'status' => 'Shortlisted',
            'reason' => 'Unauthorized',
        ])->assertForbidden();
    }

    public function test_document_verifier_can_review_and_approve_but_cannot_access_finance(): void
    {
        $token = $this->loginAs('verifier@foreignrecruit.pk');

        $doc = CandidateDocument::firstOrFail();

        $this->withToken($token)->patchJson("/api/v1/documents/{$doc->id}/review", [
            'verification_status' => 'Officially verified',
            'notes' => 'Verified by Hina',
        ])->assertOk()->assertJsonPath('reviewer_name', 'Hina Qureshi');

        $audit = AuditEvent::latest('id')->first();
        $this->assertSame('Hina Qureshi', $audit->actor_name);
        $this->assertSame('Document Verifier', $audit->actor_role);

        $this->withToken($token)->getJson('/api/v1/finance')->assertForbidden();
    }

    public function test_employer_data_isolation_and_spoofed_employer_id_protection(): void
    {
        $token = $this->loginAs('employer@aljubail.example');

        // Employer #1 creates demand; even if employer_id=2 is passed, backend forces employer_id=1
        $created = $this->withToken($token)->postJson('/api/v1/demands', [
            'employer_id' => 2,
            'title' => 'Al-Jubail Pipe Fabricators',
            'standardized_trade' => 'Pipe Fitter',
            'country' => 'Saudi Arabia',
            'city' => 'Jubail',
            'quantity' => 15,
            'salary' => '2800 SAR',
            'currency' => 'SAR',
            'required_skills' => ['Pipe Fitting'],
            'min_experience_years' => 2,
        ])->assertCreated();

        $this->assertSame(1, (int) $created->json('employer_id'));

        // Employer #1 cannot see Employer #2's demands
        $demands = $this->withToken($token)->getJson('/api/v1/demands')->assertOk()->json();
        foreach ($demands as $d) {
            $this->assertSame(1, (int) $d['employer_id']);
        }

        // Employer #1 cannot access finance
        $this->withToken($token)->getJson('/api/v1/finance')->assertForbidden();
    }

    public function test_demand_and_processing_update_validation_hardening(): void
    {
        $token = $this->loginAs('admin@foreignrecruit.com');

        $this->withToken($token)->patchJson('/api/v1/demands/1', [
            'local_status' => 'INVALID_STATUS',
        ])->assertUnprocessable();

        $this->withToken($token)->patchJson('/api/v1/processing/1', [
            'medical_status' => 'INVALID_MED',
        ])->assertUnprocessable();
    }
}
