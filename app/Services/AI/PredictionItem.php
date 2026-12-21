<?php

namespace App\Services\AI;

readonly class PredictionItem
{
    public function __construct(
        public string $labelKey,
        public float $confidence,
    ) {}

    /**
     * @return array{label_key: string, confidence: float}
     */
    public function toArray(): array
    {
        return [
            'label_key' => $this->labelKey,
            'confidence' => $this->confidence,
        ];
    }
}
