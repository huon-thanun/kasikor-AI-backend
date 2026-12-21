<?php

use App\Services\AI\HttpPredictor;
use App\Services\AI\PredictorUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

test('http predictor parses top3 predictions and model version', function () {
    $tempFile = tempnam(sys_get_temp_dir(), 'scan_');
    file_put_contents((string) $tempFile, 'fake-image-bytes');

    Http::fake([
        'http://ai-service.test/predict' => Http::response([
            'top3' => [
                ['label_key' => 'rice_blast', 'confidence' => 0.89],
                ['label_key' => 'bacterial_leaf_blight', 'confidence' => 0.08],
                ['label_key' => 'mango_anthracnose', 'confidence' => 0.03],
            ],
            'model_version' => 'yolov8-crop-v2',
        ], 200),
    ]);

    try {
        $predictor = new HttpPredictor('http://ai-service.test/predict', 10);
        $result = $predictor->predict((string) $tempFile);

        expect($result->modelVersion)->toBe('yolov8-crop-v2')
            ->and($result->topLabel())->toBe('rice_blast')
            ->and($result->topConfidence())->toBe(0.89)
            ->and($result->top3)->toHaveCount(3);
    } finally {
        @unlink((string) $tempFile);
    }
});

test('http predictor throws PredictorUnavailableException on timeout and 500', function () {
    $tempFile = tempnam(sys_get_temp_dir(), 'scan_');
    file_put_contents((string) $tempFile, 'fake-image-bytes');

    try {
        $predictor = new HttpPredictor('http://ai-service.test/predict', 10);

        Http::fake([
            'http://ai-service.test/predict' => fn () => throw new ConnectionException('Connection timed out'),
        ]);

        expect(fn () => $predictor->predict((string) $tempFile))
            ->toThrow(PredictorUnavailableException::class);

        Http::fake([
            'http://ai-service.test/predict' => Http::response('Server Error', 500),
        ]);

        expect(fn () => $predictor->predict((string) $tempFile))
            ->toThrow(PredictorUnavailableException::class);
    } finally {
        @unlink((string) $tempFile);
    }
});
