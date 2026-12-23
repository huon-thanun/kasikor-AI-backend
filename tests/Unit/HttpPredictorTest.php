<?php

use App\Services\Ai\HttpPredictor;
use App\Services\Ai\PredictorUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

test('http predictor sends X-Api-Key and multipart image and parses response', function () {
    $tempFile = tempnam(sys_get_temp_dir(), 'scan_');
    file_put_contents((string) $tempFile, 'fake-image-bytes');

    Http::fake([
        'http://127.0.0.1:8001/predict' => Http::response([
            'model_version' => 'mnv2-pv-20261223-v1',
            'predictions' => [
                ['label_key' => 'Tomato___Bacterial_spot', 'confidence' => 0.7118],
                ['label_key' => 'Tomato___Septoria_leaf_spot', 'confidence' => 0.2652],
                ['label_key' => 'Pepper,_bell___Bacterial_spot', 'confidence' => 0.0044],
            ],
            'latency_ms' => 30,
        ], 200),
    ]);

    try {
        $predictor = new HttpPredictor('http://127.0.0.1:8001/predict', 'secret-test-key', 15);
        $result = $predictor->predict((string) $tempFile);

        expect($result->modelVersion)->toBe('mnv2-pv-20261223-v1')
            ->and($result->latencyMs)->toBe(30)
            ->and($result->predictions)->toHaveCount(3)
            ->and($result->top()?->labelKey)->toBe('Tomato___Bacterial_spot')
            ->and($result->top()?->confidence)->toBe(0.7118);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://127.0.0.1:8001/predict'
                && $request->hasHeader('X-Api-Key', 'secret-test-key')
                && $request->isMultipart()
                && str_contains($request->body(), 'name="image"');
        });
    } finally {
        @unlink((string) $tempFile);
    }
});

test('http predictor retries once on connection error', function () {
    $tempFile = tempnam(sys_get_temp_dir(), 'scan_');
    file_put_contents((string) $tempFile, 'fake-image-bytes');

    try {
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;
            if ($attempts === 1) {
                throw new ConnectionException('Temporary network blip');
            }

            return Http::response([
                'model_version' => 'mnv2-pv-20261223-v1',
                'predictions' => [
                    ['label_key' => 'Tomato___healthy', 'confidence' => 0.95],
                ],
                'latency_ms' => 12,
            ], 200);
        });

        $predictor = new HttpPredictor('http://127.0.0.1:8001/predict', 'key', 15);
        $result = $predictor->predict((string) $tempFile);

        expect($attempts)->toBe(2)
            ->and($result->top()?->labelKey)->toBe('Tomato___healthy');
    } finally {
        @unlink((string) $tempFile);
    }
});

test('http predictor does not retry on 401 unauthorized', function () {
    $tempFile = tempnam(sys_get_temp_dir(), 'scan_');
    file_put_contents((string) $tempFile, 'fake-image-bytes');

    try {
        $unauthorizedAttempts = 0;
        Http::fake(function () use (&$unauthorizedAttempts) {
            $unauthorizedAttempts++;

            return Http::response(['detail' => 'Unauthorized'], 401);
        });

        $predictor = new HttpPredictor('http://127.0.0.1:8001/predict', 'key', 15);

        expect(fn () => $predictor->predict((string) $tempFile))
            ->toThrow(PredictorUnavailableException::class);
        expect($unauthorizedAttempts)->toBe(1);
    } finally {
        @unlink((string) $tempFile);
    }
});

test('http predictor rejects malformed json or out-of-range confidence', function () {
    $tempFile = tempnam(sys_get_temp_dir(), 'scan_');
    file_put_contents((string) $tempFile, 'fake-image-bytes');

    try {
        $predictor = new HttpPredictor('http://127.0.0.1:8001/predict', 'key', 15);

        Http::fake([
            'http://127.0.0.1:8001/predict' => Http::response(['unexpected' => true], 200),
        ]);
        expect(fn () => $predictor->predict((string) $tempFile))
            ->toThrow(PredictorUnavailableException::class);

        Http::fake([
            'http://127.0.0.1:8001/predict' => Http::response([
                'model_version' => 'v1',
                'predictions' => [['label_key' => 'Tomato___healthy', 'confidence' => 1.5]],
                'latency_ms' => 10,
            ], 200),
        ]);
        expect(fn () => $predictor->predict((string) $tempFile))
            ->toThrow(PredictorUnavailableException::class);
    } finally {
        @unlink((string) $tempFile);
    }
});
