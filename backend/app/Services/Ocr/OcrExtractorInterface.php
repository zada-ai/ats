<?php

namespace App\Services\Ocr;

interface OcrExtractorInterface
{
    public function isAvailable(): bool;

    public function extract(string $absolutePath, string $docType): OcrResult;
}
