<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AssignVerifierRequest;
use App\Http\Requests\Api\V1\NadraCheckRequest;
use App\Http\Requests\Api\V1\ReviewDocumentRequest;
use App\Http\Requests\Api\V1\StoreCandidateRequest;
use App\Http\Requests\Api\V1\UploadCandidateDocumentRequest;
use App\Jobs\ProcessDocumentOcrJob;
use App\Models\Candidate;
use App\Models\CandidateDocument;
use App\Models\DocumentVerificationLog;
use App\Services\AuditLogger;
use App\Services\Notifications\NotificationDispatcher;
use App\Support\CnicHasher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CandidateController extends Controller
{
    public const CHECKLIST_TYPES = [
        ['doc_type' => 'CNIC Front', 'required' => true],
        ['doc_type' => 'CNIC Back', 'required' => true],
        ['doc_type' => 'Passport', 'required' => true],
        ['doc_type' => 'Educational Certificate', 'required' => false],
        ['doc_type' => 'Experience Certificate', 'required' => false],
        ['doc_type' => 'Police Clearance', 'required' => true],
    ];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Candidate::class);
        $user = $request->user();
        $isScopedVerifier = $this->isScopedVerifier($user);

        $query = Candidate::with([
            'documents' => function ($q) use ($isScopedVerifier, $user) {
                $q->where('is_current', true);
                if ($isScopedVerifier) {
                    $q->where('assigned_verifier_id', $user->id);
                }
            },
            'applications.demand',
        ]);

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

    public function store(StoreCandidateRequest $request, NotificationDispatcher $dispatcher)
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

        $dispatcher->queueCandidateNotification(
            $candidate,
            'registration_receipt_'.$candidate->language,
            "Registration confirmed ({$candidate->candidate_code}). CNIC masked."
        );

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

    public function show(Request $request, Candidate $candidate)
    {
        $this->authorize('view', $candidate);
        $user = $request->user();
        $isScopedVerifier = $this->isScopedVerifier($user);

        return response()->json($candidate->load([
            'documents' => function ($q) use ($isScopedVerifier, $user) {
                $q->where('is_current', true)->with('verificationLogs');
                if ($isScopedVerifier) {
                    $q->where('assigned_verifier_id', $user->id);
                }
            },
            'applications.demand.employer',
            'invitations.delegation',
        ]));
    }

    public function documentChecklist(Request $request, Candidate $candidate)
    {
        $this->authorize('view', $candidate);
        $user = $request->user();

        $docsQuery = $candidate->documents()->orderByDesc('version');
        if ($this->isScopedVerifier($user)) {
            $docsQuery->where('assigned_verifier_id', $user->id);
        }
        $docs = $docsQuery->get();
        $today = now()->startOfDay();

        $checklist = collect(self::CHECKLIST_TYPES)->map(function (array $slot) use ($docs, $today) {
            $matching = $docs->where('doc_type', $slot['doc_type']);
            $current = $matching->firstWhere('is_current', true) ?? $matching->first();

            $expiryAlert = 'none';
            if ($current?->expiry_date) {
                $days = (int) $today->diffInDays($current->expiry_date, false);
                if ($days < 0) {
                    $expiryAlert = 'expired';
                } elseif ($days <= 30) {
                    $expiryAlert = 'expiring_30';
                } elseif ($days <= 60) {
                    $expiryAlert = 'expiring_60';
                } elseif ($days <= 90) {
                    $expiryAlert = 'expiring_90';
                } else {
                    $expiryAlert = 'valid';
                }
            }

            return [
                'doc_type' => $slot['doc_type'],
                'required' => $slot['required'],
                'uploaded' => $current !== null,
                'version_count' => $matching->count(),
                'expiry_alert' => $expiryAlert,
                'document' => $current,
            ];
        });

        return response()->json([
            'candidate_id' => $candidate->id,
            'checklist' => $checklist->values(),
            'all_current_documents' => $docs->where('is_current', true)->values(),
        ]);
    }

    public function documentVersions(CandidateDocument $document)
    {
        $this->authorize('view', $document);

        $rootId = $document->parent_document_id ?? $document->id;

        $versions = CandidateDocument::with('verificationLogs')
            ->where(fn ($q) => $q->where('id', $rootId)->orWhere('parent_document_id', $rootId))
            ->orderByDesc('version')
            ->get();

        return response()->json($versions);
    }

    public function uploadDocument(UploadCandidateDocumentRequest $request, Candidate $candidate)
    {
        $this->authorize('upload', [CandidateDocument::class, $candidate]);
        $user = $request->user();
        $validated = $request->validated();

        $filePath = null;
        $safeFileName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($validated['file_name'] ?? 'document.pdf'));
        $fileHash = hash('sha256', $safeFileName.now()->timestamp);
        $mimeType = null;
        $fileSizeKb = null;
        $hasRealFile = $request->hasFile('document_file');

        if ($hasRealFile) {
            $file = $request->file('document_file');
            $detectedMime = (string) $file->getMimeType();
            if (! in_array($detectedMime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
                return response()->json(['message' => 'Invalid file MIME content.'], 422);
            }

            $safeFileName = preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
            $filePath = $file->store('candidate_documents/'.$candidate->id, 'local');
            $fileHash = hash_file('sha256', $file->getRealPath());
            $mimeType = $detectedMime;
            $fileSizeKb = max(1, (int) round($file->getSize() / 1024));
        } elseif (app()->isProduction()) {
            return response()->json(['message' => 'A valid document file is required.'], 422);
        }

        $doc = DB::transaction(function () use ($candidate, $validated, $safeFileName, $filePath, $fileHash, $mimeType, $fileSizeKb, $hasRealFile, $user) {
            $previous = CandidateDocument::where('candidate_id', $candidate->id)
                ->where('doc_type', $validated['doc_type'])
                ->where('is_current', true)
                ->latest('version')
                ->first();

            if ($previous) {
                $previous->update(['is_current' => false]);
            }

            $parentId = $previous ? ($previous->parent_document_id ?? $previous->id) : null;
            $version = $previous ? ($previous->version + 1) : 1;

            $created = CandidateDocument::create([
                'candidate_id' => $candidate->id,
                'parent_document_id' => $parentId,
                'version' => $version,
                'is_current' => true,
                'doc_type' => $validated['doc_type'],
                'file_name' => $safeFileName,
                'file_path' => $filePath,
                'file_hash' => $fileHash,
                'mime_type' => $mimeType,
                'file_size_kb' => $fileSizeKb,
                'ocr_status' => $hasRealFile ? 'Queued' : 'Unavailable',
                'ocr_confidence' => 0,
                'extracted_fields' => $hasRealFile
                    ? ['status' => 'Queued for OCR processing']
                    : ['ocr_available' => false, 'reason' => 'No binary file uploaded (metadata-only non-prod submission).'],
                'metadata' => $validated['metadata'] ?? null,
                'verification_status' => $hasRealFile ? 'OCR Processing' : 'Pending',
                'issue_date' => $validated['issue_date'] ?? null,
                'expiry_date' => $validated['expiry_date'] ?? null,
            ]);

            DocumentVerificationLog::create([
                'candidate_document_id' => $created->id,
                'actor_id' => $user->id,
                'actor_role' => $user->primaryRoleName(),
                'from_status' => null,
                'to_status' => $created->verification_status,
                'notes' => "Uploaded version v{$version} ({$safeFileName})",
            ]);

            return $created;
        });

        if ($hasRealFile) {
            ProcessDocumentOcrJob::dispatch($doc->id);
        }

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'UPLOAD_DOCUMENT',
            'CandidateDocument',
            'DOC-'.$doc->id,
            null,
            $doc->fresh()->verification_status,
            "v{$doc->version} {$doc->doc_type}"
        );

        return response()->json($doc->fresh('verificationLogs'), 201);
    }

    public function downloadDocument(Request $request, CandidateDocument $document)
    {
        $this->authorize('download', $document);
        $user = $request->user();

        if (! $document->file_path || ! Storage::disk('local')->exists($document->file_path)) {
            return response()->json([
                'message' => 'No binary file stored for this seeded document.',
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

    public function assignVerifier(AssignVerifierRequest $request, CandidateDocument $document)
    {
        $user = $request->user();
        if (! $user->hasAnyRole(['Super Admin', 'Administrator', 'Recruiter'])) {
            abort(403, 'Unauthorized to assign document verifiers.');
        }

        $verifierId = $request->validated()['assigned_verifier_id'];
        $document->update(['assigned_verifier_id' => $verifierId]);

        DocumentVerificationLog::create([
            'candidate_document_id' => $document->id,
            'actor_id' => $user->id,
            'actor_role' => $user->primaryRoleName(),
            'from_status' => $document->verification_status,
            'to_status' => $document->verification_status,
            'notes' => "Assigned to verifier ID {$verifierId}",
        ]);

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'ASSIGN_DOCUMENT_VERIFIER',
            'CandidateDocument',
            'DOC-'.$document->id,
            null,
            "Verifier #{$verifierId}",
            'Document assigned for verification'
        );

        return response()->json($document->fresh(['assignedVerifier:id,name,email', 'verificationLogs']));
    }

    public function reviewDocument(
        ReviewDocumentRequest $request,
        CandidateDocument $document,
        NotificationDispatcher $dispatcher,
    ) {
        $validated = $request->validated();
        $targetStatus = $validated['verification_status'];

        if (in_array($targetStatus, ['Officially verified', 'Rejected'], true)) {
            $this->authorize('approve', $document);
        } else {
            $this->authorize('review', $document);
        }

        $user = $request->user();
        $old = $document->verification_status;

        $document->update([
            'verification_status' => $targetStatus,
            'notes' => $validated['notes'] ?? $document->notes,
            'rejection_reason' => $targetStatus === 'Rejected' ? $validated['rejection_reason'] : $document->rejection_reason,
            'correction_requested_at' => $targetStatus === 'Needs correction' ? now() : $document->correction_requested_at,
            'reviewer_name' => $user->name,
            'reviewed_at' => now(),
        ]);

        DocumentVerificationLog::create([
            'candidate_document_id' => $document->id,
            'actor_id' => $user->id,
            'actor_role' => $user->primaryRoleName(),
            'from_status' => $old,
            'to_status' => $targetStatus,
            'notes' => $validated['rejection_reason'] ?? $validated['notes'] ?? 'Review status updated',
        ]);

        if ($document->candidate && in_array($targetStatus, ['Officially verified', 'Needs correction', 'Rejected'], true)) {
            $msgText = match ($targetStatus) {
                'Officially verified' => "Your {$document->doc_type} has been officially verified.",
                'Needs correction' => "Correction requested for your {$document->doc_type}: ".($validated['notes'] ?? 'Please upload a clear copy.'),
                'Rejected' => "Your {$document->doc_type} was rejected: ".($validated['rejection_reason'] ?? 'See portal for details.'),
            };
            $dispatcher->queueCandidateNotification($document->candidate, 'document_status_update', $msgText);
        }

        AuditLogger::log(
            $user->name,
            $user->primaryRoleName(),
            'REVIEW_DOCUMENT',
            'CandidateDocument',
            'DOC-'.$document->id,
            $old,
            $targetStatus,
            $validated['rejection_reason'] ?? $validated['notes'] ?? 'Staff review completed'
        );

        return response()->json($document->fresh('verificationLogs'));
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

    private function isScopedVerifier($user): bool
    {
        return $user->hasRole('Document Verifier') && ! $user->hasAnyRole(['Super Admin', 'Administrator']);
    }
}
