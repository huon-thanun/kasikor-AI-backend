<?php

namespace App\Services\AI;

use App\Contracts\DiseasePredictor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class HttpPredictor implements DiseasePredictor
{
    public function __construct(
        protected ?string $url = null,
        protected int $timeoutSeconds = 10,
    ) {}

    public function predict(string $absoluteImagePath): PredictionResult
    {
        $endpoint = $this->url ?? config('ai.predictor_url');

        if (! is_string($endpoint) || trim($endpoint) === '') {
            throw new PredictorUnavailableException('AI predictor URL is not configured.');
        }

        if (! is_file($absoluteImagePath) || ! is_readable($absoluteImagePath)) {
            throw new PredictorUnavailableException('Scan image could not be read for inference.');
        }

        $contents = file_get_contents($absoluteImagePath);
        if (! is_string($contents)) {
            throw new PredictorUnavailableException('Scan image could not be read for inference.');
        }

        $timeout = $this->timeoutSeconds > 0
            ? $this->timeoutSeconds
            : (int) config('ai.timeout', 10);

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->attach('image', $contents, basename($absoluteImagePath))
                ->post(trim($endpoint));
        } catch (ConnectionException $e) {
            throw new PredictorUnavailableException('AI inference service timed out or is unreachable.', 0, $e);
        }

        if ($response->failed()) {
            throw new PredictorUnavailableException('AI inference service returned an error.');
        }

        $payload = $response->json();
        if (! is_array($payload) || ! isset($payload['top3']) || ! is_array($payload['top3'])) {
            throw new PredictorUnavailableException('AI inference service returned an invalid response.');
        }

        $items = [];
        foreach (array_slice($payload['top3'], 0, 3) as $entry) {
            if (
                ! is_array($entry) ||
                ! isset($entry['label_key'], $entry['confidence']) ||
                ! is_string($entry['label_key']) ||
                (! is_int($entry['confidence']) && ! is_float($entry['confidence']) && ! is_numeric($entry['confidence']))
            ) {
                continue;
            }

            $items[] = new PredictionItem(
                labelKey: trim($entry['label_key']),
                confidence: round((float) $entry['confidence'], 4),
            );
        }

        if ($items === []) {
            throw new PredictorUnavailableException('AI inference service returned no valid predictions.');
        }

        $modelVersion = isset($payload['model_version']) && is_string($payload['model_version'])
            ? trim($payload['model_version'])
            : 'http-unknown';

        return new PredictionResult(
            top3: $items,
            modelVersion: $modelVersion !== '' ? $modelVersion : 'http-unknown',
        );
    }
}
