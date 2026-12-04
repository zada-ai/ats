<?php

namespace App\Jobs;

use App\Models\CandidateDocument;
use App\Models\DocumentVerificationLog;
use App\Services\Ocr\OcrExtractorInterface;
use App\Services\Ocr\PassportMrzParser;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ProcessDocumentOcrJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public readonly int $documentId) {}

    public function handle(OcrExtractorInterface $ocr): void
    {
        $doc = CandidateDocument::with('candidate')->find($this->documentId);
        if (! $doc) {
            return;
        }

        $fromStatus = $doc->verification_status;

        if (! $doc->file_path || ! Storage::disk('local')->exists($doc->file_path)) {
            $doc->update([
                'ocr_status' => 'Unavailable',
                'ocr_confidence' => 0,
                'extracted_fields' => ['ocr_available' => false, 'reason' => 'No binary file present in private storage.'],
                'verification_status' => 'Pending',
            ]);

            return;
        }

        $absolutePath = Storage::disk('local')->path($doc->file_path);
        $result = $ocr->extract($absolutePath, $doc->doc_type);

        $mrzData = null;
        $crossCheck = null;
        if ($result->succeeded && str_contains(strtolower($doc->doc_type), 'passport')) {
            $mrzSource = $result->mrzRawText ?: $result->rawText;
            $mrzData = PassportMrzParser::parse($mrzSource) ?? PassportMrzParser::parse($result->rawText);
            if ($mrzData && $doc->candidate) {
                $crossCheck = PassportMrzParser::crossCheckCandidate($mrzData, $doc->candidate);
                $mrzData['cross_check'] = $crossCheck;
            }
        }

        // OCR must NEVER automatically mark a document as Officially Verified
        $newVerificationStatus = match (true) {
            ! $result->available => 'Pending',
            $result->status === 'Low Confidence' => 'Needs correction',
            $result->succeeded => 'OCR Extracted',
            default => 'Pending',
        };

        // Preserve raw OCR output for authorized staff review (never logged to audit/outbox)
        $fields = $result->extractedFields;
        if ($result->rawText !== '') {
            $fields['raw_ocr_text'] = mb_substr($result->rawText, 0, 1500);
        }
        if ($result->mrzRawText) {
            $fields['raw_mrz_text'] = mb_substr($result->mrzRawText, 0, 200);
        }
        if ($crossCheck !== null) {
            $fields['mrz_cross_check'] = $crossCheck;
        }

        $doc->update([
            'ocr_status' => $result->status,
            'ocr_confidence' => $result->confidence,
            'extracted_fields' => $fields,
            'mrz_data' => $mrzData,
            'verification_status' => $newVerificationStatus,
            'expiry_date' => $mrzData['expiry_date'] ?? $doc->expiry_date,
        ]);

        DocumentVerificationLog::create([
            'candidate_document_id' => $doc->id,
            'actor_id' => null,
            'actor_role' => 'OCR Pipeline',
            'from_status' => $fromStatus,
            'to_status' => $newVerificationStatus,
            'notes' => $result->available
                ? "OCR finished ({$result->status}, {$result->confidence}% confidence)"
                : 'OCR engine unavailable; routed to manual review.',
        ]);
    }
}
