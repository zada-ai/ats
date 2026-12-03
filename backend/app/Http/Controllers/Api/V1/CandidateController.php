<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\NadraCheckRequest;
use App\Http\Requests\Api\V1\ReviewDocumentRequest;
use App\Http\Requests\Api\V1\StoreCandidateRequest;
use App\Http\Requests\Api\V1\UploadCandidateDocumentRequest;
use App\Models\Candidate;
use App\Models\CandidateDocument;
use App\Models\OutboxMessage;
use App\Services\AuditLogger;
use App\Support\CnicHasher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CandidateController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Candidate::class);
        $user = $request->user();

        $query = Candidate::with(['documents', 'applications.demand']);

        if ($user->hasRole('Candidate')) {
            $query->where('user_id', $user->id)
                  ->whereNotNull('account_ownership_verified_at');

            return response()->json($query->latest()->get());
        }

        if ($user->hasRole('Employer')) {
            if (! $user->employer_id || ! $user->employer_verified_at) {
                return response()->json([]);
            }

            $query->whereHas('applications', function ($appQ) use ($user) {
                $appQ->whereIn('status', ['Shortlisted', 'Interview Scheduled', 'Selected', 'Offer Issued', 'Visa', 'Protector', 'Ready for Deployment'])
                     ->whereHas('demand', fn ($demQ) => $demQ->where('employer_id', $user->employer_id));
            });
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

    public function store(StoreCandidateRequest $request)
    {
        $this->authorize('create', Candidate::class);
        $user = $request->user();
        $validated = $request->validated();

        if (CnicHasher::findDuplicateCandidate($validated['cnic_raw']) !== null) {
            return response()->json(['message' => 'Duplicate CNIC detected. Routed to deduplication review.'], 422);
        }

        $code = 'FR-CND-'.random_int(1100, 9999);
        $passportMasked = ! empty($validated['passport_no'])
            ? 'PK****'.substr($validated['passport_no'], -4)
            : null;

        $isCandidateSelf = $user->hasRole('Candidate');

        $candidate = Candidate::create([
            'user_id' => $isCandidateSelf ? $user->id : null,
            'candidate_code' => $code,
            'full_name' => $validated['full_name'],
            'father_name' => $validated['father_name'] ?? null,
            'phone' => substr($validated['phone'], 0, 7).'****'.substr($validated['phone'], -3),
            'email' => $validated['email'] ?? ($isCandidateSelf ? $user->email : null),
            'preferred_trade' => $validated['preferred_trade'],
            'experience_years' => $validated['experience_years'],
            'preferred_countries' => $validated['preferred_countries'] ?? ['Saudi Arabia'],
            'city' => $validated['city'],
            'language' => $validated['language'] ?? 'en',
            'cnic_masked' => CnicHasher::mask($validated['cnic_raw']),
            'cnic_hash' => CnicHasher::hash($validated['cnic_raw']),
            'cnic_hash_version' => CnicHasher::VERSION_HMAC_SHA256,
            'passport_no_masked' => $passportMasked,
            'passport_expiry' => now()->addYears(4)->format('Y-m-d'),
            'consent_version' => 'v2.1-2026',
            'consent_at' => now(),
            'whatsapp_opt_in' => $validated['whatsapp_opt_in'] ?? true,
            'account_contact_verified_at' => $isCandidateSelf ? now() : null,
            'account_ownership_verified_at' => $isCandidateSelf ? now() : null,
            'ownership_verified_by' => $isCandidateSelf ? null : $user->id,
            'status' => 'Submitted',
            'identity_verification_status' => 'Pending',
            'skills' => $validated['skills'] ?? [$validated['preferred_trade']],
            'certifications' => ['Valid Passport'],
            'cv_summary' => $isCandidateSelf ? 'Self-registered via Candidate Mobile PWA.' : 'Registered by staff.',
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

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'REGISTER_PROFILE',
            'Candidate',
            $candidate->candidate_code,
            null,
            'Submitted',
            'Consent v2.1-2026 accepted'
        );

        return response()->json($candidate->load(['documents', 'applications']), 201);
    }

    public function show(Candidate $candidate)
    {
        $this->authorize('view', $candidate);

        return response()->json($candidate->load(['documents', 'applications.demand.employer', 'invitations.delegation']));
    }

    public function uploadDocument(UploadCandidateDocumentRequest $request, Candidate $candidate)
    {
        $this->authorize('upload', [CandidateDocument::class, $candidate]);
        $user = $request->user();
        $validated = $request->validated();

        $filePath = null;
        $fileName = $validated['file_name'] ?? 'document.pdf';
        $fileHash = hash('sha256', $fileName.now()->timestamp);

        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $filePath = $file->store('candidate_documents/'.$candidate->id, 'local');
            $fileName = $file->getClientOriginalName();
            $fileHash = hash_file('sha256', $file->getRealPath());
        } elseif (app()->isProduction()) {
            return response()->json(['message' => 'A valid document file is required.'], 422);
        }

        $blur = ! app()->isProduction() && (bool) ($validated['simulate_blur'] ?? false);
        $confidence = $blur ? 54 : random_int(91, 98);
        $status = $blur ? 'Needs correction' : 'OCR extracted';

        $doc = CandidateDocument::create([
            'candidate_id' => $candidate->id,
            'doc_type' => $validated['doc_type'],
            'file_name' => $fileName,
            'file_path' => $filePath,
            'file_hash' => $fileHash,
            'ocr_status' => $blur ? 'Low Confidence' : 'Extracted',
            'ocr_confidence' => $confidence,
            'extracted_fields' => [
                'name' => $candidate->full_name,
                'cnic_masked' => $candidate->cnic_masked,
                'ocr_engine' => 'PaddleOCR-Local-v2',
                'note' => $blur ? 'Image glare/blur detected; routed to manual review.' : 'Fields extracted; awaiting staff/official check.',
            ],
            'verification_status' => $status,
            'expiry_date' => $validated['expiry_date'] ?? now()->addYears(3)->format('Y-m-d'),
            'notes' => $blur ? 'Flagged by AT-02 quality gate (low confidence).' : null,
        ]);

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'DOCUMENT_OCR',
            'CandidateDocument',
            'DOC-'.$doc->id,
            null,
            $status,
            "Confidence {$confidence}%"
        );

        return response()->json($doc, 201);
    }

    public function downloadDocument(Request $request, CandidateDocument $document)
    {
        $this->authorize('download', $document);
        $user = $request->user();

        if (! $document->file_path || ! Storage::disk('local')->exists($document->file_path)) {
            return response()->json([
                'message' => 'No binary file stored for this simulated/seeded document.',
                'document_id' => $document->id,
                'file_name' => $document->file_name,
            ], 404);
        }

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'DOWNLOAD_CANDIDATE_DOCUMENT',
            'CandidateDocument',
            'DOC-'.$document->id,
            $document->verification_status,
            $document->verification_status,
            "Downloaded {$document->file_name}"
        );

        return Storage::disk('local')->download($document->file_path, $document->file_name);
    }

    public function reviewDocument(ReviewDocumentRequest $request, CandidateDocument $document)
    {
        $validated = $request->validated();
        if ($validated['verification_status'] === 'Officially verified') {
            $this->authorize('approve', $document);
        } else {
            $this->authorize('review', $document);
        }

        $user = $request->user();
        $old = $document->verification_status;

        $document->update([
            'verification_status' => $validated['verification_status'],
            'notes' => $validated['notes'] ?? $document->notes,
            'reviewer_name' => $user->name,
            'reviewed_at' => now(),
        ]);

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'REVIEW_DOCUMENT',
            'CandidateDocument',
            'DOC-'.$document->id,
            $old,
            $document->verification_status,
            $validated['notes'] ?? 'Staff review completed'
        );

        return response()->json($document);
    }

    public function nadraCheck(NadraCheckRequest $request, Candidate $candidate)
    {
        $this->authorize('nadraCheck', $candidate);
        $user = $request->user();

        if (! $candidate->consent_at) {
            return response()->json(['message' => 'Candidate consent required before NADRA verification.'], 422);
        }

        $simulate = $request->validated()['simulate'];
        $old = $candidate->identity_verification_status;

        if ($simulate === 'mismatch') {
            $newStatus = 'Mismatch';
            $ref = 'NADRA-SBX-ERR-'.random_int(1000, 9999);
        } elseif ($simulate === 'unavailable') {
            $newStatus = 'Unavailable';
            $ref = 'NADRA-TIMEOUT-'.random_int(1000, 9999);
        } else {
            $newStatus = 'Officially verified';
            $ref = 'NADRA-SBX-'.random_int(100000, 999999);
        }

        $candidate->update([
            'identity_verification_status' => $newStatus,
            'nadra_ref' => $ref,
            'nadra_checked_at' => now(),
            'identity_verified_at' => $newStatus === 'Officially verified' ? now() : null,
            'identity_verified_by' => $newStatus === 'Officially verified' ? $user->id : null,
        ]);

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'NADRA_VERISYS_CHECK',
            'Candidate',
            $candidate->candidate_code,
            $old,
            $newStatus,
            "Provider ref: {$ref}"
        );

        return response()->json($candidate->fresh('documents'));
    }
}
