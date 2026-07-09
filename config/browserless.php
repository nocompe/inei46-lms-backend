<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Browserless.io Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Browserless.io service integration
    | Used for PDF generation, screenshots, and other headless browser tasks
    |
    */

    'api_key' => env('BROWSERLESS_API_KEY', ''),
    
    'base_url' => env('BROWSERLESS_BASE_URL', 'https://chrome.browserless.io'),
    
    'timeout' => env('BROWSERLESS_TIMEOUT', 30),
    
    // Default PDF options
    'pdf' => [
        'paperFormat' => 'A4',
        'margins' => [
            'top' => 0.5,
            'right' => 0.5,
            'bottom' => 0.5,
            'left' => 0.5,
        ],
    ],

    // Default screenshot options
    'screenshot' => [
        'type' => 'png',
        'fullPage' => true,
        'quality' => 90,
    ],
];
