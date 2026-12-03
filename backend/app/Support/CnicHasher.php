<?php

namespace App\Support;

use App\Models\Candidate;
use RuntimeException;

class CnicHasher
{
    public const VERSION_LEGACY_SHA256 = 1;
    public const VERSION_HMAC_SHA256 = 2;

    /**
     * Normalize CNIC input to digits only.
     */
    public static function normalize(string $cnic): string
    {
        return (string) preg_replace('/\D/', '', $cnic);
    }

    /**
     * Mask normalized CNIC digits for safe display/audit storage.
     */
    public static function mask(string $cnic): string
    {
        $digits = self::normalize($cnic);

        if (strlen($digits) >= 13) {
            return substr($digits, 0, 5).'-****'.substr($digits, 9, 3).'-'.substr($digits, -1);
        }

        return '*****-*******-*';
    }

    /**
     * Retrieve the active HMAC key; fail securely if missing in production.
     */
    public static function activeKey(): string
    {
        $key = (string) config('ats.cnic_hmac_key', '');

        if ($key === '') {
            if (app()->isProduction() || ! app()->environment(['local', 'testing'])) {
                throw new RuntimeException('CNIC_HMAC_KEY is not configured. Refusing to hash CNIC without server secret.');
            }

            // Local/testing fallback only when explicitly in local/testing and key is unset.
            $fallback = (string) config('app.key', '');
            if ($fallback === '') {
                throw new RuntimeException('Neither CNIC_HMAC_KEY nor APP_KEY is configured.');
            }

            return $fallback;
        }

        return $key;
    }

    /**
     * Compute v2 HMAC-SHA-256 hash using the active server-side key.
     */
    public static function hash(string $cnic): string
    {
        $digits = self::normalize($cnic);

        return hash_hmac('sha256', $digits, self::activeKey());
    }

    /**
     * Compute legacy v1 plain SHA-256 hash (for read-only duplicate detection against legacy rows).
     */
    public static function legacyHash(string $cnic): string
    {
        return hash('sha256', self::normalize($cnic));
    }

    /**
     * Return all candidate HMAC hashes (active + previous rotated keys) for v2 lookup.
     *
     * @return list<string>
     */
    public static function allHmacHashes(string $cnic): array
    {
        $digits = self::normalize($cnic);
        $keys = array_unique(array_filter([
            self::activeKey(),
            ...(array) config('ats.cnic_hmac_previous_keys', []),
        ]));

        return array_map(
            fn (string $key): string => hash_hmac('sha256', $digits, $key),
            $keys
        );
    }

    /**
     * Find an existing Candidate matching either v2 HMAC-SHA-256 (active + rotated keys)
     * or v1 legacy plain SHA-256 without silently mutating existing records.
     */
    public static function findDuplicateCandidate(string $cnic): ?Candidate
    {
        $hmacHashes = self::allHmacHashes($cnic);
        $legacyHash = self::legacyHash($cnic);

        return Candidate::query()
            ->where(function ($q) use ($hmacHashes, $legacyHash) {
                $q->where(function ($v2) use ($hmacHashes) {
                    $v2->where('cnic_hash_version', self::VERSION_HMAC_SHA256)
                       ->whereIn('cnic_hash', $hmacHashes);
                })->orWhere(function ($v1) use ($legacyHash) {
                    $v1->where('cnic_hash_version', self::VERSION_LEGACY_SHA256)
                       ->where('cnic_hash', $legacyHash);
                });
            })
            ->first();
    }
}
