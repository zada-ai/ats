<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateDocument;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CandidateController extends Controller
{
    private function resolveBearerUser(Request $request): ?User
    {
        $token = $request->bearerToken();
        return $token ? User::where('api_token', hash('sha256', $token))->first() : null;
    }

    public function index(Request $request)
    {
        $user = $this->resolveBearerUser($request);
        $query = Candidate::with(['documents', 'applications.demand']);

        if ($user && $user->role === 'Candidate') {
            $query->where(function ($q) use ($user) {
                $q->where('email', $user->email)
                  ->orWhere('full_name', $user->name);
            });
            return response()->json($query->latest()->get());
        }

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('candidate_code', 'like', "%{$search}%")
                  ->orWhere('preferred_trade', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($trade = $request->query('trade')) {
            $query->where('preferred_trade', $trade);
        }

        return response()->json($query->latest()->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:120',
            'father_name' => 'nullable|string|max:120',
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:120',
            'preferred_trade' => 'required|string|max:80',
            'experience_years' => 'required|integer|min:0|max:45',
            'city' => 'required|string|max:60',
            'cnic_raw' => 'required|string|min:13|max:20',
            'passport_no' => 'nullable|string|max:20',
            'skills' => 'nullable|array',
            'preferred_countries' => 'nullable|array',
            'language' => 'nullable|in:en,ur',
            'whatsapp_opt_in' => 'boolean',
        ]);

        $digits = preg_replace('/\D/', '', $validated['cnic_raw']);
        $maskedCnic = strlen($digits) >= 13
            ? substr($digits, 0, 5).'-****'.substr($digits, 9, 3).'-'.substr($digits, -1)
            : '37405-****000-1';

        $hash = hash('sha256', $digits ?: Str::random(12));
        if (Candidate::where('cnic_hash', $hash)->exists()) {
            return response()->json(['message' => 'Duplicate CNIC detected. Routed to deduplication review.'], 422);
        }

        $code = 'FR-CND-'.rand(1100, 9999);
        $passportMasked = ! empty($validated['passport_no'])
            ? 'PK****'.substr($validated['passport_no'], -4)
            : null;

        $candidate = Candidate::create([
            'candidate_code' => $code,
            'full_name' => $validated['full_name'],
            'father_name' => $validated['father_name'] ?? null,
            'phone' => substr($validated['phone'], 0, 7).'****'.substr($validated['phone'], -3),
            'email' => $validated['email'] ?? null,
            'preferred_trade' => $validated['preferred_trade'],
            'experience_years' => $validated['experience_years'],
            'preferred_countries' => $validated['preferred_countries'] ?? ['Saudi Arabia'],
            'city' => $validated['city'],
            'language' => $validated['language'] ?? 'en',
            'cnic_masked' => $maskedCnic,
            'cnic_hash' => $hash,
            'passport_no_masked' => $passportMasked,
            'passport_expiry' => now()->addYears(4)->format('Y-m-d'),
            'consent_version' => 'v2.1-2026',
            'consent_at' => now(),
            'whatsapp_opt_in' => $validated['whatsapp_opt_in'] ?? true,
            'status' => 'Submitted',
            'identity_verification_status' => 'Pending',
            'skills' => $validated['skills'] ?? [$validated['preferred_trade']],
            'certifications' => ['Valid Passport'],
            'cv_summary' => 'Self-registered via Candidate Mobile PWA.',
        ]);

        OutboxMessage::create([
            'event_id' => 'EVT-REG-'.strtoupper(Str::random(6)),
            'channel' => $candidate->whatsapp_opt_in ? 'WhatsApp' : 'Email',
            'category' => 'utility',
            'recipient_masked' => $candidate->phone,
            'template_name' => 'registration_receipt_'.$candidate->language,
            'payload_summary' => "Registration confirmed ({$candidate->candidate_code}). CNIC masked.",
            'status' => 'Delivered',
            'cost_pkr' => $candidate->whatsapp_opt_in ? 4.20 : 0.03,
            'provider_ref' => 'wamid.'.Str::random(10),
        ]);

        AuditLogger::log('Candidate Self-Service', 'Candidate', 'REGISTER_PROFILE', 'Candidate', $candidate->candidate_code, null, 'Submitted', 'Consent v2.1-2026 accepted');

        return response()->json($candidate->load(['documents', 'applications']), 201);
    }

    public function show(Candidate $candidate)
    {
        return response()->json($candidate->load(['documents', 'applications.demand.employer', 'invitations.delegation']));
    }

    public function uploadDocument(Request $request, Candidate $candidate)
    {
        $validated = $request->validate([
            'doc_type' => 'required|string|max:60',
            'file_name' => 'required|string|max:120',
            'simulate_blur' => 'boolean',
        ]);

        $blur = $validated['simulate_blur'] ?? false;
        $confidence = $blur ? 54 : rand(91, 98);
        $status = $blur ? 'Needs correction' : 'OCR extracted';

        $doc = CandidateDocument::create([
            'candidate_id' => $candidate->id,
            'doc_type' => $validated['doc_type'],
            'file_name' => $validated['file_name'],
            'file_hash' => hash('sha256', $validated['file_name'].now()->timestamp),
            'ocr_status' => $blur ? 'Low Confidence' : 'Extracted',
            'ocr_confidence' => $confidence,
            'extracted_fields' => [
                'name' => $candidate->full_name,
                'cnic_masked' => $candidate->cnic_masked,
                'ocr_engine' => 'PaddleOCR-Local-v2',
                'note' => $blur ? 'Image glare/blur detected; routed to manual review.' : 'Fields extracted; awaiting staff/official check.',
            ],
            'verification_status' => $status,
            'expiry_date' => now()->addYears(3)->format('Y-m-d'),
            'notes' => $blur ? 'Flagged by AT-02 quality gate (low confidence).' : null,
        ]);

        AuditLogger::log('OCR Pipeline', 'System', 'DOCUMENT_OCR', 'CandidateDocument', 'DOC-'.$doc->id, null, $status, "Confidence {$confidence}%");

        return response()->json($doc, 201);
    }

    public function reviewDocument(Request $request, CandidateDocument $document)
    {
        $validated = $request->validate([
            'verification_status' => 'required|in:Staff reviewed,Needs correction,Mismatch,Expired',
            'notes' => 'nullable|string|max:300',
            'reviewer_name' => 'nullable|string|max:80',
        ]);

        $old = $document->verification_status;
        $document->update([
            'verification_status' => $validated['verification_status'],
            'notes' => $validated['notes'] ?? $document->notes,
            'reviewer_name' => $validated['reviewer_name'] ?? 'Zainab Raza (Doc Officer)',
            'reviewed_at' => now(),
        ]);

        AuditLogger::log(
            $document->reviewer_name,
            'Document Officer',
            'REVIEW_DOCUMENT',
            'CandidateDocument',
            'DOC-'.$document->id,
            $old,
            $document->verification_status,
            $validated['notes'] ?? 'Staff review completed (not official issuer verification)'
        );

        return response()->json($document);
    }

    public function nadraCheck(Request $request, Candidate $candidate)
    {
        if (! $candidate->consent_at) {
            return response()->json(['message' => 'Candidate consent required before NADRA verification.'], 422);
        }

        $simulate = $request->input('simulate', 'success');
        $old = $candidate->identity_verification_status;

        if ($simulate === 'mismatch') {
            $newStatus = 'Mismatch';
            $ref = 'NADRA-SBX-ERR-'.rand(1000, 9999);
        } elseif ($simulate === 'unavailable') {
            $newStatus = 'Unavailable';
            $ref = 'NADRA-TIMEOUT-'.rand(1000, 9999);
        } else {
            $newStatus = 'Officially verified';
            $ref = 'NADRA-SBX-'.rand(100000, 999999);
        }

        $candidate->update([
            'identity_verification_status' => $newStatus,
            'nadra_ref' => $ref,
            'nadra_checked_at' => now(),
        ]);

        AuditLogger::log(
            'NADRA Sandbox Adapter',
            'Provider Adapter',
            'NADRA_VERISYS_CHECK',
            'Candidate',
            $candidate->candidate_code,
            $old,
            $newStatus,
            "Provider ref: {$ref} (Sandbox simulation)"
        );

        return response()->json($candidate->fresh('documents'));
    }
}
