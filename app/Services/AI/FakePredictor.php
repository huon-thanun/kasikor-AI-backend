<?php

namespace App\Services\AI;

use App\Contracts\DiseasePredictor;

class FakePredictor implements DiseasePredictor
{
    /**
     * @var list<string>
     */
    private const LABELS = [
        'rice_blast',
        'bacterial_leaf_blight',
        'mango_anthracnose',
        'tomato_yellow_leaf_curl',
    ];

    public function predict(string $absoluteImagePath): PredictionResult
    {
        $filename = strtolower(basename($absoluteImagePath));

        if (str_contains($filename, 'low_confidence') || str_contains($filename, 'blurry')) {
            return new PredictionResult(
                top3: [
                    new PredictionItem('rice_blast', 0.42),
                    new PredictionItem('bacterial_leaf_blight', 0.31),
                    new PredictionItem('mango_anthracnose', 0.27),
                ],
                modelVersion: 'fake-v1.0.0',
            );
        }

        $hash = is_file($absoluteImagePath) ? sha1_file($absoluteImagePath) : sha1($absoluteImagePath);
        $index = is_string($hash) ? hexdec(substr($hash, 0, 2)) % count(self::LABELS) : 0;

        $first = self::LABELS[$index];
        $second = self::LABELS[($index + 1) % count(self::LABELS)];
        $third = self::LABELS[($index + 2) % count(self::LABELS)];

        return new PredictionResult(
            top3: [
                new PredictionItem($first, 0.91),
                new PredictionItem($second, 0.06),
                new PredictionItem($third, 0.03),
            ],
            modelVersion: 'fake-v1.0.0',
        );
    }
}
