<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\RegistrationOtp;
use App\Support\CnicHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SecurityAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_protected_endpoints_reject_unauthenticated_requests(): void
    {
        $protectedGet = [
            '/api/v1/auth/me',
            '/api/v1/dashboard',
            '/api/v1/candidates',
            '/api/v1/candidates/1',
            '/api/v1/demands/1/matches',
            '/api/v1/delegations',
            '/api/v1/processing',
            '/api/v1/finance',
            '/api/v1/workflows',
            '/api/v1/outbox',
            '/api/v1/audit-logs',
            '/api/v1/client-cvs',
            '/api/v1/client-cvs/1/download',
        ];

        foreach ($protectedGet as $endpoint) {
            $this->getJson($endpoint)->assertUnauthorized();
        }
    }

    public function test_logout_revokes_sanctum_token(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@foreignrecruit.com',
            'password' => 'demo1234',
        ])->assertOk();

        $token = $login->json('token');

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_expired_sanctum_token_is_rejected(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@foreignrecruit.com',
            'password' => 'demo1234',
        ])->assertOk();

        $token = $login->json('token');
        \Laravel\Sanctum\PersonalAccessToken::query()->update([
            'created_at' => now()->subMinutes(500),
        ]);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_public_otp_registration_anti_enumeration_and_identity_separation(): void
    {
        // Duplicate CNIC on seeded candidate must return generic 200 without leaking existence
        $existingCnic = '37405-1112233-1';
        $this->postJson('/api/v1/auth/candidate/register-otp', [
            'phone' => '+92 300 9998877',
            'cnic_raw' => $existingCnic,
        ])->assertOk()->assertJsonPath('message', 'If your details are eligible, a verification code has been dispatched.');

        // New candidate OTP request
        $newCnic = '37405-8877665-3';
        $phone = '+92 311 2233445';
        $this->postJson('/api/v1/auth/candidate/register-otp', [
            'phone' => $phone,
            'cnic_raw' => $newCnic,
        ])->assertOk();

        // Replace OTP hash with known test code to verify full registration flow
        $otpRow = RegistrationOtp::latest('id')->firstOrFail();
        $otpRow->update(['otp_hash' => Hash::make('654321')]);

        $reg = $this->postJson('/api/v1/auth/candidate/register', [
            'full_name' => 'Bilal Raza',
            'phone' => $phone,
            'email' => 'bilal.raza@example.pk',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'preferred_trade' => 'Pipe Fitter',
            'experience_years' => 4,
            'city' => 'Rawalpindi',
            'cnic_raw' => $newCnic,
            'otp' => '654321',
        ]);

        $reg->assertCreated()
            ->assertJsonPath('user.role', 'Candidate')
            ->assertJsonPath('candidate.identity_verification_status', 'Pending')
            ->assertJsonPath('candidate.identity_verified_at', null)
            ->assertJsonPath('candidate.identity_verified_by', null)
            ->assertJsonMissingPath('candidate.cnic_hash');

        $cand = Candidate::findOrFail($reg->json('candidate.id'));
        $this->assertNotNull($cand->account_contact_verified_at);
        $this->assertNotNull($cand->account_ownership_verified_at);
        $this->assertNull($cand->identity_verified_at);
        $this->assertSame(CnicHasher::VERSION_HMAC_SHA256, (int) $cand->cnic_hash_version);

        // OTP reuse must fail
        $this->postJson('/api/v1/auth/candidate/register', [
            'full_name' => 'Bilal Raza 2',
            'phone' => $phone,
            'email' => 'bilal.raza2@example.pk',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'preferred_trade' => 'Pipe Fitter',
            'experience_years' => 4,
            'city' => 'Rawalpindi',
            'cnic_raw' => '37405-8877665-5',
            'otp' => '654321',
        ])->assertStatus(422);
    }

    public function test_cnic_hasher_detects_legacy_v1_and_rotated_v2_and_fails_in_prod(): void
    {
        // Legacy v1 plain SHA-256 record created without HMAC
        $legacyCnic = '61101-4455667-7';
        Candidate::create([
            'candidate_code' => 'FR-CND-LEG1',
            'full_name' => 'Legacy Candidate',
            'phone' => '+92 300 0000001',
            'preferred_trade' => 'Electrician',
            'experience_years' => 3,
            'city' => 'Lahore',
            'cnic_masked' => CnicHasher::mask($legacyCnic),
            'cnic_hash' => hash('sha256', CnicHasher::normalize($legacyCnic)),
            'cnic_hash_version' => CnicHasher::VERSION_LEGACY_SHA256,
        ]);

        $this->assertNotNull(CnicHasher::findDuplicateCandidate($legacyCnic));

        // Key rotation: old HMAC key in previous_keys still detects v2 duplicate
        config(['ats.cnic_hmac_key' => 'old-hmac-key']);
        $rotatedCnic = '61101-9988771-3';
        $oldHash = CnicHasher::hash($rotatedCnic);
        Candidate::create([
            'candidate_code' => 'FR-CND-ROT1',
            'full_name' => 'Rotated Candidate',
            'phone' => '+92 300 0000002',
            'preferred_trade' => 'Electrician',
            'experience_years' => 3,
            'city' => 'Lahore',
            'cnic_masked' => CnicHasher::mask($rotatedCnic),
            'cnic_hash' => $oldHash,
            'cnic_hash_version' => CnicHasher::VERSION_HMAC_SHA256,
        ]);

        config([
            'ats.cnic_hmac_key' => 'new-hmac-key',
            'ats.cnic_hmac_previous_keys' => ['old-hmac-key'],
        ]);
        $this->assertNotNull(CnicHasher::findDuplicateCandidate($rotatedCnic));

        // Missing CNIC_HMAC_KEY in production must fail securely
        $this->app['env'] = 'production';
        config(['ats.cnic_hmac_key' => '']);
        $this->expectException(RuntimeException::class);
        CnicHasher::activeKey();
    }

    public function test_production_gates_demo_seeder_health_and_simulated_uploads(): void
    {
        $this->app['env'] = 'production';

        // Production health must advertise demo_mode = false
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('demo_mode', false);

        // Production uploadDocument must reject metadata-only / simulate_blur payloads
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'recruiter@foreignrecruit.com',
            'password' => 'demo1234',
        ])->assertOk()->json('token');

        $this->withToken($token)->postJson('/api/v1/candidates/1/documents', [
            'doc_type' => 'Passport',
            'file_name' => 'sim.pdf',
            'simulate_blur' => true,
        ])->assertUnprocessable();

        // Production DatabaseSeeder must never create demo1234 accounts
        \App\Models\User::query()->delete();
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();
        $this->assertSame(0, \App\Models\User::count());
        $this->assertSame(7, \Spatie\Permission\Models\Role::count());
    }

    public function test_sanctum_spa_stateful_cookie_login_and_logout(): void
    {
        $headers = [
            'Referer' => 'http://localhost:5173',
            'Origin' => 'http://localhost:5173',
        ];

        $this->withHeaders($headers)->get('/sanctum/csrf-cookie')->assertNoContent();

        $this->withHeaders($headers)->postJson('/api/v1/auth/login', [
            'email' => 'admin@foreignrecruit.com',
            'password' => 'demo1234',
        ])->assertOk()->assertJsonPath('user.role', 'Super Admin');

        // Authenticated via HttpOnly session cookie without Bearer header
        $this->withoutToken()
            ->withHeaders($headers)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('email', 'admin@foreignrecruit.com');

        $this->withoutToken()
            ->withHeaders($headers)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();
    }
}
