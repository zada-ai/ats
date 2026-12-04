<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CNIC HMAC-SHA-256 Secret Key & Rotation
    |--------------------------------------------------------------------------
    */
    'cnic_hmac_key' => env('CNIC_HMAC_KEY'),

    'cnic_hmac_previous_keys' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CNIC_HMAC_PREVIOUS_KEYS', ''))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Local OCR Engine Configuration
    |--------------------------------------------------------------------------
    */
    'ocr' => [
        'driver' => env('OCR_DRIVER', 'tesseract'),
        'tesseract_bin' => env('TESSERACT_BIN', 'tesseract'),
        'pdftoppm_bin' => env('PDFTOPPM_BIN', 'pdftoppm'),
        'language' => env('OCR_LANGUAGE', 'eng'),
        'min_confidence' => (int) env('OCR_MIN_CONFIDENCE', 75),
        'pdf_max_pages' => (int) env('OCR_PDF_MAX_PAGES', 5),
        'pdf_dpi' => (int) env('OCR_PDF_DPI', 200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Meta WhatsApp Cloud API Configuration
    |--------------------------------------------------------------------------
    */
    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', false),
        'api_url' => env('WHATSAPP_API_URL', 'https://graph.facebook.com/v20.0'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
    ],
];
