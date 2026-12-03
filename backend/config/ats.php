<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CNIC HMAC-SHA-256 Secret Key & Rotation
    |--------------------------------------------------------------------------
    |
    | Server-side secret key used for HMAC-SHA-256 hashing of normalized CNIC
    | digits. Must be stored in environment/secrets management outside the DB.
    | In production, missing CNIC_HMAC_KEY fails closed with RuntimeException.
    |
    */
    'cnic_hmac_key' => env('CNIC_HMAC_KEY'),

    'cnic_hmac_previous_keys' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CNIC_HMAC_PREVIOUS_KEYS', ''))
    ))),
];
