<?php

namespace App\Services\Ocr;

class OcrResult
{
    public function __construct(
        public readonly bool $available,
        public readonly bool $succeeded,
        public readonly string $status,
        public readonly int $confidence,
        public readonly string $rawText,
        public readonly array $extractedFields = [],
        public readonly ?string $errorMessage = null,
        public readonly ?string $mrzRawText = null,
    ) {}
}
