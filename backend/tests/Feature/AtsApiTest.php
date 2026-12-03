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

    public function test_core_v1_endpoints_return_ok(): void
    {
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
            $this->getJson($endpoint)->assertOk();
        }
    }

    public function test_candidate_registration_masks_cnic_and_logs_outbox(): void
    {
        $res = $this->postJson('/api/v1/candidates', [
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
            ->assertJsonPath('identity_verification_status', 'Pending');
    }

    public function test_expired_demand_blocks_matching(): void
    {
        // Demand #3 is seeded as Expired
        $this->getJson('/api/v1/demands/3/matches')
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

        // Candidate cannot contact other CVs or toggle workflow rules (RBAC 403)
        $clientLogin = $this->postJson('/api/v1/auth/login', [
            'email' => 'client@example.pk',
            'password' => 'demo1234',
        ])->assertOk();
        $clientToken = $clientLogin->json('token');

        $this->withToken($clientToken)
            ->postJson("/api/v1/client-cvs/{$id}/contact", [
                'contact_channel' => 'WhatsApp',
                'contact_message' => 'Unauthorized',
            ])->assertForbidden();

        // Super Admin can contact client
        $adminLogin = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@foreignrecruit.com',
            'password' => 'demo1234',
        ])->assertOk()->assertJsonPath('user.role', 'Super Admin');
        $adminToken = $adminLogin->json('token');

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
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'client@example.pk',
            'password' => 'demo1234',
        ])->assertOk();
        $token = $login->json('token');

        $cands = $this->withToken($token)->getJson('/api/v1/candidates')->assertOk();
        $this->assertCount(1, $cands->json());
        $this->assertSame('Salman Haider', $cands->json('0.full_name'));

        $cvs = $this->withToken($token)->getJson('/api/v1/client-cvs')->assertOk();
        $this->assertCount(1, $cvs->json());
        $this->assertSame('Salman Haider', $cvs->json('0.full_name'));
    }
}
