<?php

namespace App\Services\Ocr;

class NullOcrFallbackService implements OcrExtractorInterface
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function extract(string $absolutePath, string $docType): OcrResult
    {
        return new OcrResult(
            available: false,
            succeeded: false,
            status: 'Unavailable',
            confidence: 0,
            rawText: '',
            extractedFields: [
                'ocr_available' => false,
                'engine' => 'none',
                'reason' => 'OCR engine is not configured or installed; queued for manual verification.',
            ],
            errorMessage: 'OCR engine unavailable.',
        );
    }
}
