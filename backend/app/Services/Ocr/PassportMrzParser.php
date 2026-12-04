<?php

namespace App\Services\Ocr;

use App\Models\Candidate;

class PassportMrzParser
{
    private const WEIGHTS = [7, 3, 1];

    private const NUMERIC_CONFUSION_MAP = [
        'O' => '0',
        'Q' => '0',
        'D' => '0',
        'I' => '1',
        'L' => '1',
        'Z' => '2',
        'S' => '5',
        'G' => '6',
        'B' => '8',
    ];

    /**
     * Parse ICAO 9303 TD3 (2 lines of 44 characters) passport MRZ from OCR text.
     */
    public static function parse(string $text): ?array
    {
        $lines = array_values(array_filter(array_map(
            fn (string $l): string => strtoupper(preg_replace('/\s+/', '', trim($l))),
            explode("\n", $text)
        )));

        for ($i = 0; $i < count($lines) - 1; $i++) {
            $l1 = $lines[$i];
            $l2 = $lines[$i + 1];

            if (strlen($l1) >= 42 && strlen($l1) <= 46 && strlen($l2) >= 42 && strlen($l2) <= 46 && str_starts_with($l1, 'P')) {
                $l1Norm = str_pad(substr($l1, 0, 44), 44, '<');
                $l2Norm = str_pad(substr($l2, 0, 44), 44, '<');

                return self::parseTd3Lines($l1Norm, $l2Norm);
            }
        }

        return null;
    }

    public static function parseTd3Lines(string $l1, string $l2): ?array
    {
        if (strlen($l1) !== 44 || strlen($l2) !== 44 || ! str_starts_with($l1, 'P')) {
            return null;
        }

        $corrections = [];

        // Normalize strictly-numeric TD3 positions on Line 2 (check digits, DOB, expiry)
        $l2Clean = $l2;
        $numericPositions = [9, 13, 14, 15, 16, 17, 18, 19, 21, 22, 23, 24, 25, 26, 27, 42, 43];
        foreach ($numericPositions as $pos) {
            $ch = $l2Clean[$pos];
            if (isset(self::NUMERIC_CONFUSION_MAP[$ch])) {
                $l2Clean[$pos] = self::NUMERIC_CONFUSION_MAP[$ch];
                $corrections[] = "pos_{$pos}:{$ch}->{$l2Clean[$pos]}";
            }
        }

        $issuingCountry = str_replace('<', '', substr($l1, 2, 3));
        $nameRaw = substr($l1, 5, 39);
        $nameParts = explode('<<', $nameRaw, 2);
        $surname = trim(str_replace('<', ' ', $nameParts[0] ?? ''));
        $givenNames = trim(str_replace('<', ' ', $nameParts[1] ?? ''));

        $passportNoRaw = substr($l2Clean, 0, 9);
        $passportNo = str_replace('<', '', $passportNoRaw);
        $passportCheck = $l2Clean[9];

        $nationality = str_replace('<', '', substr($l2Clean, 10, 3));
        $dobRaw = substr($l2Clean, 13, 6);
        $dobCheck = $l2Clean[19];
        $sex = $l2Clean[20];
        $expiryRaw = substr($l2Clean, 21, 6);
        $expiryCheck = $l2Clean[27];
        $personalNoRaw = substr($l2Clean, 28, 14);
        $personalCheck = $l2Clean[42];
        $compositeCheck = $l2Clean[43];

        $validPassport = self::verifyCheckDigit($passportNoRaw, $passportCheck);
        $validDob = self::verifyCheckDigit($dobRaw, $dobCheck);
        $validExpiry = self::verifyCheckDigit($expiryRaw, $expiryCheck);
        $compositeInput = substr($l2Clean, 0, 10).substr($l2Clean, 13, 7).substr($l2Clean, 21, 22);
        $validComposite = self::verifyCheckDigit($compositeInput, $compositeCheck);

        $maskedPassport = strlen($passportNo) >= 4
            ? substr($passportNo, 0, 2).'****'.substr($passportNo, -3)
            : '****';

        return [
            'format' => 'TD3',
            'issuing_country' => $issuingCountry,
            'nationality' => $nationality,
            'surname' => $surname,
            'given_names' => $givenNames,
            'passport_number_masked' => $maskedPassport,
            'sex' => $sex,
            'date_of_birth' => self::formatMrzDate($dobRaw, true),
            'expiry_date' => self::formatMrzDate($expiryRaw, false),
            'checks' => [
                'passport_number' => $validPassport,
                'date_of_birth' => $validDob,
                'expiry_date' => $validExpiry,
                'composite' => $validComposite,
                'personal_number' => str_replace('<', '', $personalNoRaw) === '' ? true : self::verifyCheckDigit($personalNoRaw, $personalCheck),
            ],
            'all_checks_valid' => $validPassport && $validDob && $validExpiry && $validComposite,
            'ocr_numeric_normalizations' => $corrections,
        ];
    }

    public static function crossCheckCandidate(array $mrzData, Candidate $candidate): array
    {
        $mrzFullName = strtolower(trim(($mrzData['given_names'] ?? '').' '.($mrzData['surname'] ?? '')));
        $candName = strtolower(trim($candidate->full_name));

        $nameTokens = array_filter(explode(' ', $candName));
        $matchedTokens = array_filter($nameTokens, fn (string $t): bool => str_contains($mrzFullName, $t));
        $nameMatches = count($nameTokens) > 0 && (count($matchedTokens) / count($nameTokens)) >= 0.5;

        return [
            'name_matches_profile' => $nameMatches,
            'mrz_check_digits_valid' => (bool) ($mrzData['all_checks_valid'] ?? false),
            'is_expired' => ! empty($mrzData['expiry_date']) && $mrzData['expiry_date'] <= now()->format('Y-m-d'),
        ];
    }

    public static function computeCheckDigit(string $input): int
    {
        $sum = 0;
        $chars = str_split(strtoupper($input));

        foreach ($chars as $index => $ch) {
            $val = match (true) {
                $ch === '<' => 0,
                $ch >= '0' && $ch <= '9' => (int) $ch,
                $ch >= 'A' && $ch <= 'Z' => ord($ch) - ord('A') + 10,
                default => 0,
            };
            $sum += $val * self::WEIGHTS[$index % 3];
        }

        return $sum % 10;
    }

    public static function verifyCheckDigit(string $input, string $checkChar): bool
    {
        if (! ctype_digit($checkChar)) {
            return false;
        }

        return self::computeCheckDigit($input) === (int) $checkChar;
    }

    private static function formatMrzDate(string $yymmdd, bool $isPastDate): ?string
    {
        if (strlen($yymmdd) !== 6 || ! ctype_digit($yymmdd)) {
            return null;
        }

        $yy = (int) substr($yymmdd, 0, 2);
        $mm = substr($yymmdd, 2, 2);
        $dd = substr($yymmdd, 4, 2);
        $currentYy = (int) date('y');

        $year = $isPastDate
            ? ($yy > $currentYy ? 1900 + $yy : 2000 + $yy)
            : 2000 + $yy;

        return sprintf('%04d-%s-%s', $year, $mm, $dd);
    }
}
