<?php

namespace App\Services\Ocr;

use Symfony\Component\Process\Process;

class LocalTesseractOcrService implements OcrExtractorInterface
{
    public function __construct(
        private readonly ImagePreprocessor $preprocessor = new ImagePreprocessor,
    ) {}

    public function isAvailable(): bool
    {
        $bin = (string) config('ats.ocr.tesseract_bin', 'tesseract');
        $proc = new Process([$bin, '--version']);
        $proc->setTimeout(5);
        try {
            $proc->run();

            return $proc->isSuccessful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function hasPoppler(): bool
    {
        $bin = (string) config('ats.ocr.pdftoppm_bin', 'pdftoppm');
        $proc = new Process([$bin, '-v']);
        $proc->setTimeout(5);
        try {
            $proc->run();

            return $proc->isSuccessful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function extract(string $absolutePath, string $docType): OcrResult
    {
        if (! $this->isAvailable()) {
            return new OcrResult(
                available: false,
                succeeded: false,
                status: 'Unavailable',
                confidence: 0,
                rawText: '',
                extractedFields: [
                    'ocr_available' => false,
                    'engine' => 'tesseract',
                    'reason' => 'Tesseract OCR binary is not installed or unavailable on this host.',
                ],
                errorMessage: 'OCR engine unavailable.',
            );
        }

        if (! is_file($absolutePath)) {
            return new OcrResult(
                available: true,
                succeeded: false,
                status: 'Failed',
                confidence: 0,
                rawText: '',
                extractedFields: ['ocr_available' => true, 'reason' => 'Document file not found in private storage.'],
                errorMessage: 'File missing.',
            );
        }

        $isPdf = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION)) === 'pdf';
        $maxPages = max(1, min(10, (int) config('ats.ocr.pdf_max_pages', 5)));
        $dpi = max(150, min(300, (int) config('ats.ocr.pdf_dpi', 200)));

        $tempFiles = [];
        $pageImages = [];

        try {
            if ($isPdf) {
                if (! $this->hasPoppler()) {
                    return new OcrResult(
                        available: false,
                        succeeded: false,
                        status: 'Unavailable',
                        confidence: 0,
                        rawText: '',
                        extractedFields: [
                            'ocr_available' => false,
                            'engine' => 'tesseract+poppler',
                            'reason' => 'Poppler (pdftoppm) is not installed to rasterize PDF documents.',
                        ],
                        errorMessage: 'Poppler pdftoppm unavailable for PDF.',
                    );
                }

                $prefix = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ocr_pdf_'.uniqid('', true);
                $pdfProc = new Process([
                    (string) config('ats.ocr.pdftoppm_bin', 'pdftoppm'),
                    '-png',
                    '-r', (string) $dpi,
                    '-f', '1',
                    '-l', (string) $maxPages,
                    $absolutePath,
                    $prefix,
                ]);
                $pdfProc->setTimeout(45);
                $pdfProc->run();

                $rasterized = glob($prefix.'-*.png') ?: [];
                natsort($rasterized);
                $rasterized = array_values(array_slice($rasterized, 0, $maxPages));
                $tempFiles = array_merge($tempFiles, $rasterized);

                if (! $pdfProc->isSuccessful() || $rasterized === []) {
                    return new OcrResult(
                        available: true,
                        succeeded: false,
                        status: 'Failed',
                        confidence: 0,
                        rawText: '',
                        extractedFields: ['ocr_available' => true, 'engine' => 'tesseract+poppler', 'reason' => 'PDF rasterization failed.'],
                        errorMessage: 'PDF rasterization failed.',
                    );
                }

                $pageImages = $rasterized;
            } else {
                $pageImages = [$absolutePath];
            }

            $bin = (string) config('ats.ocr.tesseract_bin', 'tesseract');
            $lang = (string) config('ats.ocr.language', 'eng');
            $isPassport = str_contains(strtolower($docType), 'passport');

            $pageTexts = [];
            $pageConfidences = [];
            $mrzRawText = null;
            $mrzConfidence = 0;
            $preprocessedUsed = false;
            $mrzCropUsed = false;

            foreach ($pageImages as $idx => $pageImg) {
                $prep = $this->preprocessor->preprocess($pageImg);
                if ($prep !== null) {
                    $preprocessedUsed = true;
                    $tempFiles[] = $prep;
                }
                $ocrInput = $prep ?? $pageImg;

                $proc = new Process([$bin, $ocrInput, 'stdout', '-l', $lang, '--psm', '6']);
                $proc->setTimeout(30);
                $proc->run();

                if ($proc->isSuccessful()) {
                    $txt = trim($proc->getOutput());
                    if ($txt !== '') {
                        $pageTexts[] = count($pageImages) > 1 ? "--- Page ".($idx + 1)." ---\n{$txt}" : $txt;
                    }
                }

                $tsvProc = new Process([$bin, $ocrInput, 'stdout', '-l', $lang, '--psm', '6', 'tsv']);
                $tsvProc->setTimeout(30);
                $tsvProc->run();
                if ($tsvProc->isSuccessful()) {
                    $c = $this->parseTsvConfidence($tsvProc->getOutput());
                    if ($c > 0) {
                        $pageConfidences[] = $c;
                    }
                }

                if ($isPassport && $mrzRawText === null) {
                    $mrzCrop = $this->preprocessor->cropMrzZone($ocrInput);
                    if ($mrzCrop !== null) {
                        $mrzCropUsed = true;
                        $tempFiles[] = $mrzCrop;
                    }
                    $mrzTarget = $mrzCrop ?? $ocrInput;

                    $mrzProc = new Process([
                        $bin, $mrzTarget, 'stdout', '-l', $lang, '--psm', '6',
                        '-c', 'tessedit_char_whitelist=ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789<',
                        '-c', 'load_system_dawg=0',
                        '-c', 'load_freq_dawg=0',
                    ]);
                    $mrzProc->setTimeout(30);
                    $mrzProc->run();
                    if ($mrzProc->isSuccessful() && trim($mrzProc->getOutput()) !== '') {
                        $mrzRawText = trim($mrzProc->getOutput());
                    }

                    $mrzTsv = new Process([
                        $bin, $mrzTarget, 'stdout', '-l', $lang, '--psm', '6',
                        '-c', 'tessedit_char_whitelist=ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789<',
                        '-c', 'load_system_dawg=0',
                        '-c', 'load_freq_dawg=0',
                        'tsv',
                    ]);
                    $mrzTsv->setTimeout(30);
                    $mrzTsv->run();
                    if ($mrzTsv->isSuccessful()) {
                        $mrzConfidence = max($mrzConfidence, $this->parseTsvConfidence($mrzTsv->getOutput()));
                    }
                }
            }

            $rawText = trim(implode("\n\n", $pageTexts));
            $avgConfidence = $pageConfidences !== []
                ? (int) round(array_sum($pageConfidences) / count($pageConfidences))
                : 0;

            if ($rawText === '' && ($mrzRawText === null || $mrzRawText === '')) {
                return new OcrResult(
                    available: true,
                    succeeded: false,
                    status: 'Low Confidence',
                    confidence: 0,
                    rawText: '',
                    extractedFields: [
                        'ocr_available' => true,
                        'engine' => $isPdf ? 'tesseract+poppler' : 'tesseract',
                        'pages_processed' => count($pageImages),
                        'preprocessed' => $preprocessedUsed,
                        'note' => 'No legible text detected.',
                    ],
                );
            }

            $effectiveConfidence = $mrzConfidence > 0 ? max($avgConfidence, $mrzConfidence) : $avgConfidence;
            $minConf = (int) config('ats.ocr.min_confidence', 75);
            $status = $effectiveConfidence >= $minConf ? 'Extracted' : 'Low Confidence';

            return new OcrResult(
                available: true,
                succeeded: true,
                status: $status,
                confidence: $effectiveConfidence,
                rawText: $rawText,
                extractedFields: [
                    'ocr_available' => true,
                    'engine' => $isPdf ? 'tesseract+poppler' : 'tesseract',
                    'language' => $lang,
                    'pages_processed' => count($pageImages),
                    'pdf_page_limit' => $isPdf ? $maxPages : null,
                    'preprocessed' => $preprocessedUsed,
                    'mrz_crop_used' => $mrzCropUsed,
                    'doc_type' => $docType,
                    'line_count' => count(array_filter(explode("\n", $rawText))),
                ],
                mrzRawText: $mrzRawText,
            );
        } finally {
            foreach ($tempFiles as $tmp) {
                if ($tmp && is_file($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    private function parseTsvConfidence(string $tsv): int
    {
        $lines = explode("\n", trim($tsv));
        $scores = [];
        foreach ($lines as $i => $line) {
            if ($i === 0) {
                continue;
            }
            $cols = explode("\t", $line);
            if (count($cols) >= 12 && is_numeric($cols[10]) && (int) $cols[10] >= 0) {
                $word = trim((string) $cols[11]);
                if ($word === '' || preg_match('/^[<K]{3,}$/', $word) || str_contains($word, '<<')) {
                    continue;
                }
                $scores[] = (int) $cols[10];
            }
        }

        if ($scores === []) {
            return 0;
        }

        return (int) round(array_sum($scores) / count($scores));
    }
}
