<?php

namespace App\Services\Ai;

readonly class PredictionItem
{
    public function __construct(
        public string $labelKey,
        public float $confidence,
    ) {}

    public function cropKey(): string
    {
        if (! str_contains($this->labelKey, '___')) {
            return $this->labelKey;
        }

        return explode('___', $this->labelKey, 2)[0];
    }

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
