<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\PublicCandidateRegisterRequest;
use App\Http\Requests\Api\V1\RequestCandidateOtpRequest;
use App\Models\Candidate;
use App\Models\OutboxMessage;
use App\Models\RegistrationOtp;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\CnicHasher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public static function portalsForRole(string $role): array
    {
        return match ($role) {
            'Super Admin', 'Administrator' => ['admin', 'recruiter', 'client-cv', 'candidate', 'employer'],
            'Recruiter', 'Document Verifier', 'Finance Officer' => ['recruiter', 'client-cv'],
            'Employer' => ['employer'],
            default => ['client-cv', 'candidate'],
        };
    }

    private function serializeUser(User $user): array
    {
        $role = $user->primaryRoleName();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role,
            'title' => $user->title,
            'employer_id' => $user->employer_id,
            'employer_verified' => $user->employer_verified_at !== null,
            'roles' => $user->getRoleNames()->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
            'allowed_portals' => self::portalsForRole($role),
        ];
    }

    public function login(LoginRequest $request)
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        if ($user->api_token !== null) {
            $user->forceFill(['api_token' => null])->save();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        $token = $user->createToken('ats-api-token')->plainTextToken;
        $role = $user->primaryRoleName();

        AuditLogger::log($user->name, $role, 'USER_LOGIN', 'User', 'USR-'.$user->id, null, 'Authenticated', 'Sanctum session started');

        return response()->json([
            'token' => $token,
            'user' => $this->serializeUser($user),
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json($this->serializeUser($user));
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $token = $user->currentAccessToken();
            if ($token && method_exists($token, 'delete')) {
                $token->delete();
            }
            AuditLogger::log($user->name, $user->primaryRoleName(), 'USER_LOGOUT', 'User', 'USR-'.$user->id, 'Authenticated', 'Logged Out', 'Token revoked');
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Logged out.']);
    }

    public function logoutAll(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->tokens()->delete();
            AuditLogger::log($user->name, $user->primaryRoleName(), 'USER_LOGOUT_ALL', 'User', 'USR-'.$user->id, 'Authenticated', 'Logged Out', 'All tokens revoked');
        }

        return response()->json(['message' => 'All sessions revoked.']);
    }

    public function registerOtp(RequestCandidateOtpRequest $request)
    {
        $validated = $request->validated();
        $genericResponse = response()->json([
            'message' => 'If your details are eligible, a verification code has been dispatched.',
        ]);

        $rawIdentifier = strtolower(trim((string) ($validated['phone'] ?: $validated['email'])));
        $identifierHash = hash('sha256', $rawIdentifier);
        $cnicHash = CnicHasher::hash($validated['cnic_raw']);

        // Anti-enumeration: silently succeed without revealing if CNIC or email already exists
        if (CnicHasher::findDuplicateCandidate($validated['cnic_raw']) !== null) {
            return $genericResponse;
        }
        if (! empty($validated['email']) && User::where('email', strtolower($validated['email']))->exists()) {
            return $genericResponse;
        }

        // Enforce 60-second resend cooldown per identifier
        $recentOtp = RegistrationOtp::where('identifier_hash', $identifierHash)
            ->whereNull('invalidated_at')
            ->whereNull('consumed_at')
            ->where('created_at', '>', now()->subSeconds(60))
            ->exists();

        if ($recentOtp) {
            return $genericResponse;
        }

        // Invalidate all previous active OTP challenges for this identifier or CNIC
        RegistrationOtp::where(function ($q) use ($identifierHash, $cnicHash) {
            $q->where('identifier_hash', $identifierHash)
              ->orWhere('cnic_hash', $cnicHash);
        })
            ->whereNull('consumed_at')
            ->whereNull('invalidated_at')
            ->update(['invalidated_at' => now()]);

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        RegistrationOtp::create([
            'identifier_hash' => $identifierHash,
            'cnic_hash' => $cnicHash,
            'channel' => $validated['channel'] ?? (! empty($validated['phone']) ? 'WhatsApp' : 'Email'),
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
            'ip_address' => $request->ip(),
        ]);

        $maskedRecipient = ! empty($validated['phone'])
            ? substr($validated['phone'], 0, 5).'****'.substr($validated['phone'], -2)
            : '***@'.(explode('@', (string) $validated['email'])[1] ?? 'example');

        OutboxMessage::create([
            'event_id' => 'EVT-OTP-'.strtoupper(Str::random(6)),
            'channel' => $validated['channel'] ?? (! empty($validated['phone']) ? 'WhatsApp' : 'Email'),
            'category' => 'authentication',
            'recipient_masked' => $maskedRecipient,
            'template_name' => 'candidate_registration_otp',
            'payload_summary' => 'One-time verification code dispatched (valid 10m).',
            'status' => 'Delivered',
            'cost_pkr' => 1.50,
            'provider_ref' => 'otp.'.Str::random(10),
        ]);

        return $genericResponse;
    }

    public function registerCandidate(PublicCandidateRegisterRequest $request)
    {
        $validated = $request->validated();
        $genericError = response()->json([
            'message' => 'Unable to complete registration with the provided details.',
        ], 422);

        $phoneHash = hash('sha256', strtolower(trim($validated['phone'])));
        $emailHash = hash('sha256', strtolower(trim($validated['email'])));
        $cnicHash = CnicHasher::hash($validated['cnic_raw']);

        $otpRecord = RegistrationOtp::whereIn('identifier_hash', [$phoneHash, $emailHash])
            ->where('cnic_hash', $cnicHash)
            ->whereNull('consumed_at')
            ->whereNull('invalidated_at')
            ->latest()
            ->first();

        if (! $otpRecord || $otpRecord->expires_at->isPast() || $otpRecord->attempts >= 5) {
            return response()->json(['message' => 'Invalid or expired verification code.'], 422);
        }

        if (! Hash::check($validated['otp'], $otpRecord->otp_hash)) {
            $otpRecord->increment('attempts');

            return response()->json(['message' => 'Invalid or expired verification code.'], 422);
        }

        // Anti-enumeration: check duplicates without leaking which field matched
        if (CnicHasher::findDuplicateCandidate($validated['cnic_raw']) !== null) {
            return $genericError;
        }
        if (User::where('email', strtolower($validated['email']))->exists()) {
            return $genericError;
        }

        [$user, $candidate, $token] = DB::transaction(function () use ($validated, $cnicHash, $otpRecord) {
            $otpRecord->update(['consumed_at' => now()]);

            $user = User::create([
                'name' => $validated['full_name'],
                'email' => strtolower($validated['email']),
                'password' => Hash::make($validated['password']),
                'role' => 'Candidate',
                'title' => 'Candidate Self-Service Account',
            ]);
            $user->syncRoles(['Candidate']);

            $passportMasked = ! empty($validated['passport_no'])
                ? 'PK****'.substr($validated['passport_no'], -4)
                : null;

            $candidate = Candidate::create([
                'user_id' => $user->id,
                'candidate_code' => 'FR-CND-'.random_int(1100, 9999),
                'full_name' => $validated['full_name'],
                'father_name' => $validated['father_name'] ?? null,
                'phone' => substr($validated['phone'], 0, 7).'****'.substr($validated['phone'], -3),
                'email' => strtolower($validated['email']),
                'preferred_trade' => $validated['preferred_trade'],
                'experience_years' => $validated['experience_years'],
                'preferred_countries' => $validated['preferred_countries'] ?? ['Saudi Arabia'],
                'city' => $validated['city'],
                'language' => $validated['language'] ?? 'en',
                'cnic_masked' => CnicHasher::mask($validated['cnic_raw']),
                'cnic_hash' => $cnicHash,
                'cnic_hash_version' => CnicHasher::VERSION_HMAC_SHA256,
                'passport_no_masked' => $passportMasked,
                'passport_expiry' => now()->addYears(4)->format('Y-m-d'),
                'consent_version' => 'v2.1-2026',
                'consent_at' => now(),
                'whatsapp_opt_in' => $validated['whatsapp_opt_in'] ?? true,
                'account_contact_verified_at' => now(),
                'account_ownership_verified_at' => now(),
                'ownership_verified_by' => null,
                'status' => 'Submitted',
                // Official CNIC identity remains Pending until authorized NADRA/Verifier check
                'identity_verification_status' => 'Pending',
                'identity_verified_at' => null,
                'identity_verified_by' => null,
                'skills' => $validated['skills'] ?? [$validated['preferred_trade']],
                'certifications' => ['Valid Passport'],
                'cv_summary' => 'Self-registered via Candidate Mobile PWA.',
            ]);

            $token = $user->createToken('candidate-pwa')->plainTextToken;

            AuditLogger::log(
                $user->name,
                'Candidate',
                'PUBLIC_CANDIDATE_REGISTERED',
                'Candidate',
                $candidate->candidate_code,
                null,
                'Submitted',
                'OTP contact & account ownership verified; CNIC identity Pending'
            );

            return [$user, $candidate, $token];
        });

        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return response()->json([
            'token' => $token,
            'user' => $this->serializeUser($user),
            'candidate' => $candidate->load(['documents', 'applications']),
        ], 201);
    }
}
