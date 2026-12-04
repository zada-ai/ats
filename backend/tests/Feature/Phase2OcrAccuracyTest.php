<?php

namespace Tests\Feature;

use App\Jobs\ProcessDocumentOcrJob;
use App\Models\Candidate;
use App\Models\CandidateDocument;
use App\Services\Ocr\LocalTesseractOcrService;
use App\Services\Ocr\PassportMrzParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2OcrAccuracyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeValidTd3Lines(string $pNum = 'AB1234567', string $dob = '920514', string $exp = '300820'): array
    {
        $l1 = 'P<PAKHAIDER<<SALMAN<<<<<<<<<<<<<<<<<<<<<<<<<';
        $pChk = PassportMrzParser::computeCheckDigit($pNum);
        $dobChk = PassportMrzParser::computeCheckDigit($dob);
        $expChk = PassportMrzParser::computeCheckDigit($exp);
        $personal = '<<<<<<<<<<<<<<';
        $persChk = '0';
        $compChk = PassportMrzParser::computeCheckDigit($pNum.$pChk.$dob.$dobChk.$exp.$expChk.$personal.$persChk);
        $l2 = $pNum.$pChk.'PAK'.$dob.$dobChk.'M'.$exp.$expChk.$personal.$persChk.$compChk;

        return [$l1, $l2];
    }

    public function test_mrz_parser_multiple_synthetic_fixtures_and_safe_confusion_audit(): void
    {
        [$l1, $l2] = $this->makeValidTd3Lines('CD9876543', '880101', '321231');

        // 1. Exact valid TD3
        $valid = PassportMrzParser::parse($l1."\n".$l2);
        $this->assertNotNull($valid);
        $this->assertTrue($valid['all_checks_valid']);
        $this->assertSame([], $valid['ocr_numeric_normalizations']);

        // 2. Numeric-position OCR confusion (0->O, 1->I) is normalized AND recorded in audit field
        $l2Confused = $l2;
        $l2Confused[15] = 'O'; // DOB '880101' -> '88O101'
        $l2Confused[16] = 'I'; // '88O101' -> '88OI01'
        $confused = PassportMrzParser::parse($l1."\n".$l2Confused);
        $this->assertNotNull($confused);
        $this->assertTrue($confused['all_checks_valid']);
        $this->assertNotEmpty($confused['ocr_numeric_normalizations']);

        // 3. Invalid composite check digit must fail
        $l2BadComp = $l2;
        $l2BadComp[43] = $l2[43] === '9' ? '0' : '9';
        $badComp = PassportMrzParser::parse($l1."\n".$l2BadComp);
        $this->assertNotNull($badComp);
        $this->assertFalse($badComp['checks']['composite']);
        $this->assertFalse($badComp['all_checks_valid']);

        // 4. Expired passport flagged in cross-check
        [$l1Exp, $l2Exp] = $this->makeValidTd3Lines('EF1122334', '900101', '200101');
        $expParsed = PassportMrzParser::parse($l1Exp."\n".$l2Exp);
        $cand = Candidate::where('full_name', 'Salman Haider')->firstOrFail();
        $cross = PassportMrzParser::crossCheckCandidate($expParsed, $cand);
        $this->assertTrue($cross['is_expired']);
    }

    public function test_real_tesseract_preprocessing_on_high_quality_rotated_blurred_and_blank_images(): void
    {
        $ocr = new LocalTesseractOcrService;
        if (! $ocr->isAvailable() || ! extension_loaded('gd')) {
            $this->markTestSkipped('Tesseract binary or GD extension not available.');
        }

        Storage::fake('local');
        $cand = Candidate::where('full_name', 'Salman Haider')->firstOrFail();
        [$l1, $l2] = $this->makeValidTd3Lines();
        $font = 'C:/Windows/Fonts/consola.ttf';

        // 1. High-quality passport PNG (MRZ in bottom 32% band)
        $hqPath = Storage::disk('local')->path('candidate_documents/'.$cand->id.'/hq_passport.png');
        @mkdir(dirname($hqPath), 0777, true);
        $im = imagecreatetruecolor(1200, 700);
        $white = imagecolorallocate($im, 255, 255, 255);
        $black = imagecolorallocate($im, 0, 0, 0);
        imagefilledrectangle($im, 0, 0, 1200, 700, $white);
        if (file_exists($font)) {
            imagettftext($im, 26, 0, 60, 110, $black, $font, 'ISLAMIC REPUBLIC OF PAKISTAN');
            imagettftext($im, 20, 0, 60, 180, $black, $font, 'PASSPORT NO: AB1234567');
            imagettftext($im, 22, 0, 40, 520, $black, $font, $l1);
            imagettftext($im, 22, 0, 40, 590, $black, $font, $l2);
        }
        imagepng($im, $hqPath);
        imagedestroy($im);

        $hqDoc = CandidateDocument::create([
            'candidate_id' => $cand->id,
            'doc_type' => 'Passport',
            'file_name' => 'hq_passport.png',
            'file_path' => 'candidate_documents/'.$cand->id.'/hq_passport.png',
            'file_hash' => 'hq1',
            'verification_status' => 'OCR Processing',
            'is_current' => true,
            'version' => 1,
        ]);

        ProcessDocumentOcrJob::dispatchSync($hqDoc->id);
        $hqDoc->refresh();
        $this->assertTrue($hqDoc->extracted_fields['preprocessed'] ?? false);
        $this->assertTrue($hqDoc->extracted_fields['mrz_crop_used'] ?? false);
        $this->assertGreaterThanOrEqual(75, $hqDoc->ocr_confidence);
        $this->assertSame('OCR Extracted', $hqDoc->verification_status);
        $this->assertNotSame('Officially verified', $hqDoc->verification_status);
        $this->assertArrayHasKey('raw_ocr_text', $hqDoc->extracted_fields);

        // 2. Rotated (3 degrees) passport PNG -> deskewed and extracted
        $rotPath = Storage::disk('local')->path('candidate_documents/'.$cand->id.'/rot_passport.png');
        $src = imagecreatefrompng($hqPath);
        $bg = imagecolorallocate($src, 255, 255, 255);
        $rot = imagerotate($src, 3, $bg);
        imagepng($rot, $rotPath);
        imagedestroy($src);
        imagedestroy($rot);

        $rotRes = $ocr->extract($rotPath, 'Passport');
        $this->assertTrue($rotRes->available);
        $this->assertTrue($rotRes->succeeded);
        $this->assertGreaterThan(60, $rotRes->confidence);

        // 3. Blurred passport PNG -> runs cleanly without fabricating
        $blurPath = Storage::disk('local')->path('candidate_documents/'.$cand->id.'/blur_passport.png');
        $src2 = imagecreatefrompng($hqPath);
        imagefilter($src2, IMG_FILTER_GAUSSIAN_BLUR);
        imagefilter($src2, IMG_FILTER_GAUSSIAN_BLUR);
        imagepng($src2, $blurPath);
        imagedestroy($src2);

        $blurRes = $ocr->extract($blurPath, 'Passport');
        $this->assertTrue($blurRes->available);

        // 4. Blank / unreadable PNG -> Low Confidence -> Needs correction (never Officially verified)
        $blankPath = Storage::disk('local')->path('candidate_documents/'.$cand->id.'/blank.png');
        $blank = imagecreatetruecolor(400, 200);
        $w = imagecolorallocate($blank, 255, 255, 255);
        imagefilledrectangle($blank, 0, 0, 400, 200, $w);
        imagepng($blank, $blankPath);
        imagedestroy($blank);

        $blankDoc = CandidateDocument::create([
            'candidate_id' => $cand->id,
            'doc_type' => 'Passport',
            'file_name' => 'blank.png',
            'file_path' => 'candidate_documents/'.$cand->id.'/blank.png',
            'file_hash' => 'blk1',
            'verification_status' => 'OCR Processing',
            'is_current' => true,
            'version' => 1,
        ]);

        ProcessDocumentOcrJob::dispatchSync($blankDoc->id);
        $blankDoc->refresh();
        $this->assertSame('Low Confidence', $blankDoc->ocr_status);
        $this->assertSame('Needs correction', $blankDoc->verification_status);
        $this->assertNotSame('Officially verified', $blankDoc->verification_status);
    }

    public function test_real_multipage_pdf_ocr_with_poppler_and_page_limits(): void
    {
        $ocr = new LocalTesseractOcrService;
        if (! $ocr->isAvailable() || ! $ocr->hasPoppler() || ! extension_loaded('gd')) {
            $this->markTestSkipped('Tesseract, Poppler, or GD not available.');
        }

        Storage::fake('local');
        $cand = Candidate::where('full_name', 'Salman Haider')->firstOrFail();
        [$l1, $l2] = $this->makeValidTd3Lines();
        $font = 'C:/Windows/Fonts/consola.ttf';

        // Build 2 real JPEG pages via GD and pack into a valid 2-page PDF
        $jpegs = [];
        $pageTexts = [
            ['ISLAMIC REPUBLIC OF PAKISTAN', 'PAGE 1 PASSPORT DETAILS', $l1, $l2],
            ['EXPERIENCE CERTIFICATE', 'SENIOR TIG WELDER 5 YEARS', 'ARABIAN PETROCHEMICAL CO', 'VERIFIED BY HR'],
        ];

        foreach ($pageTexts as $lines) {
            $im = imagecreatetruecolor(1200, 700);
            $white = imagecolorallocate($im, 255, 255, 255);
            $black = imagecolorallocate($im, 0, 0, 0);
            imagefilledrectangle($im, 0, 0, 1200, 700, $white);
            if (file_exists($font)) {
                imagettftext($im, 24, 0, 60, 100, $black, $font, $lines[0]);
                imagettftext($im, 20, 0, 60, 170, $black, $font, $lines[1]);
                imagettftext($im, 20, 0, 40, 520, $black, $font, $lines[2]);
                imagettftext($im, 20, 0, 40, 580, $black, $font, $lines[3]);
            }
            ob_start();
            imagejpeg($im, null, 95);
            $jpegs[] = ['data' => ob_get_clean(), 'w' => 1200, 'h' => 700];
            imagedestroy($im);
        }

        $pdfBytes = $this->buildJpegPdf($jpegs);
        $relPath = 'candidate_documents/'.$cand->id.'/multipage_passport.pdf';
        Storage::disk('local')->put($relPath, $pdfBytes);

        $doc = CandidateDocument::create([
            'candidate_id' => $cand->id,
            'doc_type' => 'Passport',
            'file_name' => 'multipage_passport.pdf',
            'file_path' => $relPath,
            'file_hash' => hash('sha256', $pdfBytes),
            'mime_type' => 'application/pdf',
            'verification_status' => 'OCR Processing',
            'is_current' => true,
            'version' => 1,
        ]);

        ProcessDocumentOcrJob::dispatchSync($doc->id);
        $doc->refresh();

        $this->assertSame('Extracted', $doc->ocr_status);
        $this->assertGreaterThanOrEqual(75, $doc->ocr_confidence);
        $this->assertSame('OCR Extracted', $doc->verification_status);
        $this->assertNotSame('Officially verified', $doc->verification_status);
        $this->assertSame(2, $doc->extracted_fields['pages_processed'] ?? null);
        $this->assertSame('tesseract+poppler', $doc->extracted_fields['engine'] ?? null);
        $this->assertStringContainsString('Page 1', $doc->extracted_fields['raw_ocr_text'] ?? '');
        $this->assertStringContainsString('Page 2', $doc->extracted_fields['raw_ocr_text'] ?? '');
    }

    /**
     * Minimal valid PDF 1.4 builder wrapping JPEG streams (no external dependency).
     *
     * @param  list<array{data: string, w: int, h: int}>  $images
     */
    private function buildJpegPdf(array $images): string
    {
        $objs = [];
        $pageIds = [];
        $nextId = 3;

        foreach ($images as $i => $img) {
            $imgId = $nextId++;
            $contId = $nextId++;
            $pageId = $nextId++;
            $pageIds[] = $pageId;

            $len = strlen($img['data']);
            $objs[$imgId] = "<< /Type /XObject /Subtype /Image /Width {$img['w']} /Height {$img['h']} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length {$len} >>\nstream\n{$img['data']}\nendstream";

            $stream = "q {$img['w']} 0 0 {$img['h']} 0 0 cm /Im0 Do Q";
            $sLen = strlen($stream);
            $objs[$contId] = "<< /Length {$sLen} >>\nstream\n{$stream}\nendstream";

            $objs[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$img['w']} {$img['h']}] /Resources << /XObject << /Im0 {$imgId} 0 R >> >> /Contents {$contId} 0 R >>";
        }

        $kids = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageIds));
        $count = count($pageIds);
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[2] = "<< /Type /Pages /Kids [{$kids}] /Count {$count} >>";
        ksort($objs);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objs as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $total = count($objs) + 1;
        $pdf .= "xref\n0 {$total}\n0000000000 65535 f \n";
        for ($id = 1; $id <= count($objs); $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $pdf .= "trailer\n<< /Size {$total} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
