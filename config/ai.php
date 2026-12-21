<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Disease Predictor Driver
    |--------------------------------------------------------------------------
    |
    | Supported drivers: "fake" (deterministic demo/testing), "http" (Python inference API).
    |
    */

    'predictor' => env('AI_PREDICTOR', 'fake'),

    'predictor_url' => env('AI_PREDICTOR_URL'),

    'timeout' => (int) env('AI_PREDICTOR_TIMEOUT', 10),

    'confidence_threshold' => (float) env('AI_CONFIDENCE_THRESHOLD', 0.60),
];
