<?php

namespace App\Services\Ai;

use App\Models\Disease;

class FakePredictor implements DiseasePredictor
{
    public function predict(string $absoluteImagePath): PredictionResult
    {
        $labels = $this->availableLabels();

        if ($labels === []) {
            $labels = [
                'Tomato___Bacterial_spot',
                'Tomato___Septoria_leaf_spot',
                'Tomato___healthy',
            ];
        }

        $hash = is_file($absoluteImagePath) ? sha1_file($absoluteImagePath) : sha1($absoluteImagePath);
        $index = is_string($hash) ? hexdec(substr($hash, 0, 4)) % count($labels) : 0;

        $primary = $labels[$index];
        $primaryCrop = (new PredictionItem($primary, 0.85))->cropKey();

        $sameCrop = array_values(array_filter(
            $labels,
            static fn (string $label): bool => $label !== $primary
                && (new PredictionItem($label, 0.0))->cropKey() === $primaryCrop
        ));

        $others = array_values(array_filter(
            $labels,
            static fn (string $label): bool => $label !== $primary && ! in_array($label, $sameCrop, true)
        ));

        $candidates = array_merge($sameCrop, $others);

        $predictions = [new PredictionItem($primary, 0.85)];

        if (isset($candidates[0])) {
            $predictions[] = new PredictionItem($candidates[0], 0.09);
        }

        if (isset($candidates[1])) {
            $predictions[] = new PredictionItem($candidates[1], 0.04);
        }

        return new PredictionResult(
            modelVersion: 'fake-v1',
            predictions: $predictions,
            latencyMs: 5,
        );
    }

    /**
     * @return list<string>
     */
    protected function availableLabels(): array
    {
        /** @var list<string> $fromDb */
        $fromDb = array_values(
            Disease::query()
                ->whereNotNull('label_key')
                ->orderBy('id')
                ->pluck('label_key')
                ->filter(static fn (mixed $v): bool => is_string($v) && $v !== '')
                ->all()
        );

        if ($fromDb !== []) {
            return $fromDb;
        }

        $path = database_path('seeders/data/classes.json');
        if (! is_file($path) || ! is_readable($path)) {
            return [];
        }

        $raw = file_get_contents($path);
        if (! is_string($raw)) {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || ! isset($decoded['classes']) || ! is_array($decoded['classes'])) {
            return [];
        }

        $labels = [];
        foreach ($decoded['classes'] as $entry) {
            if (is_array($entry) && isset($entry['label_key']) && is_string($entry['label_key']) && $entry['label_key'] !== '') {
                $labels[] = $entry['label_key'];
            }
        }

        return $labels;
    }
}
