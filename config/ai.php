<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Disease Predictor Driver
    |--------------------------------------------------------------------------
    |
    | Supported drivers: "fake" (deterministic local/testing), "http" (external Python service).
    |
    */

    'predictor' => env('AI_PREDICTOR', 'fake'),

    'predictor_url' => env('AI_PREDICTOR_URL'),

    'predictor_api_key' => env('AI_PREDICTOR_API_KEY'),

    'timeout' => (int) env('AI_PREDICTOR_TIMEOUT', 15),

    'confidence_threshold' => (float) env('AI_CONFIDENCE_THRESHOLD', 0.60),

    'crop_mix_max_confidence' => (float) env('AI_CROP_MIX_MAX_CONFIDENCE', 0.85),

    'max_upload_kb' => (int) env('AI_MAX_UPLOAD_KB', 5120),
];
