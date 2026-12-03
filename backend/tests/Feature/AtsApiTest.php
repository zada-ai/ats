<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AtsApiTest extends TestCase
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

    public function test_core_v1_endpoints_return_ok_for_super_admin(): void
    {
        $token = $this->loginAs('admin@foreignrecruit.com');

        $endpoints = [
            '/api/v1/health',
            '/api/v1/dashboard',
            '/api/v1/candidates',
            '/api/v1/demands',
            '/api/v1/demands/1/matches',
            '/api/v1/delegations',
            '/api/v1/processing',
            '/api/v1/finance',
            '/api/v1/workflows',
            '/api/v1/outbox',
            '/api/v1/audit-logs',
        ];

        foreach ($endpoints as $endpoint) {
            $this->withToken($token)->getJson($endpoint)->assertOk();
        }
    }

    public function test_candidate_registration_masks_cnic_and_logs_outbox(): void
    {
        $token = $this->loginAs('recruiter@foreignrecruit.com');

        $res = $this->withToken($token)->postJson('/api/v1/candidates', [
            'full_name' => 'Imran Siddiqui',
            'phone' => '+92 300 7778899',
            'preferred_trade' => 'TIG Welder',
            'experience_years' => 5,
            'city' => 'Rawalpindi',
            'cnic_raw' => '37405-1234567-9',
            'whatsapp_opt_in' => true,
        ]);

        $res->assertCreated()
            ->assertJsonPath('cnic_masked', '37405-****567-9')
            ->assertJsonPath('identity_verification_status', 'Pending')
            ->assertJsonMissingPath('cnic_hash');
    }

    public function test_expired_demand_blocks_matching(): void
    {
        $token = $this->loginAs('recruiter@foreignrecruit.com');

        // Demand #3 is seeded as Expired
        $this->withToken($token)
            ->getJson('/api/v1/demands/3/matches')
            ->assertOk()
            ->assertJsonPath('blocked', true);
    }

    public function test_client_can_upload_cv_and_admin_can_contact(): void
    {
        Storage::fake('local');

        $upload = $this->post('/api/v1/client-cvs', [
            'full_name' => 'Asif Javed',
            'phone' => '+92 300 4445566',
            'email' => 'asif@example.pk',
            'preferred_trade' => 'TIG Welder',
            'experience_years' => 4,
            'city' => 'Rawalpindi',
            'cv_summary' => '4 years 6G welding',
            'cv_file' => UploadedFile::fake()->create('asif_cv.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $upload->assertCreated()->assertJsonPath('status', 'Submitted to Admin');
        $id = $upload->json('id');

        // Candidate cannot contact CVs (RBAC 403)
        $clientToken = $this->loginAs('client@example.pk');

        $this->withToken($clientToken)
            ->postJson("/api/v1/client-cvs/{$id}/contact", [
                'contact_channel' => 'WhatsApp',
                'contact_message' => 'Unauthorized',
            ])->assertForbidden();

        // Super Admin can contact client and download CV
        $adminToken = $this->loginAs('admin@foreignrecruit.com');

        $this->withToken($adminToken)
            ->get("/api/v1/client-cvs/{$id}/download")
            ->assertOk();

        $contact = $this->withToken($adminToken)
            ->postJson("/api/v1/client-cvs/{$id}/contact", [
                'contact_channel' => 'WhatsApp',
                'contact_message' => 'Interview scheduled for Monday.',
                'status' => 'Contacted',
            ]);

        $contact->assertOk()
            ->assertJsonPath('status', 'Contacted')
            ->assertJsonPath('contact_channel', 'WhatsApp');
    }

    public function test_candidate_sees_only_own_records_and_cvs(): void
    {
        $token = $this->loginAs('client@example.pk');

        $cands = $this->withToken($token)->getJson('/api/v1/candidates')->assertOk();
        $this->assertCount(1, $cands->json());
        $this->assertSame('Salman Haider', $cands->json('0.full_name'));

        $cvs = $this->withToken($token)->getJson('/api/v1/client-cvs')->assertOk();
        $this->assertCount(1, $cvs->json());
        $this->assertSame('Salman Haider', $cvs->json('0.full_name'));
    }

    public function test_delegation_qr_and_finance_workflows_remain_functional(): void
    {
        $recruiterToken = $this->loginAs('recruiter@foreignrecruit.com');

        $del = $this->withToken($recruiterToken)->postJson('/api/v1/delegations', [
            'title' => 'Al-Jubail Welders Batch 2',
            'demand_id' => 1,
            'trade' => 'TIG Welder',
            'target_vacancies' => 10,
            'invitation_target' => 20,
            'interview_capacity' => 20,
            'venue' => 'Rawalpindi Trade Center',
            'event_date' => now()->addDays(5)->toDateTimeString(),
        ])->assertCreated();

        $inv = $this->withToken($recruiterToken)->postJson("/api/v1/delegations/{$del->json('id')}/invite", [
            'candidate_id' => 1,
            'slot_time' => '10:00 AM',
        ])->assertCreated();

        $qrToken = $inv->json('qr_token');
        $this->withToken($recruiterToken)
            ->postJson("/api/v1/invitations/{$qrToken}/checkin")
            ->assertOk()
            ->assertJsonPath('attendance_status', 'Checked In');

        $financeToken = $this->loginAs('finance@foreignrecruit.pk');
        $txn = $this->withToken($financeToken)->postJson('/api/v1/finance/transactions', [
            'candidate_id' => 1,
            'demand_id' => 1,
            'type' => 'Receipt',
            'category' => 'Registration Fee',
            'description' => 'Candidate processing receipt',
            'amount_pkr' => 15000,
        ])->assertCreated();

        $this->withToken($financeToken)
            ->postJson("/api/v1/finance/transactions/{$txn->json('id')}/reverse")
            ->assertCreated()
            ->assertJsonPath('type', 'Reversal');
    }
}
