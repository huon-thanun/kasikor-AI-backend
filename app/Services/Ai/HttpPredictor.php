<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class HttpPredictor implements DiseasePredictor
{
    public function __construct(
        protected ?string $url = null,
        protected ?string $apiKey = null,
        protected int $timeoutSeconds = 15,
    ) {}

    public function predict(string $absoluteImagePath): PredictionResult
    {
        $endpoint = $this->url ?? config('ai.predictor_url');

        if (! is_string($endpoint) || trim($endpoint) === '') {
            throw new PredictorUnavailableException('AI predictor URL is not configured.');
        }

        if (! is_file($absoluteImagePath) || ! is_readable($absoluteImagePath)) {
            throw new PredictorUnavailableException('Scan image could not be read.');
        }

        $contents = file_get_contents($absoluteImagePath);
        if (! is_string($contents) || $contents === '') {
            throw new PredictorUnavailableException('Scan image could not be read.');
        }

        $apiKey = $this->apiKey ?? (is_string(config('ai.predictor_api_key')) ? config('ai.predictor_api_key') : '');
        $timeout = $this->timeoutSeconds > 0 ? $this->timeoutSeconds : (int) config('ai.timeout', 15);
        $filename = basename($absoluteImagePath);

        $endpoint = trim($endpoint);

        try {
            $response = $this->sendRequest($endpoint, $apiKey, $timeout, $contents, $filename);
        } catch (ConnectionException) {
            try {
                $response = $this->sendRequest($endpoint, $apiKey, $timeout, $contents, $filename);
            } catch (ConnectionException $e) {
                throw new PredictorUnavailableException('AI inference service connection failed.', 0, $e);
            }
        }

        if (! $response->successful()) {
            throw new PredictorUnavailableException('AI inference service returned an error response.');
        }

        $payload = $response->json();

        return $this->parsePayload($payload);
    }

    /**
     * @throws ConnectionException
     */
    protected function sendRequest(
        string $endpoint,
        string $apiKey,
        int $timeout,
        string $contents,
        string $filename
    ): Response {
        return Http::timeout($timeout)
            ->acceptJson()
            ->withHeaders([
                'X-Api-Key' => $apiKey,
            ])
            ->attach('image', $contents, $filename)
            ->post($endpoint);
    }

    protected function parsePayload(mixed $payload): PredictionResult
    {
        if (
            ! is_array($payload) ||
            ! isset($payload['model_version'], $payload['predictions'], $payload['latency_ms']) ||
            ! is_string($payload['model_version']) ||
            trim($payload['model_version']) === '' ||
            ! is_array($payload['predictions']) ||
            $payload['predictions'] === [] ||
            ! is_int($payload['latency_ms']) ||
            $payload['latency_ms'] < 0
        ) {
            throw new PredictorUnavailableException('AI inference service returned an invalid payload.');
        }

        $items = [];

        foreach ($payload['predictions'] as $entry) {
            if (
                ! is_array($entry) ||
                ! isset($entry['label_key'], $entry['confidence']) ||
                ! is_string($entry['label_key']) ||
                trim($entry['label_key']) === '' ||
                (! is_int($entry['confidence']) && ! is_float($entry['confidence']))
            ) {
                throw new PredictorUnavailableException('AI inference service returned an invalid prediction item.');
            }

            $confidence = (float) $entry['confidence'];
            if ($confidence < 0.0 || $confidence > 1.0) {
                throw new PredictorUnavailableException('AI inference service returned an out-of-range confidence value.');
            }

            $items[] = new PredictionItem(
                labelKey: trim($entry['label_key']),
                confidence: round($confidence, 4),
            );
        }

        return new PredictionResult(
            modelVersion: trim($payload['model_version']),
            predictions: $items,
            latencyMs: $payload['latency_ms'],
        );
    }
}
